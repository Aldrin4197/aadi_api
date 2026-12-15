<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ListingEngagementTest extends TestCase {
    use RefreshDatabase;
    public function test_search_ratings_reflect_actual_reviews_for_each_service(): void {
        $this->withoutVite();
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
        $reviewers = User::factory()->count(2)->create();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $record = app(Marketplace::class)->save($owner, $service, [
                'title'=>'Rated listing', 'description'=>'Test description', 'type'=>Marketplace::TYPES[$service][0],
                'price'=>1000, 'status'=>'active', 'photos'=>[],
                'location'=>['lat'=>11.77,'lng'=>124.88,'city'=>'Catbalogan','address'=>'Test address'],
                'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024],
            ]);
            $url = '/api/v1/offers?service='.$service;
            $this->getJson($url)->assertOk()->assertJsonPath('data.0.ratingAverage', null)->assertJsonPath('data.0.ratingCount', 0);
            foreach ([4, 5] as $index => $rating) {
                $this->actingAs($reviewers[$index], 'sanctum')->putJson("/api/v1/offers/$service/{$record->id}/review", [
                    'rating'=>$rating, 'body'=>'A useful experience to share.',
                ])->assertNoContent();
            }
            $this->getJson($url)->assertJsonPath('data.0.ratingAverage', 4.5)->assertJsonPath('data.0.ratingCount', 2);
            $this->deleteJson("/api/v1/offers/$service/{$record->id}/review")->assertNoContent();
            $this->getJson($url)->assertJsonPath('data.0.ratingAverage', 4)->assertJsonPath('data.0.ratingCount', 1);
        }
    }
    public function test_provider_metrics_count_views_and_current_saves_for_all_categories(): void {
        $this->withoutVite();
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved', 'aadi_plus_until'=>now()->addYear()]);
        $viewer = User::factory()->create();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $record = app(Marketplace::class)->save($owner, $service, [
                'title'=>'Test listing', 'description'=>'Test description', 'type'=>Marketplace::TYPES[$service][0],
                'price'=>1000, 'status'=>'active', 'photos'=>[],
                'location'=>['lat'=>11.77,'lng'=>124.88,'city'=>'Catbalogan','address'=>'Test address'],
                'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024],
            ]);
            $this->actingAs($viewer)->get("/offers/$service/{$record->id}")->assertOk();
            $this->get("/offers/$service/{$record->id}")->assertOk();
            $this->put("/offers/$service/{$record->id}/save")->assertRedirect();
            $this->actingAs($owner)->get("/offers/$service/{$record->id}")->assertOk();
            $this->get('/my-listings')->assertInertia(fn ($page) => $page->where('listings', fn ($listings) =>
                collect($listings)->contains(fn ($item) => $item['id'] === $record->id &&
                    $item['analytics']['views7Days'] === 1 && $item['analytics']['currentSaves'] === 1)));
            $this->travel(8)->days();
            $this->get('/my-listings')->assertInertia(fn ($page) => $page->where('listings', fn ($listings) =>
                collect($listings)->contains(fn ($item) => $item['id'] === $record->id &&
                    $item['analytics']['views7Days'] === 0 && $item['analytics']['currentSaves'] === 1)));
            $this->travelBack();
        }
    }
    public function test_saves_and_reviews_work_for_every_category_without_allowing_owner_reviews(): void {
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
        $viewer = User::factory()->create();
        foreach (['spaces','haul','raketeer'] as $service) {
            $record = app(Marketplace::class)->save($owner, $service, [
                'title'=>'Test listing', 'description'=>'Test description', 'type'=>Marketplace::TYPES[$service][0],
                'price'=>1000, 'status'=>'active', 'photos'=>[],
                'location'=>['lat'=>11.77,'lng'=>124.88,'city'=>'Catbalogan','address'=>'Test address'],
                'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024],
            ]);
            $url = '/api/v1/offers/'.$service.'/'.$record->id;
            $this->actingAs($viewer, 'sanctum')->putJson($url.'/save')->assertNoContent();
            $this->putJson($url.'/save')->assertNoContent();
            $this->getJson($url.'/engagement')->assertOk()->assertJsonPath('saved',true)->assertJsonPath('count',0);
            $this->putJson($url.'/review', ['rating'=>6,'body'=>'Useful experience here'])->assertUnprocessable();
            $this->putJson($url.'/review', ['rating'=>4,'body'=>'Useful experience here'])->assertNoContent();
            $this->putJson($url.'/review', ['rating'=>5,'body'=>'Updated experience here'])->assertNoContent();
            $this->getJson($url.'/engagement')->assertJsonPath('count',1)->assertJsonPath('myReview.rating',5);
            $this->actingAs($owner, 'sanctum')->putJson($url.'/review',['rating'=>5,'body'=>'Review my own listing'])->assertForbidden();
            $this->deleteJson($url.'/review')->assertNoContent();
            $this->getJson($url.'/engagement')->assertJsonPath('count',1)->assertJsonPath('saved',false);
            $this->actingAs($viewer, 'sanctum')->deleteJson($url.'/review')->assertNoContent();
            $this->deleteJson($url.'/save')->assertNoContent();
            $this->getJson($url.'/engagement')->assertJsonPath('count',0)->assertJsonPath('saved',false);
            $record->delete();
            $this->putJson($url.'/save')->assertNotFound();
        }
    }
    public function test_guests_cannot_save_or_review(): void {
        $this->putJson('/api/v1/offers/spaces/missing/save')->assertUnauthorized();
        $this->putJson('/api/v1/offers/spaces/missing/review')->assertUnauthorized();
        $this->getJson('/api/v1/saved-listings')->assertUnauthorized();
    }
    public function test_owners_cannot_save_their_own_listings_but_can_remove_old_self_saves(): void {
        $owner = User::factory()->create(['landlord_status'=>'approved','vehicle_owner_status'=>'approved','service_provider_status'=>'approved']);
        $viewer = User::factory()->create();
        foreach (array_keys(Marketplace::TYPES) as $service) {
            $record = app(Marketplace::class)->save($owner, $service, [
                'title'=>'Test listing', 'description'=>'Test description', 'type'=>Marketplace::TYPES[$service][0],
                'price'=>1000, 'status'=>'active', 'photos'=>[],
                'location'=>['lat'=>11.77,'lng'=>124.88,'city'=>'Catbalogan','address'=>'Test address'],
                'details'=>['brand'=>'Toyota','model'=>'Hiace','year'=>2024],
            ]);
            $web = "/offers/$service/{$record->id}/save";
            $api = "/api/v1/offers/$service/{$record->id}/save";
            $table = $service === 'spaces' ? 'favorites' : 'marketplace_saves';
            $key = ['user_id' => $owner->id, 'listing_id' => $record->id];
            if ($service !== 'spaces') $key['service'] = $service;
            $this->actingAs($owner)->put($web)->assertForbidden();
            $this->actingAs($owner, 'sanctum')->putJson($api)->assertForbidden();
            $this->assertDatabaseMissing($table, $key);
            \Illuminate\Support\Facades\DB::table($table)->insert([...$key, 'created_at'=>now(), 'updated_at'=>now()]);
            $this->deleteJson($api)->assertNoContent();
            $this->assertDatabaseMissing($table, $key);
            $this->actingAs($viewer, 'sanctum')->putJson($api)->assertNoContent();
        }
    }
}
