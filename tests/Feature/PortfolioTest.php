<?php

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\User;
use App\Services\AccountDeletionService;
use App\Services\Marketplace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private function legacyItem(User $owner): PortfolioItem
    {
        $item = PortfolioItem::create([
            'user_id' => $owner->id, 'service' => 'spaces', 'title' => 'Old garden apartment',
            'description' => 'Previous portfolio item', 'availability' => 'available',
        ]);
        $path = UploadedFile::fake()->image('room.jpg')->store('portfolio/'.$owner->id, 'local');
        $item->photos()->create(['path' => $path]);

        return $item;
    }

    public function test_published_listings_form_the_provider_portfolio(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $provider = User::factory()->create(['landlord_status' => 'approved']);
        $this->legacyItem($provider);
        $listing = ['title' => 'Published apartment', 'description' => 'A home', 'type' => 'apartment', 'price' => 1000,
            'status' => 'active', 'photos' => [], 'location' => ['lat' => 11.77, 'lng' => 124.88, 'city' => 'Catbalogan', 'address' => 'Address']];
        app(Marketplace::class)->save($provider, 'spaces', $listing);
        app(Marketplace::class)->save($provider, 'spaces', [...$listing, 'title' => 'Private draft', 'status' => 'draft']);

        $this->get('/providers/'.$provider->id)->assertInertia(fn (Assert $page) => $page
            ->where('provider.approvedRoles', ['spaces'])->has('results.data', 1)->where('results.data.0.title', 'Published apartment'));
        $this->getJson('/api/v1/providers/'.$provider->id)->assertOk()
            ->assertJsonCount(1, 'portfolio.data')->assertJsonPath('portfolio.data.0.title', 'Published apartment')
            ->assertJsonMissingPath('portfolio.data.0.description')->assertJsonMissing(['title' => 'Old garden apartment']);
        $nonProvider = User::factory()->create();
        $this->get('/providers/'.$nonProvider->id)->assertInertia(fn (Assert $page) => $page
            ->where('provider.approvedRoles', [])->where('portfolio', null));
        $this->getJson('/api/v1/providers/'.$nonProvider->id)->assertJsonPath('portfolio', null);
    }

    public function test_legacy_items_and_photos_are_private_to_the_owner_and_read_only(): void
    {
        $this->withoutVite();
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $item = $this->legacyItem($owner);
        $otherItem = $this->legacyItem($other);
        $photo = $item->photos->first();

        $this->get('/portfolio/archive')->assertRedirect('/login');
        $this->get(route('portfolio-photos.show', $photo))->assertRedirect('/login');
        $this->get('/providers/'.$owner->id)->assertInertia(fn (Assert $page) => $page
            ->where('portfolio', null)->missing('legacyPortfolioCount'));
        $this->actingAs($other)->get(route('portfolio-photos.show', $photo))->assertNotFound();
        $this->get('/portfolio/archive')->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)->where('items.data.0.id', $otherItem->id));
        $this->actingAs($owner)->get('/profile')->assertInertia(fn (Assert $page) => $page
            ->where('legacyPortfolioCount', 1));
        $this->get('/portfolio/archive')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertInertia(fn (Assert $page) => $page
            ->has('items.data', 1)->where('items.data.0.title', 'Old garden apartment')
            ->where('items.data.0.photos.0', route('portfolio-photos.show', $photo)));
        $this->get(route('portfolio-photos.show', $photo))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/portfolio', [])->assertStatus(410);
        $this->put('/portfolio/'.$item->id, [])->assertStatus(410);
        $this->delete('/portfolio/'.$item->id)->assertStatus(410);
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id]);
        Storage::disk('local')->assertExists($photo->path);
    }

    public function test_account_purge_removes_archived_portfolio_photos(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = User::factory()->create();
        $item = $this->legacyItem($owner);
        $photo = $item->photos->first();
        app(AccountDeletionService::class)->purge($owner);

        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
        Storage::disk('local')->assertMissing($photo->path);
    }
}
