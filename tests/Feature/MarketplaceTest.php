<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketplaceTest extends TestCase {
    use RefreshDatabase;
    private function payload(string $service, string $status = 'active'): array {
        return ['title'=>'Nearby '.$service,'description'=>'A useful listing for the neighborhood.',
            'type'=>Marketplace::TYPES[$service][0], 'price'=>1250, 'status'=>$status,
            'location'=>['lat'=>11.7753,'lng'=>124.8861,'address'=>'Catbalogan','city'=>'Catbalogan'],
            'photos'=>[], 'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024]];
    }
    private function provider(): User {
        return User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
    }
    public function test_public_browsing_and_guest_write_protection(): void {
        $this->withoutVite()->get('/')->assertOk();
        $this->getJson('/api/v1/offers?service=spaces')->assertOk()->assertJsonPath('meta.total',0);
        $this->postJson('/api/v1/offers/spaces',$this->payload('spaces'))->assertUnauthorized();
    }
    public function test_map_handoff_resolves_only_public_listings_even_when_filtered_out(): void {
        $this->withoutVite();
        $market = app(Marketplace::class);
        $owner = $this->provider();
        $record = $market->save($owner, 'haul', $this->payload('haul'));
        $params = ['mapService'=>'haul', 'mapListing'=>(string) $record->id, 'mapAction'=>'directions', 'q'=>'nothing matches'];
        $this->get('/explore?'.http_build_query($params))->assertOk()->assertInertia(fn ($page) => $page
            ->component('Marketplace/Explore')->where('mapItem.id', (string) $record->id)
            ->where('mapItem.service', 'haul')->where('mapAction', 'directions')
            ->where('filters.service', 'haul')->where('results.meta.total', 0));
        $draft = $market->save($owner, 'haul', $this->payload('haul', 'draft'));
        $this->get('/explore?'.http_build_query([...$params, 'mapListing'=>(string) $draft->id]))->assertNotFound();
        $this->get('/explore?'.http_build_query([...$params, 'mapListing'=>'missing']))->assertNotFound();
        $this->getJson('/explore?'.http_build_query([...$params, 'mapService'=>'invalid']))->assertUnprocessable();
        $this->getJson('/explore?'.http_build_query([...$params, 'mapAction'=>'invalid']))->assertUnprocessable();
        $this->getJson('/explore?mapService=haul')->assertUnprocessable();
        $noLocation = $market->save($owner, 'haul', [...$this->payload('haul'), 'location'=>['lat'=>null, 'lng'=>null, 'address'=>'Catbalogan']]);
        $this->get('/explore?'.http_build_query([...$params, 'mapListing'=>(string) $noLocation->id]))->assertOk()
            ->assertInertia(fn ($page) => $page->where('mapItem.id', (string) $noLocation->id)->where('mapItem.location.lat', null)->where('mapItem.location.lng', null));
        $space = $market->save($owner, 'spaces', $this->payload('spaces'));
        $space->category = \App\Enums\ListingCategory::VEHICLE_RENTAL;
        $space->save();
        $this->get('/explore?'.http_build_query([...$params, 'mapService'=>'spaces', 'mapListing'=>(string) $space->id]))->assertNotFound();
    }
    public function test_guests_can_search_but_listing_details_require_login_for_every_category(): void {
        $this->withoutVite();
        $owner = $this->provider();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $record = app(Marketplace::class)->save($owner, $service, $this->payload($service));
            $this->get('/?service='.$service.'&q=Nearby')->assertOk();
            $url = '/offers/'.$service.'/'.$record->id;
            $this->get($url)->assertRedirect('/login');
            $this->assertSame(url($url), session('url.intended'));
        }
    }
    public function test_login_returns_to_selected_listing_and_regular_user_can_read_it(): void {
        $this->withoutVite();
        $record = app(Marketplace::class)->save($this->provider(), 'spaces', $this->payload('spaces'));
        $url = '/offers/spaces/'.$record->id;
        $user = User::factory()->create();
        $this->get($url)->assertRedirect('/login');
        $this->post('/login', ['email'=>$user->email, 'password'=>'password'])->assertRedirect($url);
        $this->get($url)->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
    }
    public function test_registration_preserves_selected_listing_through_login_and_register_pages(): void {
        $this->withoutVite();
        $record = app(Marketplace::class)->save($this->provider(), 'haul', $this->payload('haul'));
        $url = '/offers/haul/'.$record->id;
        $this->get($url)->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->post('/register', ['name'=>'New customer', 'email'=>'customer@example.com',
            'birth_date'=>'1990-01-01', 'password'=>'password', 'password_confirmation'=>'password'])->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();
        $this->get($url)->assertRedirect('/profile');
        $this->patch('/profile', ['name'=>'New customer', 'email'=>'customer@example.com', 'birth_date'=>'1990-01-01',
            'sex_assigned_at_birth'=>'prefer_not_to_say', 'city'=>'Catbalogan', 'address'=>'Private address'])->assertSessionHasNoErrors();
        $this->get($url)->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
    }
    public function test_all_services_share_crud_and_admin_records(): void {
        $owner=$this->provider();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $response=$this->actingAs($owner)->postJson('/api/v1/offers/'.$service,$this->payload($service))->assertCreated();
            $id=$response->json('data.id');
            $this->assertDatabaseHas(match($service){'spaces'=>'listings','haul'=>'vehicle_listings','raketeer'=>'service_listings'},['id'=>$id]);
            $this->getJson('/api/v1/offers?service='.$service)->assertOk()->assertJsonPath('data.0.id',$id)->assertJsonPath('data.0.location.lat',11.7753);
            $this->putJson('/api/v1/offers/'.$service.'/'.$id,[...$this->payload($service),'title'=>'Updated'])->assertOk()->assertJsonPath('data.title','Updated');
            $this->deleteJson('/api/v1/offers/'.$service.'/'.$id)->assertNoContent();
            $this->getJson('/api/v1/offers/'.$service.'/'.$id)->assertNotFound();
        }
    }
    public function test_property_price_periods_are_saved_exposed_and_preserved_on_edit(): void {
        $owner = $this->provider();
        $this->actingAs($owner);
        $response = $this->postJson('/api/v1/offers/spaces', $this->payload('spaces'))->assertCreated()->assertJsonPath('data.priceUnit', 'month');
        $id = $response->json('data.id');
        foreach (array_keys(Marketplace::SPACE_RATE_PERIODS) as $period) {
            $this->putJson("/api/v1/offers/spaces/$id", [...$this->payload('spaces'), 'priceUnit' => $period])
                ->assertOk()->assertJsonPath('data.priceUnit', $period);
            $this->getJson('/api/v1/offers?service=spaces')->assertOk()->assertJsonPath('data.0.priceUnit', $period);
        }
        $this->putJson("/api/v1/offers/spaces/$id", $this->payload('spaces'))->assertOk()->assertJsonPath('data.priceUnit', 'year');
        $this->putJson("/api/v1/offers/spaces/$id", [...$this->payload('spaces'), 'priceUnit' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('priceUnit');
        $this->putJson("/api/listings/$id", ['priceUnit' => 'half month'])->assertOk()->assertJsonPath('priceUnit', 'half month');
        $this->putJson("/api/listings/$id", ['title' => 'Edited'])->assertOk()->assertJsonPath('priceUnit', 'half month');
        $this->putJson("/api/listings/$id", ['priceUnit' => 'invalid'])->assertUnprocessable()->assertJsonValidationErrors('priceUnit');
    }
    public function test_non_owner_cannot_read_drafts_update_or_delete(): void {
        $owner=$this->provider();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $record=app(Marketplace::class)->save($owner,$service,$this->payload($service,'draft'));
            $url='/api/v1/offers/'.$service.'/'.$record->id;
            $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
            $this->putJson($url,$this->payload($service))->assertForbidden();
            $this->deleteJson($url)->assertForbidden();
            $this->getJson('/api/v1/offers?service='.$service)->assertJsonPath('meta.total',0);
        }
    }
    public function test_unapproved_users_cannot_manage_listings_or_self_approve(): void {
        $user=User::factory()->create();
        $this->actingAs($user)->postJson('/api/v1/offers/spaces',$this->payload('spaces','draft'))->assertForbidden();
        $this->postJson('/api/v1/offers/spaces',$this->payload('spaces'))->assertForbidden();
        $this->withoutVite()->get('/my-listings')->assertOk();
        $this->get('/my-listings/spaces/new')->assertRedirect('/provider-applications/spaces');
        $this->postJson('/api/me/landlord-application/approve')->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/approvals')->assertForbidden();
    }
    public function test_admin_can_approve_and_publishing_then_succeeds(): void {
        Storage::fake('local');
        $owner=User::factory()->create();
        $this->actingAs($owner)->post('/provider-applications/spaces', [
            'displayName'=>'Local property host','phone'=>'09171234567','area'=>'Catbalogan',
            'description'=>'I manage a property for long-term rental.',
            'details'=>['applicantType'=>'individual'],
            'documents'=>[UploadedFile::fake()->image('id.jpg'),UploadedFile::fake()->image('authority.jpg')],
            'documentMeta'=>[['type'=>'identity'],['type'=>'property_authority']], 'confirmed'=>true,
        ])->assertRedirect('/provider-applications/spaces');
        $admin=User::factory()->create();$admin->forceFill(['is_admin'=>true])->save();
        $this->actingAs($admin)->post('/admin/approvals/'.$owner->id.'/spaces',['status'=>'approved','version'=>\App\Models\ProviderApplication::firstOrFail()->revision()])->assertRedirect();
        $this->actingAs($owner->fresh())->postJson('/api/v1/offers/spaces',$this->payload('spaces'))->assertCreated();
    }
    public function test_invalid_coordinates_types_and_price_are_rejected(): void {
        $this->actingAs($this->provider())->postJson('/api/v1/offers/spaces',[...$this->payload('spaces'),'type'=>'truck','price'=>-1,'location'=>['lat'=>95,'lng'=>181]])->assertUnprocessable()->assertJsonValidationErrors(['type','price','location.lat','location.lng']);
        $this->getJson('/api/v1/offers?service=unknown')->assertUnprocessable();
    }
    public function test_nearby_search_filters_distance_and_zero_price(): void {
        $owner=$this->provider();
        $service=app(Marketplace::class);
        $near=$service->save($owner,'spaces',[...$this->payload('spaces'),'price'=>0]);
        $service->save($owner,'spaces',[...$this->payload('spaces'),'location'=>['lat'=>14.6,'lng'=>120.98,'address'=>'Manila']]);
        $this->getJson('/api/v1/offers?service=spaces&lat=11.7753&lng=124.8861&radiusKm=5&maxPrice=0')->assertOk()->assertJsonPath('meta.total',1)->assertJsonPath('data.0.id',(string)$near->id);
    }
    public function test_busy_and_rented_statuses_survive_edits(): void {
        $owner=$this->provider();
        foreach (['spaces'=>'rented','haul'=>'rented','raketeer'=>'reserved'] as $service=>$status) {
            $response=$this->actingAs($owner)->postJson('/api/v1/offers/'.$service,$this->payload($service,$status))->assertCreated();
            $this->putJson('/api/v1/offers/'.$service.'/'.$response->json('data.id'),[...$this->payload($service,$status),'title'=>'Edited'])->assertOk()->assertJsonPath('data.status',$status);
            $this->getJson('/api/v1/offers?service='.$service)->assertJsonPath('meta.total',0);
        }
    }
    public function test_image_upload_is_authenticated_and_validated(): void {
        Storage::fake('public');
        $this->actingAs($this->provider())->post('/listing-photos',['photo'=>UploadedFile::fake()->image('room.jpg')],['Accept'=>'application/json'])->assertCreated()->assertJsonStructure(['url']);
        $this->post('/listing-photos',['photo'=>UploadedFile::fake()->create('script.php')],['Accept'=>'application/json'])->assertUnprocessable();
    }
}
