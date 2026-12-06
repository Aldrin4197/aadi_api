<?php
namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\MarketplaceRequest;
use App\Models\ProviderRecord;
use App\Services\AadiPlusPerks;
use App\Services\ListingEngagement;
use App\Services\Marketplace;
use App\Services\ProviderRecords;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountDashboardController extends Controller
{
    public function __invoke(Request $request, Marketplace $market)
    {
        // The management dashboard is for approved providers; everyone else uses the map.
        if (!$request->user()->isApprovedProvider()) return redirect(route('map', absolute: false));
        $inventory = []; $recent = collect();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $query = $market->model($service)::query()
                ->where($service === 'raketeer' ? 'provider_id' : 'owner_id', $request->user()->id);
            if ($service === 'spaces') $query->where('category', 'space_rental');
            $inventory[] = [
                'service' => $service,
                'roleStatus' => $request->user()->{$market->statusField($service)}?->value ?? 'none',
                'total' => (clone $query)->count(),
                'published' => (clone $query)->where('status', $service === 'spaces' ? 'active' : 'available')->count(),
                'drafts' => (clone $query)->where('status', $service === 'spaces' ? 'draft' : 'inactive')->count(),
            ];
            foreach ((clone $query)->with($service === 'raketeer' ? 'provider' : 'owner')->latest()->orderByDesc('id')->limit(4)->get() as $record) {
                $item = $market->dto($record, $service, null, []);
                $recent->push(collect($item)->only(['id','service','title','photos','price','priceUnit','status','createdAt'])->all());
            }
        }
        $services = array_column(array_filter($inventory, fn ($item) => $item['roleStatus'] === 'approved'), 'service');
        $recent = $recent->sortByDesc('createdAt')->take(4)->values();
        $analytics = app(AadiPlusPerks::class)->summary($request->user())['analytics'];
        if ($analytics) $recent = app(ListingEngagement::class)->withAnalytics($recent);
        $upcoming = ProviderRecord::where('provider_id', $request->user()->id)->whereIn('service', $services)
            ->whereIn('status', ['scheduled', 'active'])->whereDate('starts_on', '>=', today())
            ->orderBy('starts_on')->orderBy('id')->limit(5)->get()
            ->map(fn ($record) => [
                'id' => $record->id, 'service' => $record->service, 'listingId' => $record->listing_id,
                'listingTitle' => $record->listing_title, 'kind' => $record->kind,
                'start' => $record->starts_on->toDateString(),
            ]);
        return Inertia::render('Account/Dashboard', [
            'inventory' => $inventory,
            'recentListings' => $recent,
            'analyticsEnabled' => $analytics,
            'recordCounts' => app(ProviderRecords::class)->counts($request->user(), $services),
            'pendingRequests' => MarketplaceRequest::where('provider_id', $request->user()->id)->where('status', 'pending')->count(),
            'upcomingRecords' => $upcoming,
        ])->toResponse($request)->header('Cache-Control', 'private, no-store');
    }
}
