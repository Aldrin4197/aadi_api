<?php
namespace App\Services;
use App\Models\ListingView;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ListingEngagement {
    public function withAnalytics(Collection $listings): Collection {
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $ids = $listings->where('service', $service)->pluck('id')->all();
            if (!$ids) continue;
            $views = DB::table($service === 'spaces' ? 'listing_views' : 'marketplace_listing_views')
                ->whereIn('listing_id', $ids)->where('viewed_at', '>=', now()->subDays(7))
                ->when($service !== 'spaces', fn ($query) => $query->where('service', $service))
                ->selectRaw('listing_id, count(*) as total')->groupBy('listing_id')->pluck('total', 'listing_id');
            $saves = DB::table($service === 'spaces' ? 'favorites' : 'marketplace_saves')
                ->whereIn('listing_id', $ids)
                ->when($service !== 'spaces', fn ($query) => $query->where('service', $service))
                ->selectRaw('listing_id, count(*) as total')->groupBy('listing_id')->pluck('total', 'listing_id');
            $listings = $listings->map(function ($item) use ($service, $views, $saves) {
                if ($item['service'] === $service) $item['analytics'] = ['views7Days' => (int) ($views[$item['id']] ?? 0), 'currentSaves' => (int) ($saves[$item['id']] ?? 0)];
                return $item;
            });
        }
        return $listings;
    }
    /** Counts one view per visitor per listing every 30 minutes, ignoring the owner and admins. */
    public function recordView(string $listingId, ?User $viewer, ?string $ip, string $ownerId): void {
        if ($viewer && ($viewer->is_admin || (string) $viewer->id === $ownerId)) return;
        $recent = ListingView::where('listing_id', $listingId)->where('viewed_at', '>=', now()->subMinutes(30))
            ->when($viewer, fn ($q) => $q->where('user_id', $viewer->id), fn ($q) => $q->whereNull('user_id')->where('ip_address', $ip));
        if ($recent->exists()) return;
        ListingView::create(['listing_id' => $listingId, 'user_id' => $viewer?->id, 'ip_address' => $ip, 'viewed_at' => now()]);
    }
    /** Count detail views from each visitor at most once per 30 minutes. */
    public function recordMarketplaceView(string $service, string $listingId, ?User $viewer, ?string $ip, string $ownerId): void {
        if ($service === 'spaces') {
            $this->recordView($listingId, $viewer, $ip, $ownerId);
            return;
        }
        if ($viewer && ($viewer->is_admin || (string) $viewer->id === $ownerId)) return;
        $query = DB::table('marketplace_listing_views')->where('service', $service)->where('listing_id', $listingId)
            ->where('viewed_at', '>=', now()->subMinutes(30))
            ->when($viewer, fn ($q) => $q->where('user_id', $viewer->id), fn ($q) => $q->whereNull('user_id')->where('ip_address', $ip));
        if ($query->exists()) return;
        DB::table('marketplace_listing_views')->insert(['service' => $service, 'listing_id' => $listingId,
            'user_id' => $viewer?->id, 'ip_address' => $ip, 'viewed_at' => now()]);
    }
    public function saves(string $service, string $id) {
        return $service === 'spaces'
            ? DB::table('favorites')->where('listing_id', $id)
            : DB::table('marketplace_saves')->where('service', $service)->where('listing_id', $id);
    }
    public function reviews(string $service, string $id) {
        return DB::table('marketplace_reviews')->where('service', $service)->where('listing_id', $id);
    }
    public function ratingsForListings(string $service, array $ids): Collection {
        if (!$ids) return collect();
        return DB::table('marketplace_reviews')->where('service', $service)->whereIn('listing_id', $ids)
            ->selectRaw('listing_id, COUNT(*) as review_count, AVG(rating) as average_rating')
            ->groupBy('listing_id')->get()->keyBy('listing_id');
    }
    public function summary(string $service, string $id, ?string $userId = null): array {
        $counts = $this->reviews($service, $id)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $total = (int) $counts->sum();
        $sum = $counts->reduce(fn ($sum, $count, $rating) => $sum + $rating * $count, 0);
        $reviews = $this->reviews($service, $id)->join('users', 'users.id', '=', 'marketplace_reviews.user_id')
            ->select('marketplace_reviews.id', 'rating', 'body', 'marketplace_reviews.updated_at', 'users.name', 'users.avatar_url')
            ->orderByDesc('marketplace_reviews.id')->paginate(10, ['*'], 'reviewPage')->withQueryString();
        return [
            'saved' => $userId ? $this->saves($service, $id)->where('user_id', $userId)->exists() : false,
            'average' => $total ? round($sum / $total, 1) : null,
            'count' => $total,
            'breakdown' => collect(range(5, 1))->map(fn ($rating) => ['rating'=>$rating, 'count'=>(int) ($counts[$rating] ?? 0)]),
            'reviews' => $reviews,
            'myReview' => $userId ? $this->reviews($service, $id)->where('user_id', $userId)->first(['rating', 'body']) : null,
        ];
    }
}
