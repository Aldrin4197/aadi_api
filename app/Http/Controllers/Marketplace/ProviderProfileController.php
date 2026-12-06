<?php
namespace App\Http\Controllers\Marketplace;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\PortfolioItem;
use App\Models\WantedPost;
use App\Services\{ListingBadgeService, Marketplace};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
class ProviderProfileController extends Controller {
    public function __invoke(Request $request, User $user, Marketplace $market) {
        $rules = ['service'=>['sometimes',Rule::in(array_keys(Marketplace::TYPES))], 'page'=>'sometimes|integer|min:1', 'portfolio_page'=>'sometimes|integer|min:1'];
        if (! $request->is('api/*')) $rules['posts_page'] = 'sometimes|integer|min:1';
        $input = $request->validate($rules);
        $counts = []; $approved = [];
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $query = $market->model($service)::where($service === 'raketeer' ? 'provider_id' : 'owner_id', $user->id)
                ->where('status', $service === 'spaces' ? 'active' : 'available');
            if ($service === 'spaces') $query->where('category', 'space_rental');
            $counts[$service] = $query->count();
            if ($market->approved($user, $service)) $approved[] = $service;
        }
        $service = $input['service'] ?? (array_search(true, array_map(fn ($count) => $count > 0, $counts), true) ?: 'spaces');
        $viewer = $request->is('api/*') ? Auth::guard('sanctum')->user() : $request->user();
        $query = $market->model($service)::where($service === 'raketeer' ? 'provider_id' : 'owner_id', $user->id)
            ->where('status', $service === 'spaces' ? 'active' : 'available');
        if ($service === 'spaces') $query->where('category', 'space_rental');
        $page = $query->with($service === 'raketeer' ? 'provider' : 'owner')->latest()->paginate(12)->withQueryString();
        $booked = array_flip(app(\App\Services\ListingAvailability::class)->bookedIds($service, $page->getCollection()->pluck('id')->all()));
        $badges = app(ListingBadgeService::class)->forRecords($page->getCollection(), $service, $viewer, $booked);
        $results = $page->through(function ($record) use ($market, $service, $viewer, $badges, $booked) {
            $item = $market->dto($record, $service, $viewer, $badges[(string) $record->id], isset($booked[(string) $record->id]));
            // Public profile cards expose only preview fields, never exact coordinates or full description.
            return array_intersect_key($item, array_flip(['id','service','title','type','price','priceUnit','currency','photos','ownerId','ownerName','ownerAvatarUrl','ownerEmailVerified','ownerAadiPlus','providerApproved','availabilityPaused','availableNow','bookedNow','badges']))
                + ['location'=>['city'=>$service === 'spaces' ? $record->city : null]];
        });
        $likes = DB::table('profile_likes')->where('profile_id', $user->id);
        $data = ['provider'=>[
            'id'=>(string)$user->id, 'name'=>$user->name, 'avatar_url'=>$user->avatar_url,
            'emailVerified'=>$user->email_verified_at !== null, 'bio'=>$user->bio, 'city'=>$user->city, 'memberSince'=>$user->created_at?->format('Y'),
            'approvedRoles'=>$approved, 'aadiPlus'=>app(\App\Services\AadiPlusPerks::class)->memberVisible($user),
        ], 'profileLikes'=>['count'=>(clone $likes)->count(), 'liked'=>$viewer ? (clone $likes)->where('user_id', $viewer->id)->exists() : false],
            'counts'=>$counts, 'service'=>$service, 'results'=>$results, 'portfolio'=>$approved ? $results : null];
        if ($request->is('api/*')) return response()->json($data)->header('Cache-Control', 'private, no-store');
        $data['trustScore'] = $user->trust_score;
        $data['posts'] = null;
        if ($viewer && $viewer->hasCompleteProfile()) {
            $data['posts'] = WantedPost::query()->where('user_id', $user->id)
                ->with(['user:id,name,avatar_path,avatar_url', 'photos'])
                ->withCount('likes')->withExists(['likes as liked' => fn ($query) => $query->where('users.id', $viewer->id)])
                ->when(! $viewer->is($user), fn ($query) => $query->where('status', 'open'))
                ->latest()->latest('id')->paginate(12, ['*'], 'posts_page')->withQueryString()
                ->through(fn (WantedPost $post) => app(WantedPostController::class)->dto($post, $viewer));
        }
        if ($viewer && $viewer->is($user)) {
            $data += [
                'profile' => $viewer->only(['name','email','phone','bio','city','address','birth_date','sex_assigned_at_birth','avatar_url','email_verified_at']),
                'profileIncomplete' => ! $viewer->hasCompleteProfile(),
                'mustVerifyEmail' => $viewer instanceof \Illuminate\Contracts\Auth\MustVerifyEmail,
                'status' => session('status'),
                'legacyPortfolioCount' => PortfolioItem::where('user_id', $viewer->id)->count(),
            ];
        }
        return Inertia::render('Marketplace/ProviderProfile', $data)->toResponse($request)->header('Cache-Control', 'private, no-store');
    }
}
