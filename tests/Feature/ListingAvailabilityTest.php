<?php

namespace Tests\Feature;

use App\Models\MarketplaceRequest;
use App\Models\User;
use App\Notifications\ListingAvailableEmail;
use App\Services\ListingAvailabilityAlerts;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function listing(User $owner, string $service)
    {
        return app(Marketplace::class)->save($owner, $service, [
            'title' => 'Findable listing', 'description' => 'Listing for availability tests.',
            'type' => Marketplace::TYPES[$service][0], 'price' => 1000, 'status' => 'active',
            'photos' => [], 'location' => ['lat' => 12, 'lng' => 124, 'address' => 'Calbayog'],
            'details' => ['brand' => 'Toyota', 'model' => 'Van', 'year' => 2024],
        ]);
    }

    private function provider(): User
    {
        return User::factory()->create(['landlord_status' => 'approved', 'vehicle_owner_status' => 'approved', 'service_provider_status' => 'approved']);
    }

    public function test_initial_map_hides_unavailable_but_search_exposes_only_published_listings(): void
    {
        $this->withoutVite();
        $owner = $this->provider();
        $customer = User::factory()->create();
        $space = $this->listing($owner, 'spaces');
        $space->forceFill(['availability_paused' => true])->save();
        $private = $this->listing($owner, 'spaces');
        $private->update(['status' => 'rented']);
        $this->get('/explore')->assertInertia(fn (Assert $page) => $page->has('results.data', 0));
        $this->get('/explore?q=Findable')->assertInertia(fn (Assert $page) => $page
            ->has('results.data', 1)->where('results.data.0.id', (string) $space->id)
            ->where('results.data.0.availableNow', false)->where('results.data.0.badges.available-now', false));
        $this->actingAs($customer)->get("/offers/spaces/{$private->id}")->assertForbidden();

        foreach (['haul', 'raketeer'] as $service) {
            $listing = $this->listing($owner, $service);
            $booking = MarketplaceRequest::create([
                'service' => $service, 'listing_id' => $listing->id, 'listing_title' => $listing->title,
                'provider_id' => $owner->id, 'customer_id' => $customer->id, 'status' => 'accepted',
                'requested_at' => today()->subDay(), 'requested_until' => today(),
            ]);
            $item = app(Marketplace::class)->search(['service' => $service])['data']->firstWhere('id', (string) $listing->id);
            $this->assertTrue($item['bookedNow']);
            $this->assertFalse($item['availableNow']);
            $this->assertFalse($item['badges']['available-now']);
            $this->assertCount(0, app(Marketplace::class)->search(['service' => $service, 'availableNowOnly' => true])['data']);
            $booking->update(['status' => 'cancelled']);
            $item = app(Marketplace::class)->search(['service' => $service, 'availableNowOnly' => true])['data']->firstWhere('id', (string) $listing->id);
            $this->assertTrue($item['availableNow']);
        }

    }

    public function test_current_booking_boundaries_match_available_search_for_each_service(): void
    {
        $owner = $this->provider();
        $customer = User::factory()->create();
        $market = app(Marketplace::class);
        $availability = app(\App\Services\ListingAvailability::class);

        foreach (['haul', 'raketeer'] as $service) {
            $listing = $this->listing($owner, $service);
            $booking = MarketplaceRequest::create([
                'service' => $service, 'listing_id' => $listing->id, 'listing_title' => $listing->title,
                'provider_id' => $owner->id, 'customer_id' => $customer->id, 'status' => 'accepted',
                'requested_at' => today(), 'requested_until' => null,
            ]);
            foreach ([
                ['start' => today(), 'end' => null, 'status' => 'accepted', 'booked' => true],
                ['start' => today()->subDay(), 'end' => today(), 'status' => 'accepted', 'booked' => true],
                ['start' => today()->subDay(), 'end' => null, 'status' => 'accepted', 'booked' => false],
                ['start' => today()->addDay(), 'end' => null, 'status' => 'accepted', 'booked' => false],
                ['start' => today(), 'end' => today(), 'status' => 'cancelled', 'booked' => false],
            ] as $case) {
                $booking->update(['requested_at' => $case['start'], 'requested_until' => $case['end'], 'status' => $case['status']]);
                $this->assertSame($case['booked'], $availability->bookedNow($listing, $service));
                $results = $market->search(['service' => $service, 'availableNowOnly' => true])['data'];
                $this->assertSame(!$case['booked'], $results->contains('id', (string) $listing->id));
            }
        }
    }

    public function test_alerts_are_one_time_private_and_wait_for_all_unavailability_to_end(): void
    {
        $this->withoutVite();
        Queue::fake();
        $owner = $this->provider();
        $subscriber = User::factory()->create();
        $other = User::factory()->create();
        $listing = $this->listing($owner, 'haul');
        $listing->forceFill(['availability_paused' => true])->save();
        $booking = MarketplaceRequest::create([
            'service' => 'haul', 'listing_id' => $listing->id, 'listing_title' => $listing->title,
            'provider_id' => $owner->id, 'customer_id' => $other->id, 'status' => 'accepted',
            'requested_at' => today(), 'requested_until' => today(),
        ]);
        $url = "/offers/haul/{$listing->id}/availability-alert";
        $this->put($url)->assertRedirect('/login');
        $this->actingAs($owner)->put($url)->assertForbidden();
        $this->actingAs($subscriber)->put($url)->assertSessionHasNoErrors();
        $this->put($url)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('listing_availability_alerts', 1);
        $this->get("/offers/haul/{$listing->id}")->assertInertia(fn (Assert $page) => $page
            ->where('alertSubscribed', true)->where('listing.bookedNow', true));
        $this->actingAs($other)->get("/offers/haul/{$listing->id}")->assertInertia(fn (Assert $page) => $page->where('alertSubscribed', false));
        $this->delete($url)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('listing_availability_alerts', 1);

        $alerts = app(ListingAvailabilityAlerts::class);
        $this->assertSame(0, $alerts->process());
        $listing->forceFill(['availability_paused' => false])->save();
        $this->assertSame(0, $alerts->process());
        $this->travel(1)->days();
        $this->assertSame(1, $alerts->process());
        $this->assertSame(0, $alerts->process());
        $this->assertDatabaseCount('listing_availability_alerts', 0);
        $this->assertSame(1, $subscriber->notifications()->count());
        $this->assertSame('availability', $subscriber->notifications()->first()->data['kind']);
        $this->assertSame('haul', $subscriber->notifications()->first()->data['service']);
        Queue::assertPushed(SendQueuedNotifications::class, fn ($job) =>
            $job->notification instanceof ListingAvailableEmail && $job->notification->path === "/offers/haul/{$listing->id}");
        $this->actingAs($subscriber)->put($url)->assertSessionHasErrors('availability');
    }

    public function test_alerts_can_be_cancelled_and_deleted_listings_are_cleaned_up(): void
    {
        $owner = $this->provider();
        $user = User::factory()->create();
        $listing = $this->listing($owner, 'spaces');
        $listing->forceFill(['availability_paused' => true])->save();
        $url = "/offers/spaces/{$listing->id}/availability-alert";
        $this->actingAs($user)->put($url)->assertSessionHasNoErrors();
        $this->delete($url)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('listing_availability_alerts', 0);
        $this->put($url)->assertSessionHasNoErrors();
        $listing->delete();
        $this->assertSame(0, app(ListingAvailabilityAlerts::class)->process());
        $this->assertDatabaseCount('listing_availability_alerts', 0);
        $this->assertSame(0, $user->notifications()->count());
    }

    public function test_each_category_queues_one_email_when_it_becomes_available(): void
    {
        config(['queue.default' => 'database', 'mail.activity_notifications' => true]);
        $owner = $this->provider();
        $subscriber = User::factory()->create();
        $alerts = app(ListingAvailabilityAlerts::class);
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $listing = $this->listing($owner, $service);
            $listing->forceFill(['availability_paused' => true])->save();
            $url = "/offers/$service/{$listing->id}/availability-alert";
            $this->actingAs($subscriber)->put($url)->assertSessionHasNoErrors();
            $listing->forceFill(['availability_paused' => false])->save();
            $this->assertSame(1, $alerts->process());
            $this->assertSame(0, $alerts->process());
        }
        $this->assertSame(3, $subscriber->notifications()->count());
        $this->assertSame(3, DB::table('jobs')->count());
    }

    public function test_alert_waits_when_provider_is_restricted_or_listing_is_private(): void
    {
        Queue::fake();
        $owner = $this->provider();
        $subscriber = User::factory()->create();
        $listing = $this->listing($owner, 'spaces');
        $listing->forceFill(['availability_paused' => true])->save();
        $this->actingAs($subscriber)->put("/offers/spaces/{$listing->id}/availability-alert")->assertSessionHasNoErrors();
        $listing->forceFill(['availability_paused' => false, 'status' => 'draft'])->save();
        $this->assertSame(0, app(ListingAvailabilityAlerts::class)->process());
        $listing->forceFill(['status' => 'active'])->save();
        $owner->forceFill(['restriction_type' => 'disabled'])->save();
        $this->assertSame(0, app(ListingAvailabilityAlerts::class)->process());
        $this->get('/explore')->assertInertia(fn (Assert $page) => $page->has('results.data', 0));
        $owner->forceFill(['restriction_type' => null])->save();
        $this->assertSame(1, app(ListingAvailabilityAlerts::class)->process());
    }

    public function test_cancelled_bookings_release_alerts_only_when_no_other_booking_covers_today(): void
    {
        Queue::fake();
        $owner = $this->provider();
        $subscriber = User::factory()->create();
        $customer = User::factory()->create();
        foreach (['haul', 'raketeer'] as $service) {
            $listing = $this->listing($owner, $service);
            $base = ['service' => $service, 'listing_id' => $listing->id, 'listing_title' => $listing->title,
                'provider_id' => $owner->id, 'customer_id' => $customer->id, 'status' => 'accepted',
                'requested_at' => today(), 'requested_until' => today()];
            $first = MarketplaceRequest::create($base);
            $second = MarketplaceRequest::create($base);
            $this->actingAs($subscriber)->put("/offers/$service/{$listing->id}/availability-alert")->assertSessionHasNoErrors();
            $first->update(['status' => 'cancelled']);
            $this->assertSame(0, app(ListingAvailabilityAlerts::class)->process());
            $second->update(['status' => 'cancelled']);
            $this->assertSame(1, app(ListingAvailabilityAlerts::class)->process());
        }
        $this->assertSame(2, $subscriber->notifications()->count());
    }
}
