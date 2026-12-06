<?php

namespace App\Services;

use App\Models\MarketplaceRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ListingAvailability
{
    public function bookedIds(string $service, array $ids): array
    {
        if ($service === 'spaces' || !$ids) return [];

        return MarketplaceRequest::where('service', $service)->whereIn('listing_id', $ids)
            ->where('status', 'accepted')->whereDate('requested_at', '<=', today())
            ->where(fn ($q) => $q->whereDate('requested_until', '>=', today())
                ->orWhere(fn ($q) => $q->whereNull('requested_until')->whereDate('requested_at', '>=', today())))
            ->pluck('listing_id')->map(fn ($id) => (string) $id)->all();
    }

    public function bookedNow(Model $record, string $service): bool
    {
        return in_array((string) $record->getKey(), $this->bookedIds($service, [(string) $record->getKey()]), true);
    }

    public function availableNow(Model $record, string $service, ?bool $bookedNow = null): bool
    {
        $status = $record->status instanceof \BackedEnum ? $record->status->value : $record->status;
        $owner = $service === 'raketeer' ? $record->provider : $record->owner;
        $market = app(Marketplace::class);
        return $status === ($service === 'spaces' ? 'active' : 'available')
            && !(bool) $record->availability_paused && $owner && !$owner->isRestricted()
            && $market->approved($owner, $service) && !($bookedNow ?? $this->bookedNow($record, $service));
    }

    public function onlyAvailable(Builder $query, string $service): void
    {
        $market = app(Marketplace::class);
        $query->where('availability_paused', false)
            ->whereHas($service === 'raketeer' ? 'provider' : 'owner', function ($owner) use ($market, $service) {
                $owner->where($market->statusField($service), 'approved')->whereNull('deletion_scheduled_for')
                    ->where(fn ($q) => $q->whereNull('restriction_type')->orWhereNotIn('restriction_type', ['disabled', 'locked'])
                        ->orWhere(fn ($q) => $q->where('restriction_type', 'locked')
                            ->where(fn ($q) => $q->whereNull('restricted_until')->orWhere('restricted_until', '<=', now()))));
            });
        if ($service !== 'spaces') {
            $table = $query->getModel()->getTable();
            $query->whereNotExists(function ($q) use ($service, $table) {
                $q->selectRaw('1')->from('marketplace_requests')
                    ->whereColumn('marketplace_requests.listing_id', "$table.id")
                    ->where('marketplace_requests.service', $service)->where('marketplace_requests.status', 'accepted')
                    ->whereDate('marketplace_requests.requested_at', '<=', today())
                    ->where(fn ($q) => $q->whereDate('marketplace_requests.requested_until', '>=', today())
                        ->orWhere(fn ($q) => $q->whereNull('marketplace_requests.requested_until')->whereDate('marketplace_requests.requested_at', '>=', today())));
            });
        }
    }
}
