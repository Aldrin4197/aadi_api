<?php

namespace App\Services;

use App\Models\MarketplaceRequest;
use App\Models\ProviderRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProviderRecords
{
    public function counts(User $user, array $services): array
    {
        $query = ProviderRecord::where('provider_id', $user->id)->whereIn('service', $services);
        return [
            'viewings' => (clone $query)->where('kind', 'viewing')->where('status', 'scheduled')->count(),
            'current' => (clone $query)->whereIn('kind', ['tenancy', 'rental', 'job'])
                ->whereIn('status', ['scheduled', 'active'])->whereDate('starts_on', '<=', today())
                ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', today()))->count(),
            'upcoming' => (clone $query)->whereIn('status', ['scheduled', 'active'])->whereDate('starts_on', '>', today())->count(),
            'recordedCents' => (int) DB::table('provider_payments')
                ->join('provider_records', 'provider_records.id', '=', 'provider_payments.provider_record_id')
                ->where('provider_records.provider_id', $user->id)->whereIn('provider_records.service', $services)
                ->whereNull('provider_payments.voided_at')->sum('provider_payments.amount_cents'),
        ];
    }
    public function accepted(MarketplaceRequest $request): void
    {
        ProviderRecord::firstOrCreate(['request_id' => $request->id], [
            'provider_id' => $request->provider_id, 'customer_id' => $request->customer_id,
            'service' => $request->service, 'listing_id' => $request->listing_id, 'listing_title' => $request->listing_title,
            'kind' => match ($request->service) { 'spaces' => 'viewing', 'haul' => 'rental', 'raketeer' => 'job' },
            'status' => 'scheduled', 'starts_on' => $request->requested_at->toDateString(),
            'ends_on' => $request->requested_until?->toDateString(),
        ]);
    }

    public function cancelled(MarketplaceRequest $request): void
    {
        ProviderRecord::where('request_id', $request->id)->whereIn('status', ['scheduled', 'active'])->update(['status' => 'cancelled']);
    }

    public static function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
