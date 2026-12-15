<?php
namespace App\Services;

use App\Models\{Listing, VehicleListing, ServiceListing, User};
use Illuminate\Database\Eloquent\{Builder, Model};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Canonical customer-facing contract over the existing admin/API tables. */
class Marketplace
{
    public function __construct(private ListingBadgeService $listingBadges, private AadiPlusPerks $perks) {}

    public const TYPES = [
        'spaces' => ['bedspace', 'boardingHouse', 'apartment', 'house', 'commercial'],
        'haul' => ['multicab', 'van', 'jeepney', 'truck', 'suv', 'motorcycle', 'bicycle'],
        'raketeer' => ['homeCleaning', 'repairService', 'tutoringService', 'eventsStaffing', 'plumbing', 'electrical', 'carpentry', 'cleaning', 'tutoring', 'itSupport', 'moving', 'applianceRepair'],
    ];
    public const SPACE_RATE_PERIODS = [
        'day' => 'Daily',
        'week' => 'Weekly',
        '2 weeks' => 'Every two weeks',
        'half month' => 'Twice monthly',
        'month' => 'Monthly',
        'year' => 'Yearly',
    ];
    public function model(string $service): string {
        return match($service) { 'spaces' => Listing::class, 'haul' => VehicleListing::class, 'raketeer' => ServiceListing::class, default => abort(404) };
    }
    public function statusField(string $service): string {
        return match($service) { 'spaces' => 'landlord_status', 'haul' => 'vehicle_owner_status', 'raketeer' => 'service_provider_status', default => abort(404) };
    }
    public function approved(User $user, string $service): bool {
        return $user->{$this->statusField($service)}?->value === 'approved';
    }
    public function find(string $service, string $id): Model { return $this->model($service)::findOrFail($id); }
    public function ownerColumn(string $service): string { return $service === 'raketeer' ? 'provider_id' : 'owner_id'; }
    public function owns(User $user, Model $record, string $service): bool {
        return (string) $record->{$this->ownerColumn($service)} === (string) $user->id;
    }
    public function authorize(User $user, Model $record, string $service): void {
        abort_unless($user->is_admin || $this->owns($user, $record, $service), 403);
    }
    public function listingStatus(Model $record, string $service): string {
        $status = $record->status instanceof \BackedEnum ? $record->status->value : $record->status;
        return $service === 'spaces' ? $status : match($status) { 'available' => 'active', 'inactive' => 'draft', 'rented' => 'rented', default => 'reserved' };
    }
    /** Restricts a listing query to a radius (km) around a point, nearest first. */
    public function nearby(Builder $query, string $service, float $lat, float $lng, float $radiusKm, bool $selectDistance = false): Builder {
        [$latColumn, $lngColumn] = $service === 'spaces' ? ['lat', 'lng'] : ['latitude', 'longitude'];
        // Distance in SQL, clamped for floating-point rounding at identical coordinates.
        $cosine = "cos(radians(?))*cos(radians($latColumn))*cos(radians($lngColumn)-radians(?))+sin(radians(?))*sin(radians($latColumn))";
        $distance = "6371 * acos(CASE WHEN ($cosine) > 1 THEN 1 WHEN ($cosine) < -1 THEN -1 ELSE ($cosine) END)";
        $bindings = array_merge([$lat, $lng, $lat], [$lat, $lng, $lat], [$lat, $lng, $lat]);
        if ($selectDistance) $query->select($query->getModel()->getTable().'.*')->selectRaw("($distance) AS distance", $bindings);
        // The radius is inlined as a float literal: SQLite compares bound (text) parameters as larger than any number.
        $radius = sprintf('%.6F', $radiusKm);
        return $query->whereNotNull($latColumn)->whereNotNull($lngColumn)
            ->whereRaw("($distance) <= $radius", $bindings)
            ->orderByRaw($distance, $bindings);
    }
    public function dto(Model $r, string $service, ?User $viewer = null, ?array $badges = null, ?bool $bookedNow = null): array {
        $space = $service === 'spaces'; $vehicle = $service === 'haul';
        $owner = $service === 'raketeer' ? $r->provider : $r->owner;
        $bookedNow ??= app(ListingAvailability::class)->bookedNow($r, $service);
        $badges ??= $this->listingBadges->forRecords([$r], $service, $viewer, $bookedNow ? [(string) $r->id => true] : [])[(string) $r->id];
        return [
            'id' => (string) $r->id, 'service' => $service,
            'ownerId' => (string) ($service === 'raketeer' ? $r->provider_id : $r->owner_id),
            'ownerName' => $service === 'raketeer' ? $r->provider?->name : $r->owner?->name,
            'ownerEmailVerified' => ($service === 'raketeer' ? $r->provider : $r->owner)?->email_verified_at !== null,
            'ownerAvatarUrl' => ($service === 'raketeer' ? $r->provider : $r->owner)?->avatar_url,
            'ownerBio' => ($service === 'raketeer' ? $r->provider : $r->owner)?->bio,
            'ownerAadiPlus' => $this->perks->memberVisible($owner),
            'providerApproved' => ($service === 'raketeer' ? $r->provider : $r->owner)?->{$this->statusField($service)}?->value === 'approved',
            'badges' => $badges,
            'title' => $r->title, 'description' => $r->description,
            'type' => $space ? $r->type?->value : ($vehicle ? $r->vehicle_type : $r->service_type),
            'price' => (float) ($space ? $r->price : ($vehicle ? $r->price_per_day : $r->price_amount)),
            'priceUnit' => $space ? $r->price_unit : ($vehicle ? 'day' : ($r->price_type === 'hourly' ? 'hour' : 'job')),
            'currency' => 'PHP',
            'minimumStayMonths' => $space ? $r->minimum_stay_months : null,
            'contractRules' => $space ? $r->contract_rules : null,
            'driverAvailable' => $vehicle ? (bool) $r->driver_available : false,
            'isSample' => (bool) $r->is_sample,
            'location' => ['lat' => ($space ? $r->lat : $r->latitude) === null ? null : (float) ($space ? $r->lat : $r->latitude),
                'lng' => ($space ? $r->lng : $r->longitude) === null ? null : (float) ($space ? $r->lng : $r->longitude),
                'address' => $space ? $r->address : ($vehicle ? $r->location : $r->service_area), 'city' => $space ? $r->city : null],
            'photos' => ($space ? $r->photos : $r->images) ?? [],
            'status' => $this->listingStatus($r, $service),
            'availabilityPaused' => (bool) $r->availability_paused || ($owner && $owner->isRestricted()),
            'bookedNow' => $bookedNow,
            'availableNow' => app(ListingAvailability::class)->availableNow($r, $service, $bookedNow),
            'details' => $vehicle ? array_filter(['brand' => $r->brand, 'model' => $r->model, 'year' => $r->year, 'transmission' => $r->transmission, 'fuel' => $r->fuel_type, 'seats' => $r->seating_capacity], fn ($value) => $value !== null && $value !== '') : (!$space ? array_filter(['category' => $r->service_category, 'response minutes' => $r->response_time_minutes, 'estimated minutes' => $r->estimated_duration_minutes], fn ($value) => $value !== null && $value !== '') : []),
            'comparison' => [
                'features' => array_values(array_filter(($space ? $r->amenities : ($vehicle ? $r->features : $r->skills_required)) ?? [], 'is_string')),
                'scope' => $vehicle && $r->seating_capacity ? $r->seating_capacity.' seats' :
                    (!$space && !$vehicle && $r->estimated_duration_minutes ? $r->estimated_duration_minutes.' minutes estimated' : null),
            ],
            'createdAt' => $r->created_at->toIso8601String(),
        ];
    }
    public function search(array $filters, ?User $viewer = null): array {
        $service = $filters['service'] ?? 'spaces';
        $space = $service === 'spaces';
        $priceColumn = $space ? 'price' : ($service === 'haul' ? 'price_per_day' : 'price_amount');
        $query = $this->model($service)::query()->with($service === 'raketeer' ? 'provider' : 'owner')
            ->where('status', $space ? 'active' : 'available');
        if ($space) $query->where('category', 'space_rental');
        if (!empty($filters['availableNowOnly'])) app(ListingAvailability::class)->onlyAvailable($query, $service);
        if (!empty($filters['q'])) $query->where(function ($q) use ($filters, $service) {
            $term = '%'.$filters['q'].'%';
            $q->where('title', 'like', $term)->orWhere($service === 'spaces' ? 'city' : ($service === 'haul' ? 'location' : 'service_area'), 'like', $term);
        });
        if (!empty($filters['type'])) $query->where($space ? 'type' : ($service === 'haul' ? 'vehicle_type' : 'service_type'), $filters['type']);
        foreach (['minPrice' => '>=', 'maxPrice' => '<='] as $key => $operator) {
            if (isset($filters[$key])) $query->where($priceColumn, $operator, $filters[$key]);
        }
        if (isset($filters['lat'], $filters['lng'])) {
            $this->nearby($query, $service, (float) $filters['lat'], (float) $filters['lng'], (float) ($filters['radiusKm'] ?? 10));
        } else $query->latest();
        $page = $query->paginate(30)->withQueryString();
        $records = $page->getCollection();
        if ($this->perks->enabled() && $this->perks->all()['priority_placement']['enabled']) {
            $records = $records->sortByDesc(fn ($r) => (int) (($service === 'raketeer' ? $r->provider : $r->owner)?->hasAadiPlus() ?? false))->values();
        }
        $booked = array_flip(app(ListingAvailability::class)->bookedIds($service, $records->pluck('id')->all()));
        $badges = $this->listingBadges->forRecords($records, $service, $viewer, $booked);
        $ratings = app(ListingEngagement::class)->ratingsForListings($service, $records->pluck('id')->all());
        return ['data' => $records->map(function ($r) use ($service, $viewer, $badges, $booked, $ratings) {
            $rating = $ratings->get((string) $r->id);
            return [...$this->dto($r, $service, $viewer, $badges[(string) $r->id], isset($booked[(string) $r->id])),
                'ratingAverage' => $rating ? round((float) $rating->average_rating, 1) : null,
                'ratingCount' => $rating ? (int) $rating->review_count : 0];
        })->values(),
            'meta' => ['total' => $page->total(), 'currentPage' => $page->currentPage(), 'lastPage' => $page->lastPage()]];
    }
    public function validated(Request $request, string $service, ?Model $record = null): array {
        $this->model($service);
        // Keep what a listing already has, so an expired membership never blocks editing it.
        $current = count(($service === 'spaces' ? $record?->photos : $record?->images) ?? []);
        $photoLimit = max(min($this->perks->limit('listing_photos', $request->user()) ?? 12, 12), $current);
        return $request->validate([
            'title' => 'required|string|max:255', 'description' => 'required|string|max:10000',
            'type' => ['required', Rule::in(self::TYPES[$service])], 'price' => 'required|numeric|min:0|max:99999999.99',
            'status' => ['required', Rule::in($service === 'spaces' ? ['draft','active','reserved','rented','archived'] : ($service === 'haul' ? ['draft','active','reserved','rented'] : ['draft','active','reserved']))],
            'location.lat' => 'required|numeric|between:-90,90', 'location.lng' => 'required|numeric|between:-180,180',
            'location.address' => 'required|string|max:255', 'location.city' => 'nullable|string|max:255',
            'photos' => 'present|array|max:'.$photoLimit, 'photos.*' => 'required|url:http,https|max:2048',
            'details.brand' => ($service === 'haul' ? 'required' : 'nullable').'|string|max:100',
            'details.model' => ($service === 'haul' ? 'required' : 'nullable').'|string|max:100',
            'details.year' => ($service === 'haul' ? 'required' : 'nullable').'|integer|min:1950|max:'.(date('Y')+1),
            'priceUnit' => ['nullable', Rule::in($service === 'spaces' ? array_keys(self::SPACE_RATE_PERIODS) : ['month', 'day', 'job', 'hour'])],
            'minimumStayMonths' => 'nullable|integer|min:1|max:1200',
            'contractRules' => 'nullable|string|max:5000',
            'driverAvailable' => 'sometimes|boolean',
        ]);
    }
    /** Published listings across all categories; subject to the active listings perk. */
    public function activeCount(User $owner): int {
        return Listing::where('owner_id', $owner->id)->where('status', 'active')->count()
            + VehicleListing::where('owner_id', $owner->id)->where('status', 'available')->count()
            + ServiceListing::where('provider_id', $owner->id)->where('status', 'available')->count();
    }
    private function assertCanPublish(User $owner): void {
        $limit = $this->perks->limit('active_listings', $owner);
        if ($owner->is_admin || $limit === null || $this->activeCount($owner) < $limit) return;
        throw \Illuminate\Validation\ValidationException::withMessages(['status' => "You can have up to {$limit} published listings. ".($owner->hasAadiPlus() ? 'Unpublish one first.' : 'Unpublish one, or upgrade to Aadi Plus for a higher limit.')]);
    }
    public function save(User $user, string $service, array $data, ?Model $record = null): Model {
        if ($record) $this->authorize($user, $record, $service);
        abort_unless($user->is_admin || $this->approved($user, $service), 403, 'Apply and get approved for this provider role before managing listings.');
        $owner = $record ? User::findOrFail($record->{$this->ownerColumn($service)}) : $user;
        abort_if($data['status'] === 'active' && !$this->approved($owner, $service), 403, 'Provider approval is required to publish. Save a draft while your application is reviewed.');
        if ($data['status'] === 'active' && !($record && $this->listingStatus($record, $service) === 'active')) $this->assertCanPublish($owner);
        if ($service === 'spaces') $status = $data['status'];
        else $status = match($data['status']) { 'active' => 'available', 'draft' => 'inactive', 'rented' => 'rented', default => $service === 'haul' ? 'maintenance' : 'busy' };
        $base = ['title' => $data['title'], 'description' => $data['description'], 'status' => $status];
        $location = $data['location'];
        $fields = match($service) {
            'spaces' => ['owner_id'=>$owner->id,'owner_name'=>$owner->name,'category'=>'space_rental','type'=>$data['type'],'price'=>$data['price'],'price_unit'=>$data['priceUnit'] ?? $record?->price_unit ?? 'month','lat'=>$location['lat'],'lng'=>$location['lng'],'address'=>$location['address'],'city'=>$location['city'] ?? null,'photos'=>$data['photos'], ...array_intersect_key($data, array_flip(['minimumStayMonths', 'contractRules']))],
            'haul' => ['owner_id'=>$owner->id,'vehicle_type'=>$data['type'],'price_per_day'=>$data['price'],'location'=>$location['address'],'latitude'=>$location['lat'],'longitude'=>$location['lng'],'images'=>$data['photos'],'brand'=>$data['details']['brand'],'model'=>$data['details']['model'],'year'=>$data['details']['year'], ...(array_key_exists('driverAvailable', $data) ? ['driver_available'=>$data['driverAvailable']] : [])],
            'raketeer' => ['provider_id'=>$owner->id,'service_type'=>$data['type'],'price_amount'=>$data['price'],'price_type'=>($data['priceUnit'] ?? 'job') === 'hour' ? 'hourly' : 'fixed','service_area'=>$location['address'],'latitude'=>$location['lat'],'longitude'=>$location['lng'],'images'=>$data['photos']],
        };
        if ($service === 'spaces') {
            if (array_key_exists('minimumStayMonths', $fields)) { $fields['minimum_stay_months'] = $fields['minimumStayMonths']; unset($fields['minimumStayMonths']); }
            if (array_key_exists('contractRules', $fields)) { $fields['contract_rules'] = $fields['contractRules']; unset($fields['contractRules']); }
        }
        $record ??= new ($this->model($service));
        $record->fill([...$base, ...$fields]);
        $record->save();
        return $record->fresh();
    }
}
