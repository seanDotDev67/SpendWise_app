<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Goal;
use App\Models\User;
use App\Services\NotificationCenter;
use App\Services\UpcomingGoalDeadlineNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_events_create_notifications_and_the_center_shows_unread_count(): void
    {
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food', 'type' => 'expense']);

        $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 42,
            'type' => 'expense',
            'date' => now()->toDateString(),
        ]);

        $this->assertSame(1, $user->unreadNotifications()->count());
        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Notifications')
            ->assertSee('Transaction added')
            ->assertSee('Transaction')
            ->assertSee('1 unread notification');
    }

    public function test_transaction_updates_and_deletions_create_their_own_notifications(): void
    {
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food', 'type' => 'expense']);
        $transaction = $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 42,
            'type' => 'expense',
            'date' => now()->toDateString(),
        ]);
        $transaction->update(['amount' => 45]);
        $transaction->delete();

        $this->assertSame(1, $user->notifications()->where('data->title', 'Transaction added')->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Transaction updated')->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Transaction deleted')->count());
    }

    public function test_notifications_can_be_marked_read_marked_all_read_and_deleted(): void
    {
        $user = User::factory()->create();
        $center = app(NotificationCenter::class);
        $center->send($user, 'goal', 'Milestone', 'A goal milestone was reached.', 'goal:one');
        $center->send($user, 'account', 'Profile updated', 'Your profile changed.', 'profile:one');
        $first = $user->notifications()->oldest()->firstOrFail();

        $this->actingAs($user)
            ->patch(route('notifications.read', $first->id))
            ->assertRedirect();
        $this->assertNotNull($first->fresh()->read_at);

        $this->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $user->unreadNotifications()->count());

        $this->delete(route('notifications.destroy', $first->id))->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $first->id]);
    }

    public function test_retried_notification_delivery_uses_the_unique_dedupe_key(): void
    {
        $user = User::factory()->create();
        $center = app(NotificationCenter::class);

        $this->assertTrue($center->send($user, 'goal', 'Milestone', 'Milestone reached.', 'goal:retry'));
        $this->assertFalse($center->send($user, 'goal', 'Milestone', 'Milestone reached.', 'goal:retry'));
        $this->assertSame(1, $user->notifications()->count());
    }

    public function test_users_cannot_read_or_delete_another_users_notifications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        app(NotificationCenter::class)->send($owner, 'account', 'Private', 'Private message.', 'private:one');
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($other)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();
        $this->delete(route('notifications.destroy', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
        $this->assertDatabaseHas('notifications', ['id' => $notification->id]);
    }

    public function test_budget_threshold_notifications_are_deduplicated_per_budget_month_and_threshold(): void
    {
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Groceries', 'type' => 'expense']);
        Budget::create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 100]);

        $transaction = $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 80,
            'type' => 'expense',
            'date' => now()->toDateString(),
        ]);
        $transaction->update(['amount' => 90]);

        $this->assertSame(
            1,
            $user->notifications()
                ->where('data->title', 'Budget at 80%')
                ->count(),
        );

        $transaction->update(['amount' => 110]);

        $this->assertSame(1, $user->notifications()->where('data->title', 'Budget limit reached')->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Budget exceeded')->count());
    }

    public function test_profile_and_password_changes_create_account_notifications(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'Updated Name', 'email' => $user->email])
            ->assertRedirect(route('profile.edit'));

        $this->put(route('password.update'), [
            'current_password' => 'password',
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertRedirect();

        $this->assertSame(1, $user->notifications()->where('data->title', 'Profile updated')->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Password changed')->count());
    }

    public function test_goal_progress_and_deadline_events_are_notified_once(): void
    {
        $user = User::factory()->create();
        $goal = Goal::create([
            'user_id' => $user->id,
            'name' => 'Emergency fund',
            'target' => 1000,
            'saved' => 0,
            'deadline' => now()->addDays(3)->toDateString(),
        ]);

        $goal->update(['saved' => 250]);
        $goal->update(['saved' => 600]);
        $goal->update(['saved' => 1000]);

        $notifier = app(UpcomingGoalDeadlineNotifier::class);
        $notifier->notifyUpcoming();
        $notifier->notifyUpcoming();

        $this->assertSame(1, $user->notifications()->where('data->title', 'Savings goal milestone')->where('data->context->milestone', 25)->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Savings goal milestone')->where('data->context->milestone', 50)->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Savings goal milestone')->where('data->context->milestone', 75)->count());
        $this->assertSame(1, $user->notifications()->where('data->title', 'Savings goal completed')->count());
        $this->assertSame(0, $user->notifications()->where('data->title', 'Goal deadline approaching')->count());

        $goal->update(['saved' => 0]);
        $notifier->notifyUpcoming();
        $notifier->notifyUpcoming();
        $this->assertSame(1, $user->notifications()->where('data->title', 'Goal deadline approaching')->count());
    }
}
