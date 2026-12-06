<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AppFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_or_submit_app_feedback(): void
    {
        $this->get('/app-feedback')->assertRedirect('/login')->assertSessionHas('url.intended', url('/app-feedback'));
        $this->put('/app-feedback', ['rating' => 5])->assertRedirect('/login');
        $this->get('/admin/app-feedback')->assertRedirect();
        $this->assertDatabaseCount('app_feedback', 0);
    }

    public function test_members_can_submit_and_update_their_own_rating(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->put('/app-feedback', ['rating' => 5, 'body' => 'The map is useful.'])
            ->assertRedirect('/app-feedback')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('app_feedback', ['user_id' => $user->id, 'rating' => 5, 'body' => 'The map is useful.']);
        $this->get('/app-feedback')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertInertia(fn (Assert $page) => $page->component('Account/AppFeedback')
                ->where('feedback.rating', 5)->where('feedback.body', 'The map is useful.'));

        $this->put('/app-feedback', ['rating' => 2, 'body' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('app_feedback', 1);
        $this->assertDatabaseHas('app_feedback', ['user_id' => $user->id, 'rating' => 2, 'body' => null]);

        $this->actingAs($other)->get('/app-feedback')->assertOk()->assertInertia(fn (Assert $page) => $page->where('feedback', null));
        $this->put('/app-feedback', ['rating' => 4, 'user_id' => $user->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('app_feedback', ['user_id' => $other->id, 'rating' => 4, 'body' => null]);
        $this->assertDatabaseCount('app_feedback', 2);
    }

    public function test_feedback_validation_requires_a_whole_rating_from_one_to_five(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([null, 0, 6, 2.5, 'invalid'] as $rating) {
            $this->put('/app-feedback', ['rating' => $rating])->assertSessionHasErrors('rating');
        }
        $this->put('/app-feedback', ['rating' => 3, 'body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');
        $this->assertDatabaseCount('app_feedback', 0);
    }

    public function test_only_admins_can_see_all_feedback_and_it_is_paginated(): void
    {
        $this->withoutVite();
        $member = User::factory()->create(['name' => 'Aadi member']);
        $this->actingAs($member)->put('/app-feedback', ['rating' => 3, 'body' => 'Private feedback']);
        $this->get('/admin/app-feedback')->assertForbidden();

        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin)->get('/admin/app-feedback')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/AppFeedback/Index')
                ->where('feedback.total', 1)->where('feedback.data.0.name', 'Aadi member')
                ->where('feedback.data.0.rating', 3)->where('feedback.data.0.body', 'Private feedback'));

        foreach (User::factory()->count(15)->create() as $user) {
            DB::table('app_feedback')->insert([
                'user_id' => $user->id, 'rating' => 4, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->get('/admin/app-feedback')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('feedback.total', 16)->has('feedback.data', 15));
        $this->get('/admin/app-feedback?page=2')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('feedback.total', 16)->has('feedback.data', 1));
    }

    public function test_feedback_is_deleted_with_the_member_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->put('/app-feedback', ['rating' => 5])->assertSessionHasNoErrors();
        $user->delete();

        $this->assertSame(0, DB::table('app_feedback')->count());
    }
}
