<?php
namespace App\Http\Controllers\Marketplace;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\MarketplaceRequest;
use App\Services\Marketplace;
use App\Services\LandingPage;
use App\Services\AadiPlusPerks;
use App\Services\ListingAvailability;
use App\Services\ListingBadgeService;
use App\Services\ListingEngagement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MarketplaceController extends Controller {
    public function __construct(
        private Marketplace $market,
        private LandingPage $landing,
        private ListingEngagement $engagement,
        private ListingAvailability $availability,
        private ListingBadgeService $badges,
        private AadiPlusPerks $perks,
    ) {}
    private function filters(Request $r): array {
        return $r->validate(['service'=>['sometimes',Rule::in(array_keys(Marketplace::TYPES))], 'locationName'=>'nullable|string|max:255', 'q'=>'nullable|string|max:150', 'type'=>'nullable|string|max:80',
            'lat'=>'nullable|required_with:lng|numeric|between:-90,90','lng'=>'nullable|required_with:lat|numeric|between:-180,180',
            'radiusKm'=>'nullable|numeric|min:1|max:200','minPrice'=>'nullable|numeric|min:0','maxPrice'=>['nullable','numeric','min:0',...($r->filled('minPrice') ? ['gte:minPrice'] : [])],'page'=>'nullable|integer|min:1']);
    }
    public function index(Request $r) {
        // Signed-in users go straight to the map; the marketing landing page is for visitors.
        if ($r->user() && $r->path() === '/') return redirect(route('map', absolute: false).($r->getQueryString() ? '?'.$r->getQueryString() : ''));
        $filters = $this->filters($r);
        $selection = $r->validate([
            'mapService'=>['required_with:mapListing,mapAction', Rule::in(array_keys(Marketplace::TYPES))],
            'mapListing'=>'required_with:mapService,mapAction|string|max:100',
            'mapAction'=>['required_with:mapService,mapListing', Rule::in(['map', 'directions'])],
        ]);
        $mapItem = null;
        if (isset($selection['mapListing'])) {
            $record = $this->market->find($selection['mapService'], $selection['mapListing']);
            abort_unless($this->market->listingStatus($record, $selection['mapService']) === 'active'
                && ($selection['mapService'] !== 'spaces' || $record->category?->value === 'space_rental'), 404);
            $mapItem = $this->market->dto($record, $selection['mapService'], $r->user());
            $filters['service'] = $selection['mapService'];
        }
        $searchFilters = $filters + ['availableNowOnly' => !$r->query()];
        return Inertia::render('Marketplace/Explore', [
            'results'=>$this->market->search($searchFilters, $r->user()), 'filters'=>(object)$filters, 'types'=>Marketplace::TYPES,
            'mapItem'=>$mapItem, 'mapAction'=>$selection['mapAction'] ?? null,
            ...($r->path() === '/' ? ['landing'=>fn () => $this->landing->content()] : []),
        ]);
    }
    public function search(Request $r) { return response()->json($this->market->search($this->filters($r), $r->user())); }
    public function show(Request $r, string $service, string $id) {
        $r->validate(['reviewPage'=>'sometimes|integer|min:1']);
        $record = $this->market->find($service,$id); $item = $this->market->dto($record,$service,$r->user());
        if ($item['status'] !== 'active') { abort_unless($r->user(),404); $this->market->authorize($r->user(),$record,$service); }
        else {
            try { $this->engagement->recordMarketplaceView($service, (string) $record->id, $r->user(), $r->ip(), $item['ownerId']); }
            catch (\Throwable $error) { report($error); }
        }
        $unavailableDates = $service === 'spaces' ? [] : MarketplaceRequest::where('service', $service)
            ->where('listing_id', $id)->where('status', 'accepted')
            ->where(fn ($query) => $query->whereDate('requested_until', '>=', today())->orWhere(fn ($query) => $query->whereNull('requested_until')->whereDate('requested_at', '>=', today())))
            ->orderBy('requested_at')->get(['requested_at', 'requested_until'])
            ->map(fn ($booking) => ['start' => $booking->requested_at->toDateString(), 'end' => ($booking->requested_until ?? $booking->requested_at)->toDateString()])->all();
        $alertSubscribed = $r->user() && \Illuminate\Support\Facades\DB::table('listing_availability_alerts')
            ->where('user_id', $r->user()->id)->where('service', $service)->where('listing_id', $id)->exists();
        return $r->is('api/*') ? response()->json(['data'=>$item, 'unavailableDates'=>$unavailableDates])
            : Inertia::render('Marketplace/Show', ['listing'=>$item, 'unavailableDates'=>$unavailableDates, 'engagement'=>$this->engagement->summary($service, $id, $r->user()?->id), 'timezone'=>config('app.timezone'), 'alertSubscribed'=>(bool) $alertSubscribed])
                ->toResponse($r)->header('Cache-Control', 'private, no-store');
    }
    public function manage(Request $r, ?array $editing = null) {
        $listings = collect(); $statuses = [];
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $statuses[$service] = $r->user()->{$this->market->statusField($service)}?->value ?? 'none';
            $records = $this->market->model($service)::with($service === 'raketeer' ? 'provider' : 'owner')
                ->where($service === 'raketeer' ? 'provider_id' : 'owner_id',$r->user()->id)->latest()->get();
            $booked = array_flip($this->availability->bookedIds($service, $records->pluck('id')->all()));
            $badges = $this->badges->forRecords($records, $service, $r->user(), $booked);
            foreach ($records as $record) $listings->push($this->market->dto($record,$service,$r->user(),$badges[(string) $record->id],isset($booked[(string) $record->id])));
        }
        if ($this->perks->summary($r->user())['analytics'])
            $listings = $this->engagement->withAnalytics($listings);
        return Inertia::render('Marketplace/Manage',['listings'=>$listings,'statuses'=>$statuses, 'listingTypes'=>Marketplace::TYPES, 'rentalPeriods'=>Marketplace::SPACE_RATE_PERIODS, 'initialEdit'=>$editing]);
    }
    public function form(Request $r, string $service, ?string $id = null) {
        $this->market->model($service);
        if (!$this->market->approved($r->user(),$service) && !$r->user()->is_admin) return redirect('/provider-applications/'.$service);
        $record = $id ? $this->market->find($service,$id) : null;
        if ($record) $this->market->authorize($r->user(),$record,$service);
        if ($record) return $this->manage($r, ['listing'=>$this->market->dto($record,$service), 'approved'=>$this->market->approved($r->user(),$service)]);
        return Inertia::render('Marketplace/Form',['service'=>$service,'listing'=>$record ? $this->market->dto($record,$service) : null,'types'=>Marketplace::TYPES[$service], 'rentalPeriods'=>Marketplace::SPACE_RATE_PERIODS, 'approved'=>$this->market->approved($r->user(),$service)]);
    }
    public function store(Request $r, string $service) {
        $record=$this->market->save($r->user(),$service,$this->market->validated($r,$service));
        return $r->is('api/*') ? response()->json(['data'=>$this->market->dto($record,$service)],201) : redirect('/my-listings')->with('success','Listing created.');
    }
    public function update(Request $r,string $service,string $id) {
        $record=$this->market->find($service,$id); $this->market->authorize($r->user(),$record,$service);
        $record=$this->market->save($r->user(),$service,$this->market->validated($r,$service,$record),$record);
        return $r->is('api/*') ? response()->json(['data'=>$this->market->dto($record,$service)]) : redirect('/my-listings')->with('success','Listing updated.');
    }
    public function availability(Request $r, string $service, string $id) {
        $data = $r->validate(['paused' => ['required', 'boolean']]);
        $record = $this->market->find($service, $id);
        $this->market->authorize($r->user(), $record, $service);
        abort_unless($r->user()->is_admin || $this->market->approved($r->user(), $service), 403);
        $record->availability_paused = $data['paused'];
        $record->save();
        if ($r->is('api/*')) return response()->json(['data' => $this->market->dto($record, $service)]);
        return back()->with('success', $data['paused'] ? 'Listing availability paused.' : 'Listing availability resumed.');
    }
    public function destroy(Request $r,string $service,string $id) {
        $record=$this->market->find($service,$id); $this->market->authorize($r->user(),$record,$service); $record->delete();
        return $r->is('api/*') ? response()->noContent() : back()->with('success','Listing deleted.');
    }
    public function upload(Request $r) {
        $r->validate(['photo'=>'required|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000']);
        $path=$r->file('photo')->store('listing-photos/'.$r->user()->id,'public');
        if (!$path) throw \Illuminate\Validation\ValidationException::withMessages(['photo'=>'Could not save the photo. Please try again or contact support.']);
        return response()->json(['url'=>\App\Services\ListingPhotos::url($path)],201);
    }
}
