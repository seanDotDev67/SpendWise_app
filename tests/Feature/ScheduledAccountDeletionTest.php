<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Goal;
use App\Models\ProfilePhoto;
use App\Models\User;
use App\Services\NotificationCenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ScheduledAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletion_request_requires_password_and_schedules_the_account_for_thirty_days(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 10:00:00'));
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food', 'type' => 'expense']);
        $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 25,
            'type' => 'expense',
            'date' => now()->toDateString(),
        ]);
        Budget::create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 100]);
        Goal::create(['user_id' => $user->id, 'name' => 'Emergency fund', 'target' => 500]);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->delete(route('profile.destroy'), [
                'password' => 'wrong-password',
                'confirmation' => '1',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertNull($user->fresh()->deletion_scheduled_at);

        $this->delete(route('profile.destroy'), [
            'password' => 'password',
            'confirmation' => '1',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertNotNull($user->deletion_requested_at);
        $this->assertEquals(now()->addDays(30)->timestamp, $user->deletion_scheduled_at->timestamp);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('transactions', ['user_id' => $user->id]);
        $this->assertDatabaseHas('budgets', ['user_id' => $user->id]);
        $this->assertDatabaseHas('goals', ['user_id' => $user->id]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'dedupe_key' => 'account.deletion.requested:'.$user->deletion_requested_at->toISOString(),
        ]);
        $this->assertGuest();
    }

    public function test_pending_accounts_are_gated_and_can_cancel_after_signing_in_again(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->delete(route('profile.destroy'), [
            'password' => 'password',
            'confirmation' => '1',
        ])->assertRedirect(route('login'));
        $requestedAt = $user->refresh()->deletion_requested_at->toISOString();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->get(route('dashboard'))->assertRedirect(route('account.deletion.pending'));
        $this->get(route('account.deletion.pending'))
            ->assertOk()
            ->assertSee('pending deletion')
            ->assertSee('Cancel Account Deletion');

        $this->post(route('account.deletion.cancel'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Account deletion cancelled. Your account is active again.');

        $user->refresh();
        $this->assertNull($user->deletion_requested_at);
        $this->assertNull($user->deletion_scheduled_at);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'dedupe_key' => 'account.deletion.cancelled:'.$requestedAt,
        ]);
        $this->get(route('profile.edit'))->assertOk();
    }

    public function test_expired_deletion_requests_cannot_be_cancelled(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->delete(route('profile.destroy'), [
            'password' => 'password',
            'confirmation' => '1',
        ]);

        $user->forceFill(['deletion_scheduled_at' => now()->subSecond()])->save();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

        $this->post(route('account.deletion.cancel'))
            ->assertRedirect(route('account.deletion.pending'))
            ->assertSessionHasErrors('deletion');
        $this->assertNotNull($user->refresh()->deletion_scheduled_at);
    }

    public function test_account_purger_removes_owned_data_and_profile_files_but_keeps_other_users(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food', 'type' => 'expense']);
        $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 25,
            'type' => 'expense',
            'date' => now()->toDateString(),
        ]);
        Budget::create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 100]);
        Goal::create(['user_id' => $user->id, 'name' => 'Emergency fund', 'target' => 500]);
        ProfilePhoto::create(['user_id' => $user->id, 'mime' => 'image/png', 'data' => 'encoded']);
        app(NotificationCenter::class)->send($user, 'account', 'Deletion requested', 'Request recorded.', 'delete:request');
        $photoPath = 'profile-photos/'.$user->id.'/portrait.png';
        Storage::disk('public')->put($photoPath, 'image');
        $user->forceFill([
            'profile_photo_path' => $photoPath,
            'deletion_requested_at' => now()->subDays(31),
            'deletion_scheduled_at' => now()->subSecond(),
        ])->save();

        $this->artisan('accounts:purge-scheduled-deletions')->assertSuccessful();
        $this->artisan('accounts:purge-scheduled-deletions')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['id' => $other->id]);
        $this->assertDatabaseMissing('transactions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('budgets', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('goals', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('categories', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('profile_photos', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $user->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_anonymous_users_cannot_request_or_cancel_account_deletion(): void
    {
        $user = User::factory()->create();

        $this->delete(route('profile.destroy'))->assertRedirect(route('login'));
        $this->post(route('account.deletion.cancel'))->assertRedirect(route('login'));

        $this->assertNotNull($user->fresh());
        $this->assertNull($user->fresh()->deletion_scheduled_at);
    }

    public function test_one_user_cannot_cancel_another_users_pending_deletion(): void
    {
        $pendingUser = User::factory()->create();
        $other = User::factory()->create();
        $pendingUser->forceFill([
            'deletion_requested_at' => now(),
            'deletion_scheduled_at' => now()->addDays(30),
        ])->save();

        $this->actingAs($other)
            ->post(route('account.deletion.cancel'))
            ->assertRedirect(route('dashboard'));

        $this->assertNotNull($pendingUser->refresh()->deletion_scheduled_at);
        $this->assertNull($other->refresh()->deletion_scheduled_at);
    }
}
