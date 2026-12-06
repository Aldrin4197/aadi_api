<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\PortfolioPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PortfolioController extends Controller
{
    public function store(Request $request)
    {
        abort(410, 'Standalone portfolio items are no longer supported. Create a listing instead.');
    }

    public function update(Request $request, PortfolioItem $portfolioItem)
    {
        abort_unless($portfolioItem->user_id === $request->user()->id, 403);

        abort(410, 'Standalone portfolio items are archived and cannot be edited.');
    }

    public function archive(Request $request)
    {
        $request->validate(['page' => 'sometimes|integer|min:1']);
        $items = PortfolioItem::where('user_id', $request->user()->id)->with('photos')->latest()->latest('id')
            ->paginate(12)->withQueryString()->through(fn ($item) => [
                'id' => $item->id, 'service' => $item->service, 'title' => $item->title,
                'description' => $item->description, 'availability' => $item->availability,
                'photos' => $item->photos->map(fn ($photo) => route('portfolio-photos.show', $photo))->all(),
            ]);

        return Inertia::render('Marketplace/PortfolioArchive', ['items' => $items])
            ->toResponse($request)->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request, PortfolioItem $portfolioItem)
    {
        abort_unless($portfolioItem->user_id === $request->user()->id, 403);
        abort(410, 'Standalone portfolio items are archived and cannot be deleted here.');
    }

    public function photo(Request $request, PortfolioPhoto $portfolioPhoto)
    {
        abort_unless($portfolioPhoto->item && $portfolioPhoto->item->user_id === $request->user()->id, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($portfolioPhoto->path), 404);
        $stream = $disk->readStream($portfolioPhoto->path);
        $head = is_resource($stream) ? fread($stream, 512) : '';
        if (is_resource($stream)) {
            fclose($stream);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer((string) $head);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($portfolioPhoto->path, null, [
            'Content-Type' => $mime,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

}
