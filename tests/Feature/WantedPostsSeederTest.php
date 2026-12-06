<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WantedPost;
use Database\Seeders\MarketplaceUsersSeeder;
use Database\Seeders\WantedPostsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WantedPostsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_samples_use_verified_demo_accounts_and_preserve_existing_posts_on_rerun(): void
    {
        $this->seed(MarketplaceUsersSeeder::class);
        $this->seed(WantedPostsSeeder::class);

        $this->assertSame(9, WantedPost::count());
        $this->assertSame(0, WantedPost::whereHas('user', fn ($query) => $query->whereNull('email_verified_at'))->count());
        $this->assertSame(['haul', 'raketeer', 'spaces'], WantedPost::query()->distinct()->orderBy('service')->pluck('service')->all());

        $post = WantedPost::firstOrFail();
        $post->update(['status' => 'closed', 'title' => 'Edited sample']);
        $this->seed(WantedPostsSeeder::class);
        $this->assertSame(9, WantedPost::count());
        $this->assertSame('closed', $post->fresh()->status);
        $this->assertSame('Edited sample', $post->fresh()->title);
    }

    public function test_unverified_demo_account_rolls_back_all_sample_posts(): void
    {
        $this->seed(MarketplaceUsersSeeder::class);
        User::where('email', 'pedro@users.aadi.example')->update(['email_verified_at' => null]);

        try {
            $this->seed(WantedPostsSeeder::class);
            $this->fail('Seeding should reject an unverified account.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('unverified', $exception->getMessage());
        }

        $this->assertDatabaseCount('wanted_posts', 0);
    }
}
