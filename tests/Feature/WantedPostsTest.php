<?php

namespace Tests\Feature;

use App\Models\ListingConversation;
use App\Models\User;
use App\Models\WantedPost;
use App\Models\WantedPostReport;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WantedPostsTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $over = []): array
    {
        return array_merge(['service' => 'haul', 'title' => 'Need a van on Saturday', 'city' => 'Borongan'], $over);
    }

    public function test_guests_are_sent_to_login_and_members_see_open_posts_only(): void
    {
        $this->withoutVite();
        $poster = User::factory()->create(['avatar_url' => 'https://example.test/avatar.jpg']);
        WantedPost::create(['user_id' => $poster->id, 'service' => 'spaces', 'title' => 'Looking for an apartment', 'city' => 'Calbayog']);
        WantedPost::create(['user_id' => $poster->id, 'service' => 'spaces', 'title' => 'Closed request', 'city' => 'Calbayog', 'status' => 'closed']);

        $this->get('/wanted')->assertRedirect('/login');
        $this->post('/wanted', $this->payload())->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/wanted')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Marketplace/Wanted')->has('posts.data', 1)->where('posts.data.0.title', 'Looking for an apartment')
            ->where('posts.data.0.author.name', $poster->name)->where('posts.data.0.author.avatar_url', 'https://example.test/avatar.jpg'));
        $this->get('/wanted?service=haul')->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));
    }

    public function test_profile_feed_respects_visibility_and_paginates_without_changing_the_public_api(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $other = User::factory()->create();
        $owner->forceFill(['trust_score' => 17])->save();
        for ($i = 1; $i <= 13; $i++) {
            $post = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => "Post $i", 'city' => 'Borongan']);
            $post->forceFill(['created_at' => now()->subMinutes(13 - $i)])->save();
        }
        $post->likes()->attach($viewer);
        $photo = $post->photos()->create(['path' => 'wanted-photos/test.jpg', 'position' => 0]);
        WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Closed post', 'city' => 'Borongan', 'status' => 'closed']);
        WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Removed post', 'city' => 'Borongan', 'status' => 'removed']);
        WantedPost::create(['user_id' => $other->id, 'service' => 'haul', 'title' => 'Other post', 'city' => 'Borongan']);

        $url = '/providers/'.$owner->id;
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('posts', null)->where('trustScore', 17));
        $this->actingAs($viewer)->get($url.'?service=haul')->assertInertia(fn (Assert $page) => $page
            ->where('trustScore', 17)->where('posts.total', 13)->where('posts.per_page', 12)
            ->where('posts.data.0.title', 'Post 13')->where('posts.data.0.mine', false)
            ->where('posts.data.0.liked', true)->where('posts.data.0.likesCount', 1)
            ->where('posts.data.0.photos.0', route('wanted-photos.show', $photo))
            ->where('posts.next_page_url', url($url).'?service=haul&posts_page=2'));
        $this->get($url.'?posts_page=2')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)->where('posts.data.0.title', 'Post 1'));
        $this->actingAs($owner)->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('posts.total', 15)->where('posts.data.0.title', 'Removed post')->where('posts.data.0.mine', true));
        $incomplete = User::factory()->create(['address' => null]);
        $this->actingAs($incomplete)->get($url)->assertInertia(fn (Assert $page) => $page->where('posts', null));
        $this->getJson('/api/v1/providers/'.$owner->id)->assertOk()->assertJsonMissingPath('posts')->assertJsonMissingPath('trustScore');
        $this->getJson('/api/v1/providers/'.$owner->id.'?posts_page=invalid')->assertOk();
        $owner->forceFill(['trust_score' => 0])->save();
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('trustScore', 0));
    }

    public function test_post_links_open_one_post_and_respect_visibility(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $open = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Need a van', 'city' => 'Borongan']);
        $closed = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Closed request', 'city' => 'Borongan', 'status' => 'closed']);
        $removed = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Removed request', 'city' => 'Borongan', 'status' => 'removed']);

        $this->get('/wanted?post='.$open->id)->assertRedirect('/login');
        $this->actingAs($viewer)->get('/wanted?post='.$open->id)->assertInertia(fn (Assert $page) => $page
            ->where('filters.post.id', $open->id)->has('posts.data', 1)->where('posts.data.0.id', $open->id));
        $this->get('/wanted?post='.$closed->id)->assertNotFound();
        $this->get('/wanted?post='.$removed->id)->assertNotFound();
        $this->get('/wanted?similar='.$closed->id)->assertNotFound();
        $this->actingAs($owner)->get('/wanted?post='.$closed->id)->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)->where('posts.data.0.status', 'closed'));
        $this->get('/wanted?post='.$removed->id)->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)->where('posts.data.0.status', 'removed'));
        $this->from('/wanted?post='.$open->id)->delete('/wanted/'.$open->id)->assertRedirect('/wanted');
        $this->get('/wanted?post='.$open->id)->assertNotFound();
    }

    public function test_find_similar_matches_title_keywords_in_the_same_category_only(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $source = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Need a van for housemove', 'city' => 'Borongan']);
        $match = WantedPost::create(['user_id' => $viewer->id, 'service' => 'haul', 'title' => 'Vehicle request', 'details' => 'A VAN for moving', 'city' => 'Calbayog']);
        WantedPost::create(['user_id' => $viewer->id, 'service' => 'spaces', 'title' => 'Van for storage', 'city' => 'Borongan']);
        WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Van closed', 'city' => 'Borongan', 'status' => 'closed']);
        WantedPost::create(['user_id' => $viewer->id, 'service' => 'haul', 'title' => 'Need a truck', 'city' => 'Borongan']);

        $this->actingAs($viewer)->get('/wanted?similar='.$source->id.'&mine=1&q=other&service=spaces')
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.service', 'haul')->where('filters.q', '')->where('filters.mine', false)
                ->where('filters.similar.keywords', ['van', 'housemove'])
                ->has('posts.data', 1)->where('posts.data.0.id', $match->id));
        $generic = WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Need help', 'city' => 'Borongan']);
        $this->get('/wanted?similar='.$generic->id)->assertInertia(fn (Assert $page) => $page
            ->where('filters.similar.keywords', [])->has('posts.data', 0));
    }

    public function test_feed_paginates_filtered_posts_and_preserves_filters_in_page_links(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        for ($i = 1; $i <= 25; $i++) {
            WantedPost::create([
                'user_id' => $i <= 13 ? $owner->id : $other->id,
                'service' => 'haul', 'title' => "Van request $i", 'city' => 'Borongan',
            ])->forceFill(['created_at' => now()->subMinutes(25 - $i)])->save();
        }
        WantedPost::create(['user_id' => $owner->id, 'service' => 'spaces', 'title' => 'Van request excluded', 'city' => 'Borongan']);
        WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Van request closed', 'city' => 'Borongan', 'status' => 'closed']);
        WantedPost::create(['user_id' => $owner->id, 'service' => 'haul', 'title' => 'Different request', 'city' => 'Calbayog']);

        $this->actingAs($owner)->get('/wanted?service=haul&q=Van')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('posts.total', 25)->where('posts.per_page', 12)->where('posts.current_page', 1)
            ->where('posts.last_page', 3)->has('posts.data', 12)
            ->where('posts.data.0.title', 'Van request 25')
            ->where('posts.data.11.title', 'Van request 14')
            ->where('posts.next_page_url', url('/wanted').'?service=haul&q=Van&page=2'));

        $this->get('/wanted?service=haul&q=Van&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('posts.current_page', 2)->has('posts.data', 12)
            ->where('posts.data.0.title', 'Van request 13')
            ->where('posts.data.11.title', 'Van request 2')
            ->where('posts.prev_page_url', url('/wanted').'?service=haul&q=Van&page=1'));

        $this->get('/wanted?service=haul&q=Van&page=3')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)->where('posts.data.0.title', 'Van request 1')
            ->where('posts.next_page_url', null));

        $this->get('/wanted?service=haul&q=Van&mine=1')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('posts.total', 14)->has('posts.data', 12)
            ->where('posts.next_page_url', url('/wanted').'?service=haul&q=Van&mine=1&page=2'));
        $this->get('/wanted?service=haul&q=Van&mine=1&page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('posts.current_page', 2)->has('posts.data', 2));
    }

    public function test_only_the_owner_can_close_or_delete_a_post(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->post('/wanted', $this->payload())->assertRedirect('/wanted?mine=1');
        $post = WantedPost::firstOrFail();

        $this->actingAs($other)->patch("/wanted/{$post->id}", ['status' => 'closed'])->assertForbidden();
        $this->delete("/wanted/{$post->id}")->assertForbidden();
        $this->actingAs($owner)->patch("/wanted/{$post->id}", ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $post->fresh()->status);
        $this->delete("/wanted/{$post->id}")->assertRedirect();
        $this->assertNull($post->fresh());
    }

    public function test_only_verified_users_can_post_but_unverified_users_can_view_the_board(): void
    {
        $this->withoutVite();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/wanted')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.emailVerified', false));
        $this->post('/wanted', $this->payload())->assertSessionHasErrors('verification');
        $this->postJson('/wanted', $this->payload())->assertUnprocessable()->assertJsonValidationErrors('verification');
        $this->assertDatabaseCount('wanted_posts', 0);

        $user->markEmailAsVerified();
        $this->post('/wanted', $this->payload(['city' => '']))->assertSessionHasErrors('city');
        $this->post('/wanted', $this->payload())->assertRedirect('/wanted?mine=1');
        $this->assertDatabaseHas('wanted_posts', ['user_id' => $user->id, 'city' => 'Borongan']);
    }

    public function test_reports_are_reviewed_by_admins_and_removal_hides_the_post(): void
    {
        $this->withoutVite();
        $poster = User::factory()->create();
        $reporter = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $post = WantedPost::create(['user_id' => $poster->id, 'service' => 'spaces', 'title' => 'Suspicious request', 'city' => 'Calbayog']);

        $this->post("/wanted/{$post->id}/reports", ['reason' => 'Looks like spam'])->assertRedirect('/login');
        $this->actingAs($poster)->post("/wanted/{$post->id}/reports", ['reason' => 'Reporting myself'])->assertForbidden();
        $this->actingAs($reporter)->post("/wanted/{$post->id}/reports", ['reason' => 'Looks like spam'])->assertRedirect();
        $this->post("/wanted/{$post->id}/reports", ['reason' => 'Looks like spam again'])->assertRedirect();
        $this->assertSame(1, WantedPostReport::count());

        $this->get('/admin/wanted')->assertForbidden();
        $report = WantedPostReport::firstOrFail();
        $this->actingAs($reporter)->patch("/admin/wanted/{$report->id}", ['action' => 'remove'])->assertForbidden();
        $this->assertSame('open', $post->fresh()->status);

        $this->actingAs($admin)->get('/admin/wanted')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Wanted/Index')->has('reports.data', 1));
        $this->patch("/admin/wanted/{$report->id}", ['action' => 'remove'])->assertRedirect();
        $this->assertSame('removed', $post->fresh()->status);
        $this->assertSame('removed', $report->fresh()->status);

        $this->get('/wanted')->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));
        $this->actingAs($poster)->patch("/wanted/{$post->id}", ['status' => 'open'])->assertForbidden();
        $this->actingAs($reporter)->post("/wanted/{$post->id}/messages", ['body' => 'Hi'])->assertSessionHasErrors('body');
    }

    public function test_replies_start_a_private_thread_and_notify_the_poster(): void
    {
        $this->withoutVite();
        $poster = User::factory()->create();
        $helper = User::factory()->create();
        $post = WantedPost::create(['user_id' => $poster->id, 'service' => 'raketeer', 'title' => 'Anyone can repair my chair', 'city' => 'Catbalogan']);

        $this->post("/wanted/{$post->id}/messages", ['body' => 'Hi'])->assertRedirect('/login');
        $this->actingAs($poster)->post("/wanted/{$post->id}/messages", ['body' => 'Me'])->assertForbidden();
        $this->actingAs($helper)->post("/wanted/{$post->id}/messages", ['body' => 'I can fix it'])->assertRedirect();

        $conversation = ListingConversation::firstOrFail();
        $this->assertSame('wanted', $conversation->source);
        $this->assertSame($poster->id, $conversation->customer_id);
        $this->assertSame($helper->id, $conversation->provider_id);
        $this->assertSame('raketeer', $poster->notifications()->first()->data['service']);
        $this->actingAs($poster)->get("/messages/{$conversation->id}")->assertInertia(fn (Assert $page) => $page
            ->where('conversation.listingUrl', '/wanted?mine=1'));

        $post->update(['status' => 'closed']);
        $this->actingAs($helper)->post("/wanted/{$post->id}/messages", ['body' => 'Still there?'])->assertSessionHasErrors('body');
    }

    public function test_photo_upload_visibility_and_cleanup(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $this->actingAs($owner)->post('/wanted', $this->payload(['photos' => [
            UploadedFile::fake()->image('first.jpg'), UploadedFile::fake()->image('second.png'),
            UploadedFile::fake()->image('third.jpg'), UploadedFile::fake()->image('fourth.png'),
        ]]))->assertRedirect('/wanted?mine=1');
        $post = WantedPost::with('photos')->firstOrFail();
        $this->assertCount(4, $post->photos);
        $photo = $post->photos[0];
        Storage::disk('local')->assertExists($photo->path);
        $url = route('wanted-photos.show', $photo);
        $this->actingAs($viewer)->get('/wanted')->assertInertia(fn (Assert $page) => $page
            ->where('posts.data.0.photos.0', $url)->has('posts.data.0.photos', 4));
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        auth()->logout();
        $this->get($url)->assertRedirect('/login');
        $post->update(['status' => 'removed']);
        $this->actingAs($viewer)->get($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk();
        $this->delete("/wanted/{$post->id}")->assertRedirect();
        $this->get($url)->assertNotFound();
        Storage::disk('local')->assertMissing($photo->path);
    }

    public function test_photo_validation_rejects_invalid_files_and_more_than_four(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create())
            ->post('/wanted', $this->payload(['photos' => [UploadedFile::fake()->create('file.txt', 1, 'text/plain')]]))
            ->assertSessionHasErrors('photos.0');
        $this->post('/wanted', $this->payload(['photos' => array_map(fn ($i) => UploadedFile::fake()->image("$i.jpg"), range(1, 5))]))
            ->assertSessionHasErrors('photos');
        $this->post('/wanted', $this->payload(['photos' => [UploadedFile::fake()->image('large.jpg')->size(5121)]]))
            ->assertSessionHasErrors('photos.0');
        $this->assertDatabaseCount('wanted_posts', 0);
    }

    public function test_account_deletion_removes_wanted_photos_and_likes(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $this->actingAs($owner)->post('/wanted', $this->payload(['photos' => [UploadedFile::fake()->image('first.jpg')]]));
        $post = WantedPost::with('photos')->firstOrFail();
        $path = $post->photos[0]->path;
        $this->actingAs($viewer)->put("/wanted/{$post->id}/like");
        app(AccountDeletionService::class)->purge($owner);
        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('wanted_post_photos', 0);
        $this->assertDatabaseCount('wanted_post_likes', 0);
    }

    public function test_likes_are_idempotent_per_user_and_only_open_posts_accept_likes(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $post = WantedPost::create(['user_id' => $owner->id, 'service' => 'spaces', 'title' => 'Looking for an apartment', 'city' => 'Calbayog']);
        $this->put("/wanted/{$post->id}/like")->assertRedirect('/login');
        $this->actingAs($viewer)->put("/wanted/{$post->id}/like")->assertRedirect();
        $this->put("/wanted/{$post->id}/like")->assertRedirect();
        $this->get('/wanted')->assertInertia(fn (Assert $page) => $page
            ->where('posts.data.0.likesCount', 1)->where('posts.data.0.liked', true));
        $this->actingAs($owner)->get('/wanted')->assertInertia(fn (Assert $page) => $page
            ->where('posts.data.0.likesCount', 1)->where('posts.data.0.liked', false));
        $this->actingAs($viewer)->delete("/wanted/{$post->id}/like")->assertRedirect();
        $this->delete("/wanted/{$post->id}/like")->assertRedirect();
        $this->assertDatabaseCount('wanted_post_likes', 0);
        $post->update(['status' => 'closed']);
        $this->put("/wanted/{$post->id}/like")->assertNotFound();
        $this->delete("/wanted/{$post->id}/like")->assertNotFound();
    }
}
