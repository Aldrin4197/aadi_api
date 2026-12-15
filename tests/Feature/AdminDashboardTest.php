<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ListingView;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_dashboard_requires_an_admin(): void
    {
        $this->withoutVite();
        $this->get('/admin/dashboard')->assertRedirect();
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();
    }

    public function test_empty_marketplace_flags_supply_gaps_and_no_signups_trend(): void
    {
        $this->withoutVite();
        $this->actingAs($this->admin())->get('/admin/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('overview.range.days', 30)
            ->has('overview.kpis', 8)
            ->has('overview.trend.dates', 30)
            ->has('overview.supply', 3)
            ->where('overview.insights', fn ($insights) => collect($insights)->contains(fn ($i) => str_contains($i['title'], 'No live Spaces'))));
    }

    public function test_overview_counts_live_listings_pending_roles_and_supports_ranges(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create(['landlord_status' => 'approved', 'vehicle_owner_status' => 'approved', 'service_provider_status' => 'approved']);
        User::factory()->create(['service_provider_status' => 'pending']);
        foreach (['spaces', 'haul', 'raketeer'] as $service) {
            app(Marketplace::class)->save($owner, $service, [
                'title' => 'Live '.$service, 'description' => 'Overview fixture.', 'type' => Marketplace::TYPES[$service][0],
                'price' => 500, 'status' => 'active', 'photos' => [],
                'location' => ['lat' => 11.77, 'lng' => 124.88, 'address' => 'Catbalogan', 'city' => 'Catbalogan'],
                'details' => ['brand' => 'Toyota', 'model' => 'Hiace', 'year' => 2024],
            ]);
        }

        $this->actingAs($this->admin())->get('/admin/dashboard?range=7')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('overview.range.days', 7)
            ->has('overview.trend.dates', 7)
            ->where('overview.kpis.1.value', 3)
            ->where('overview.kpis.4.value', 1)
            ->where('overview.supply.0.live', 1)
            ->where('overview.pipeline.2.pending', 1)
            ->where('overview.pipeline.2.approved', 1)
            ->where('overview.insights.0.title', fn ($title) => str_contains($title, 'provider application')));

        $this->actingAs($this->admin())->get('/admin/dashboard?range=999')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('overview.range.days', 30));
    }

    public function test_dashboard_ranges_include_today_compare_previous_period_and_exclude_future_activity(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->startOfDay()->addHours(12));
        $admin = $this->admin();
        $owner = User::factory()->create(['landlord_status' => 'approved']);
        $listing = app(Marketplace::class)->save($owner, 'spaces', [
            'title' => 'Range fixture', 'description' => 'Range fixture.', 'type' => Marketplace::TYPES['spaces'][0],
            'price' => 500, 'status' => 'active', 'photos' => [],
            'location' => ['lat' => 11.77, 'lng' => 124.88, 'address' => 'Catbalogan', 'city' => 'Catbalogan'],
        ]);
        foreach ([0, 1, 6, 29, 364, 365, -1] as $i) {
            ListingView::create(['listing_id' => $listing->id, 'ip_address' => '10.0.0.'.($i + 2), 'viewed_at' => today()->subDays($i)]);
        }

        foreach ([1 => [1, 1], 7 => [3, 0], 30 => [4, 0], 365 => [5, 1]] as $days => [$current, $previous]) {
            $this->actingAs($admin)->get('/admin/dashboard?range='.$days)->assertOk()->assertInertia(fn (Assert $page) => $page
                ->where('overview.range.days', $days)
                ->has('overview.trend.dates', $days)
                ->where('overview.kpis.2.value', $current)
                ->where('overview.kpis.2.previousInRange', $previous)
                ->where('overview.trend.series.views', fn ($series) => array_sum($series->all()) === $current)
                ->where('overview.kpis.1.value', 1));
        }
    }
}
