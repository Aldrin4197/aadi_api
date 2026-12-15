<?php
namespace Tests\Feature;

use App\Models\User;
use App\Models\MarketplaceRequest;
use App\Models\ProviderRecord;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function listing(User $owner, string $service, array $photos = [])
    {
        return app(Marketplace::class)->save($owner, $service, [
            'title'=>'Own listing', 'description'=>'A listing for the dashboard test.',
            'type'=>Marketplace::TYPES[$service][0], 'price'=>1000, 'status'=>'draft',
            'photos'=>$photos, 'location'=>['lat'=>11.77,'lng'=>124.88,'city'=>'Catbalogan','address'=>'Test address'],
            'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024],
        ]);
    }

    public function test_dashboard_is_private_and_counts_only_the_current_users_listings(): void
    {
        $this->withoutVite();
        $this->get('/dashboard')->assertRedirect('/login');
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
        $other = User::factory()->create(['landlord_status'=>'approved']);
        $this->listing($other, 'spaces');
        foreach (['spaces','haul','raketeer'] as $service) $this->listing($owner, $service);
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Account/Dashboard')->has('inventory',3)->has('recentListings',3)
            ->where('inventory.0.total',1)->where('inventory.0.drafts',1)->where('inventory.0.published',0));
        $this->actingAs(User::factory()->create())->get('/my-listings')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Marketplace/Manage')->has('listings',0));
    }

    public function test_gallery_order_and_featured_photo_survive_persistence_for_each_service(): void
    {
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
        $photos = ['https://example.com/featured.jpg','https://example.com/second.jpg'];
        foreach (['spaces','haul','raketeer'] as $service) {
            $record = $this->listing($owner, $service, $photos);
            $this->assertSame($photos, app(Marketplace::class)->dto($record->fresh(),$service)['photos']);
            $data = app(Marketplace::class)->dto($record,$service);
            $data['photos'] = array_reverse($photos);
            $this->actingAs($owner)->put('/my-listings/'.$service.'/'.$record->id, $data)->assertRedirect('/my-listings');
            $this->assertSame(array_reverse($photos), app(Marketplace::class)->dto($record->fresh(),$service)['photos']);
            $record->delete();
        }
    }

    public function test_edit_link_opens_the_authorized_listing_in_the_management_workspace(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create(['landlord_status'=>'approved']);
        $other = User::factory()->create(['landlord_status'=>'approved']);
        $listing = $this->listing($owner, 'spaces');

        $this->actingAs($owner)->get('/my-listings/spaces/'.$listing->id.'/edit')
            ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Marketplace/Manage')
                ->where('initialEdit.listing.id', (string) $listing->id)
                ->where('initialEdit.approved', true)
                ->has('listingTypes.spaces')
                ->has('rentalPeriods'));
        $this->actingAs($other)->get('/my-listings/spaces/'.$listing->id.'/edit')->assertForbidden();
        $admin = User::factory()->create(['is_admin'=>true]);
        $this->actingAs($admin)->get('/my-listings/spaces/'.$listing->id.'/edit')
            ->assertOk()->assertInertia(fn (Assert $page) => $page
                ->component('Marketplace/Manage')->where('initialEdit.listing.id', (string) $listing->id));
        $this->actingAs($owner)->get('/my-listings/spaces/new')->assertInertia(fn (Assert $page) => $page->component('Marketplace/Form'));
    }

    public function test_dashboard_summarizes_private_provider_work_and_filters_records(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->startOfDay()->addHours(12));
        $owner = User::factory()->create(['landlord_status' => 'approved']);
        $other = User::factory()->create(['landlord_status' => 'approved']);
        $customer = User::factory()->create();
        $listing = $this->listing($owner, 'spaces');
        $base = ['provider_id' => $owner->id, 'customer_id' => $customer->id, 'service' => 'spaces',
            'listing_id' => $listing->id, 'listing_title' => 'Own listing'];
        $current = ProviderRecord::create([...$base, 'kind' => 'tenancy', 'status' => 'active', 'starts_on' => today()->subDay()]);
        $viewing = ProviderRecord::create([...$base, 'kind' => 'viewing', 'status' => 'scheduled', 'starts_on' => today()->addDay()]);
        ProviderRecord::create([...$base, 'kind' => 'viewing', 'status' => 'scheduled', 'starts_on' => today()->subDay()]);
        ProviderRecord::create([...$base, 'kind' => 'tenancy', 'status' => 'completed', 'starts_on' => today()->addDay()]);
        $unapproved = ProviderRecord::create([...$base, 'service' => 'haul', 'kind' => 'rental', 'status' => 'scheduled', 'starts_on' => today()->addDay()]);
        ProviderRecord::create([...$base, 'provider_id' => $other->id, 'kind' => 'tenancy', 'status' => 'active', 'starts_on' => today()]);
        $current->payments()->create(['amount_cents' => 12345, 'paid_on' => today()]);
        $voided = $current->payments()->create(['amount_cents' => 99999, 'paid_on' => today()]);
        $voided->forceFill(['voided_at' => now()])->save();
        $unapproved->payments()->create(['amount_cents' => 50000, 'paid_on' => today()]);
        MarketplaceRequest::create([...$base, 'requested_at' => now()->addDay(), 'status' => 'pending']);
        MarketplaceRequest::create([...$base, 'requested_at' => now()->addDay(), 'status' => 'accepted']);
        MarketplaceRequest::create([...$base, 'provider_id' => $other->id, 'requested_at' => now()->addDay(), 'status' => 'pending']);

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertInertia(fn (Assert $page) => $page
                ->where('pendingRequests', 1)->where('recordCounts.current', 1)
                ->where('recordCounts.upcoming', 1)->where('recordCounts.viewings', 2)
                ->where('recordCounts.recordedCents', 12345)->has('upcomingRecords', 1)
                ->where('upcomingRecords.0.id', $viewing->id));
        $this->get('/provider/records?status=upcoming')->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 1)->where('records.data.0.id', $viewing->id));
        $this->get('/provider/records?status=viewings')->assertInertia(fn (Assert $page) => $page
            ->has('records.data', 2));
    }

    public function test_dashboard_listing_analytics_follow_the_existing_perk(): void
    {
        $this->withoutVite();
        config(['aadi_plus.enabled' => true]);
        $owner = User::factory()->create(['landlord_status' => 'approved']);
        $viewer = User::factory()->create();
        $listing = $this->listing($owner, 'spaces');
        \Illuminate\Support\Facades\DB::table('favorites')->insert(['user_id' => $viewer->id, 'listing_id' => $listing->id, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($owner)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('analyticsEnabled', false)->missing('recentListings.0.analytics'));
        $owner->forceFill(['aadi_plus_until' => now()->addMonth()])->save();
        $this->actingAs($owner->fresh())->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('analyticsEnabled', true)->where('recentListings.0.analytics.currentSaves', 1)
            ->where('recentListings.0.analytics.views7Days', 0));
    }
}
