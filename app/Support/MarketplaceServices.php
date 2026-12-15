<?php

namespace App\Support;

use App\Models\Listing;
use App\Models\ServiceListing;
use App\Models\User;
use App\Models\VehicleListing;

final class MarketplaceServices
{
    public const ALL = [
        'spaces' => ['label' => 'Spaces', 'model' => Listing::class, 'live' => 'active', 'status' => 'landlord_status'],
        'haul' => ['label' => 'Vehicles', 'model' => VehicleListing::class, 'live' => 'available', 'status' => 'vehicle_owner_status'],
        'raketeer' => ['label' => 'Rakets', 'model' => ServiceListing::class, 'live' => 'available', 'status' => 'service_provider_status'],
    ];

    public static function get(string $service): array
    {
        return self::ALL[$service] ?? abort(404);
    }

    public static function approved(User $user, string $service): bool
    {
        return $user->{self::get($service)['status']}?->value === 'approved';
    }
}
