<?php

namespace App\Services;

use App\Support\MarketplaceServices;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketplaceListingValidator
{
    public function __construct(private AadiPlusPerks $perks) {}

    public function validate(Request $request, string $service, ?Model $record = null): array
    {
        MarketplaceServices::get($service);
        // Existing photos remain editable even after a membership expires.
        $current = count(($service === 'spaces' ? $record?->photos : $record?->images) ?? []);
        $photoLimit = max(min($this->perks->limit('listing_photos', $request->user()) ?? 12, 12), $current);

        return $request->validate([
            'title' => 'required|string|max:255', 'description' => 'required|string|max:10000',
            'type' => ['required', Rule::in(Marketplace::TYPES[$service])], 'price' => 'required|numeric|min:0|max:99999999.99',
            'status' => ['required', Rule::in($service === 'spaces' ? ['draft','active','reserved','rented','archived'] : ($service === 'haul' ? ['draft','active','reserved','rented'] : ['draft','active','reserved']))],
            'location.lat' => 'required|numeric|between:-90,90', 'location.lng' => 'required|numeric|between:-180,180',
            'location.address' => 'required|string|max:255', 'location.city' => 'nullable|string|max:255',
            'photos' => 'present|array|max:'.$photoLimit, 'photos.*' => 'required|url:http,https|max:2048',
            'details.brand' => ($service === 'haul' ? 'required' : 'nullable').'|string|max:100',
            'details.model' => ($service === 'haul' ? 'required' : 'nullable').'|string|max:100',
            'details.year' => ($service === 'haul' ? 'required' : 'nullable').'|integer|min:1950|max:'.(date('Y')+1),
            'priceUnit' => ['nullable', Rule::in($service === 'spaces' ? array_keys(Marketplace::SPACE_RATE_PERIODS) : ['month', 'day', 'job', 'hour'])],
            'minimumStayMonths' => 'nullable|integer|min:1|max:1200',
            'contractRules' => 'nullable|string|max:5000',
            'driverAvailable' => 'sometimes|boolean',
        ]);
    }
}
