<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\ListingConversation;
use App\Models\User;
use App\Models\WantedPost;
use App\Models\WantedPostReport;
use App\Models\WantedPostPhoto;
use App\Notifications\AppNotification;
use App\Services\Marketplace;
use App\Services\RealtimePublisher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Throwable;

/** Public "wanted" board: people say what they need and providers reply privately. */
class WantedPostController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'service' => ['nullable', Rule::in(array_keys(Marketplace::TYPES))],
            'q' => ['nullable', 'string', 'max:80'],
            'mine' => ['nullable', 'boolean'],
            'post' => ['nullable', 'ulid', 'prohibits:similar'],
            'similar' => ['nullable', 'ulid', 'prohibits:post'],
        ]);
        $user = $request->user();
        $reference = isset($filters['post']) || isset($filters['similar'])
            ? WantedPost::findOrFail($filters['post'] ?? $filters['similar'])
            : null;
        if ($reference) {
            abort_unless($reference->status === 'open' || $reference->user_id === $user->id, 404);
        }
        $similar = isset($filters['similar']) ? $reference : null;
        $single = isset($filters['post']) ? $reference : null;
        $mine = ! $reference && $user && $request->boolean('mine');
        $service = $similar?->service ?? ($single ? null : ($filters['service'] ?? null));
        $search = $reference ? null : ($filters['q'] ?? null);
        $term = $search !== null ? '%'.addcslashes($search, '%_\\').'%' : null;
        $keywords = [];
        if ($similar) {
            $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($similar->title), -1, PREG_SPLIT_NO_EMPTY);
            $stopWords = ['and', 'anyone', 'are', 'can', 'for', 'from', 'have', 'help', 'looking', 'need', 'the', 'with', 'you'];
            $keywords = array_slice(array_values(array_unique(array_filter($words, fn ($word) => mb_strlen($word) >= 3 && ! in_array($word, $stopWords, true)))), 0, 12);
        }

        $posts = WantedPost::query()->with(['user:id,name,avatar_path,avatar_url', 'photos'])
            ->withCount('likes')->withExists(['likes as liked' => fn ($query) => $query->where('users.id', $user->id)])
            ->when($single, fn ($query) => $query->whereKey($single->id),
                fn ($query) => $query->when($mine, fn ($query) => $query->where('user_id', $user->id), fn ($query) => $query->where('status', 'open')))
            ->when($service, fn ($query, $service) => $query->where('service', $service))
            ->when($term, fn ($query) => $query->where(fn ($query) => $query->where('title', 'like', $term)->orWhere('city', 'like', $term)->orWhere('details', 'like', $term)))
            ->when($similar, function ($query) use ($similar, $keywords) {
                $query->where('id', '!=', $similar->id)->where(function ($query) use ($keywords) {
                    if (! $keywords) {
                        $query->whereRaw('1 = 0');
                    }
                    foreach ($keywords as $keyword) {
                        $query->orWhereRaw('LOWER(title) LIKE ?', ['%'.$keyword.'%'])
                            ->orWhereRaw('LOWER(details) LIKE ?', ['%'.$keyword.'%']);
                    }
                });
            })
            ->latest()->latest('id')->paginate(12)->withQueryString()
            ->through(fn (WantedPost $post) => $this->dto($post, $user));

        return Inertia::render('Marketplace/Wanted', [
            'posts' => $posts,
            'filters' => ['service' => $service ?? '', 'q' => $search ?? '', 'mine' => $mine,
                'post' => $single ? ['id' => $single->id, 'title' => $single->title] : null,
                'similar' => $similar ? ['id' => $similar->id, 'title' => $similar->title, 'keywords' => $keywords] : null],
        ]);
    }

    public function store(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['verification' => 'Verify your email before posting a request.']);
        }

        $data = $request->validate([
            'service' => ['required', Rule::in(array_keys(Marketplace::TYPES))],
            'title' => ['required', 'string', 'min:5', 'max:120'],
            'details' => ['nullable', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:120'],
            'neededOn' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'budget' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ]);
        if ($request->user()->isRestricted()) {
            throw ValidationException::withMessages(['title' => 'This account cannot post right now.']);
        }
        if (WantedPost::where('user_id', $request->user()->id)->where('status', 'open')->count() >= 10) {
            throw ValidationException::withMessages(['title' => 'You have 10 open posts. Close one before posting another.']);
        }

        $stored = [];
        try {
            DB::transaction(function () use ($request, $data, &$stored) {
                $post = WantedPost::create([
                    'user_id' => $request->user()->id, 'service' => $data['service'], 'title' => trim($data['title']),
                    'details' => filled($data['details'] ?? null) ? trim($data['details']) : null, 'city' => trim($data['city']),
                    'needed_on' => $data['neededOn'] ?? null, 'budget' => $data['budget'] ?? null,
                ]);
                foreach (array_values($request->file('photos', [])) as $position => $file) {
                    $path = $file->store('wanted-photos/'.$request->user()->id, 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['photos' => 'Could not save a photo. Please try again.']);
                    }
                    $stored[] = $path;
                    $post->photos()->create(['path' => $path, 'position' => $position]);
                }
            });
        } catch (Throwable $error) {
            $this->removePhotos($stored);
            throw $error;
        }

        return redirect('/wanted?mine=1')->with('success', 'Your post is live. Replies arrive in your inbox.');
    }

    public function report(Request $request, WantedPost $post)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']]);
        abort_if($post->user_id === $request->user()->id, 403, 'You cannot report your own post.');
        abort_unless($post->status === 'open', 404);

        $report = WantedPostReport::firstOrCreate(
            ['wanted_post_id' => $post->id, 'reporter_id' => $request->user()->id],
            ['reason' => trim($data['reason'])],
        );

        return back()->with('success', $report->wasRecentlyCreated ? 'Thanks. An administrator will review this post.' : 'You already reported this post.');
    }

    public function update(Request $request, WantedPost $post)
    {
        abort_unless($post->user_id === $request->user()->id, 403);
        abort_if($post->status === 'removed', 403, 'This post was removed by an administrator.');
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'closed'])]]);
        $post->update($data);

        return back()->with('success', $data['status'] === 'closed' ? 'Post closed.' : 'Post reopened.');
    }

    public function destroy(Request $request, WantedPost $post)
    {
        abort_unless($post->user_id === $request->user()->id, 403);
        $paths = DB::transaction(function () use ($post) {
            $post = WantedPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
            $paths = $post->photos()->pluck('path')->all();
            $post->delete();

            return $paths;
        });
        $this->removePhotos($paths);

        $referer = $request->headers->get('referer', '');
        $refererQuery = parse_url($referer, PHP_URL_QUERY);
        $parameters = [];
        if (is_string($refererQuery)) parse_str($refererQuery, $parameters);
        if (parse_url($referer, PHP_URL_PATH) === '/wanted' && ($parameters['post'] ?? null) === (string) $post->id) {
            return redirect('/wanted')->with('success', 'Post deleted.');
        }

        return back()->with('success', 'Post deleted.');
    }

    public function like(Request $request, WantedPost $post)
    {
        DB::transaction(function () use ($request, $post) {
            $post = WantedPost::whereKey($post->id)->lockForUpdate()->firstOrFail();
            abort_unless($post->status === 'open', 404);
            if (! $post->likes()->where('users.id', $request->user()->id)->exists()) {
                $post->likes()->attach($request->user()->id);
            }
        });

        return back();
    }

    public function unlike(Request $request, WantedPost $post)
    {
        abort_unless($post->status === 'open' || $post->user_id === $request->user()->id, 404);
        $post->likes()->detach($request->user()->id);

        return back();
    }

    public function photo(Request $request, WantedPostPhoto $wantedPostPhoto)
    {
        $post = $wantedPostPhoto->post;
        abort_unless($post && ($post->status === 'open' || $post->user_id === $request->user()->id), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($wantedPostPhoto->path), 404);
        $stream = $disk->readStream($wantedPostPhoto->path);
        $head = is_resource($stream) ? fread($stream, 512) : '';
        if (is_resource($stream)) fclose($stream);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer((string) $head);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($wantedPostPhoto->path, null, [
            'Content-Type' => $mime, 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function removePhotos(array $paths): void
    {
        foreach ($paths as $path) {
            if (! Storage::disk('local')->delete($path)) {
                Log::warning('Could not delete a Wanted post photo.', ['path' => $path]);
            }
        }
    }

    public function reply(Request $request, WantedPost $post)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        abort_if($post->user_id === $request->user()->id, 403, 'You cannot message yourself.');
        $poster = User::findOrFail($post->user_id);
        if ($post->status !== 'open' || $poster->isRestricted()) {
            throw ValidationException::withMessages(['body' => 'This post is no longer accepting replies.']);
        }

        $conversation = DB::transaction(function () use ($request, $data, $post, $poster) {
            $conversation = ListingConversation::firstOrCreate([
                'service' => $post->service, 'listing_id' => $post->id, 'source' => 'wanted',
                'customer_id' => $post->user_id, 'provider_id' => $request->user()->id,
            ], ['listing_title' => $post->title]);
            $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);
            $conversation->touch();
            $poster->notify(new AppNotification('message', 'Someone replied to your post', $request->user()->name.' replied to "'.$post->title.'".', "/messages/{$conversation->id}", service: $post->service));
            app(RealtimePublisher::class)->publish((string) $request->user()->id, 'message');

            return $conversation;
        });

        return redirect("/messages/{$conversation->id}");
    }

    public function dto(WantedPost $post, ?User $viewer): array
    {
        return [
            'id' => $post->id, 'service' => $post->service, 'title' => $post->title, 'details' => $post->details,
            'city' => $post->city, 'neededOn' => $post->needed_on?->toDateString(), 'budget' => $post->budget,
            'status' => $post->status, 'createdAt' => $post->created_at->toIso8601String(),
            'mine' => $viewer?->id === $post->user_id,
            'author' => ['id' => $post->user->id, 'name' => $post->user->name, 'avatar_url' => $post->user->avatar_url],
            'photos' => $post->photos->map(fn (WantedPostPhoto $photo) => route('wanted-photos.show', $photo))->all(),
            'likesCount' => $post->likes_count, 'liked' => (bool) $post->liked,
        ];
    }
}
