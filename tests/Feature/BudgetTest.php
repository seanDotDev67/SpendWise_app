<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_budget_page_shows_the_users_categories_limits_and_monthly_expense_totals(): void
    {
        $this->travelTo(Carbon::parse('2026-10-28 12:00:00'));
        $user = User::factory()->create();
        $category = $user->categories()->create([
            'name' => 'Groceries',
            'type' => 'expense',
            'color' => '#123abc',
            'icon' => 'basket',
        ]);
        Budget::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 2500,
        ]);
        $user->transactions()->create([
            'category_id' => $category->id,
            'amount' => 875.50,
            'type' => 'expense',
            'date' => '2026-10-12',
        ]);

        $response = $this->actingAs($user)->get(route('budgets.index'));

        $response->assertOk()
            ->assertSee('Groceries')
            ->assertSee('"color":"#123abc"', false)
            ->assertSee('"limit":2500', false)
            ->assertSee('"2026-10":875.5', false);
    }

    public function test_budget_create_update_and_delete_persist_for_the_signed_in_user(): void
    {
        $user = User::factory()->create();
        $category = $user->categories()->create(['name' => 'Food', 'type' => 'expense']);

        $this->actingAs($user)
            ->post(route('budgets.store'), ['category_id' => $category->id, 'amount' => 1200])
            ->assertRedirect(route('budgets.index'));

        $this->assertDatabaseHas('budgets', [
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 1200,
        ]);

        $this->put(route('budgets.update', $category), ['amount' => 1500])
            ->assertRedirect(route('budgets.index'));
        $this->assertDatabaseHas('budgets', ['category_id' => $category->id, 'amount' => 1500]);

        $this->delete(route('budgets.destroy', $category))
            ->assertRedirect(route('budgets.index'));
        $this->assertDatabaseMissing('budgets', ['category_id' => $category->id]);
    }

    public function test_budget_and_goal_routes_require_authentication(): void
    {
        $this->get(route('budgets.index'))->assertRedirect(route('login'));
        $this->post(route('budgets.store'))->assertRedirect(route('login'));
        $this->post(route('goals.store'))->assertRedirect(route('login'));
    }

    public function test_budget_routes_reject_categories_owned_by_another_user(): void
    {
        $category = User::factory()->create()
            ->categories()->create(['name' => 'Private', 'type' => 'expense']);

        $this->actingAs(User::factory()->create())
            ->post(route('budgets.store'), ['category_id' => $category->id, 'amount' => 1000])
            ->assertNotFound();

        $this->assertDatabaseMissing('budgets', ['category_id' => $category->id]);
    }

    public function test_goal_contributions_reduce_balance_and_cashout_returns_funds_to_balance(): void
    {
        $user = User::factory()->create();
        $incomeCategory = $user->categories()->create(['name' => 'Salary', 'type' => 'income']);
        $user->transactions()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 1000,
            'type' => 'income',
            'date' => now()->toDateString(),
        ]);
        $goal = Goal::create([
            'user_id' => $user->id,
            'name' => 'Emergency fund',
            'target' => 2000,
            'saved' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('goals.fund', $goal), ['amount' => 250.50])
            ->assertRedirect(route('budgets.index'));

        $this->assertSame(250.5, (float) $goal->fresh()->saved);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'amount' => '250.50',
            'type' => 'expense',
            'description' => 'Contribution to Emergency fund',
        ]);
        $this->assertSame(749.5, (float) $user->transactions()
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as balance")
            ->value('balance'));

        $this->post(route('goals.cashout', $goal))
            ->assertRedirect(route('budgets.index'));

        $this->assertSame(0.0, (float) $goal->fresh()->saved);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'amount' => '250.50',
            'type' => 'income',
            'description' => 'Cash out from Emergency fund',
        ]);
        $this->assertSame(1000.0, (float) $user->transactions()
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as balance")
            ->value('balance'));

        $this->post(route('goals.cashout', $goal))
            ->assertRedirect(route('budgets.index'));
        $this->assertDatabaseCount('transactions', 3);
    }

    public function test_goal_cashout_cannot_access_another_users_goal(): void
    {
        $goal = Goal::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Private goal',
            'target' => 1000,
            'saved' => 100,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('goals.cashout', $goal))
            ->assertForbidden();

        $this->assertSame(100.0, (float) $goal->fresh()->saved);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_optional_initial_goal_funds_are_deducted_from_balance(): void
    {
        $user = User::factory()->create();
        $incomeCategory = $user->categories()->create(['name' => 'Salary', 'type' => 'income']);
        $user->transactions()->create([
            'category_id' => $incomeCategory->id,
            'amount' => 1000,
            'type' => 'income',
            'date' => now()->toDateString(),
        ]);

        $this->actingAs($user)
            ->post(route('goals.store'), [
                'name' => 'Emergency fund',
                'target' => 2000,
                'saved' => 300,
                'icon' => 'target',
            ])
            ->assertRedirect(route('budgets.index'));

        $this->assertDatabaseHas('goals', [
            'user_id' => $user->id,
            'name' => 'Emergency fund',
            'saved' => '300.00',
        ]);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'amount' => '300.00',
            'type' => 'expense',
            'description' => 'Contribution to Emergency fund',
        ]);
        $this->assertSame(700.0, (float) $user->transactions()
            ->selectRaw("SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END) as balance")
            ->value('balance'));

        $this->get(route('budgets.index'))
            ->assertOk()
            ->assertSee('Add funds to goal (₱, optional)');
    }
}
