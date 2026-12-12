<?php

// app/Http/Controllers/GoalController.php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Goal;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoalController extends Controller
{
    private function back(string $msg)
    {
        return redirect()->route('budgets.index')->with('status', $msg)->with('open_goals', true);
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:30',
            'target' => 'required|numeric|min:100',
            'deadline' => 'nullable|date',
            'icon' => 'required|string|max:40',
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'saved' => 'nullable|numeric|min:0|max:9999999999.99',
        ]);

        DB::transaction(function () use ($request, $data) {
            $goal = Goal::create([
                'user_id' => $request->user()->id,
                'name' => $data['name'],
                'icon' => $data['icon'],
                'target' => $data['target'],
                'saved' => $data['saved'] ?? 0,
                'deadline' => $data['deadline'] ?? null,
            ]);

            $amount = (float) ($data['saved'] ?? 0);
            if ($amount > 0) {
                $request->user()->transactions()->create([
                    'category_id' => $this->goalTransactionCategory($request->user(), 'expense')->id,
                    'amount' => number_format($amount, 2, '.', ''),
                    'type' => 'expense',
                    'description' => 'Contribution to '.$goal->name,
                    'date' => now()->toDateString(),
                ]);
            }
        });

        return $this->back('Goal added.');
    }

    public function update(Request $request, Goal $goal)
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $data = $request->validate($this->rules());
        $goal->update($data);

        return $this->back('Goal updated.');
    }

    // add money to a goal
    public function fund(Request $request, Goal $goal)
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'amount' => 'required|numeric|min:1|max:9999999999.99',
        ]);

        DB::transaction(function () use ($request, $goal, $data) {
            $goal = Goal::query()->lockForUpdate()->findOrFail($goal->id);
            $amount = (float) $data['amount'];

            if ((float) $goal->saved + $amount > 9999999999.99) {
                throw ValidationException::withMessages([
                    'amount' => ['The goal savings limit has been reached.'],
                ]);
            }

            $goal->increment('saved', $amount);

            $request->user()->transactions()->create([
                'category_id' => $this->goalTransactionCategory($request->user(), 'expense')->id,
                'amount' => number_format($amount, 2, '.', ''),
                'type' => 'expense',
                'description' => 'Contribution to '.$goal->name,
                'date' => now()->toDateString(),
            ]);
        });

        return $this->back('Funds added.');
    }

    public function cashout(Request $request, Goal $goal)
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $amount = DB::transaction(function () use ($request, $goal) {
            $goal = Goal::query()->lockForUpdate()->findOrFail($goal->id);
            $amount = (float) $goal->saved;

            if ($amount <= 0) {
                return 0;
            }

            $goal->update(['saved' => 0]);

            $request->user()->transactions()->create([
                'category_id' => $this->goalTransactionCategory($request->user(), 'income')->id,
                'amount' => number_format($amount, 2, '.', ''),
                'type' => 'income',
                'description' => 'Cash out from '.$goal->name,
                'date' => now()->toDateString(),
            ]);

            return $amount;
        });

        if ($amount <= 0) {
            return $this->back('There are no funds to cash out.');
        }

        return $this->back('Funds cashed out to your balance.');
    }

    private function goalTransactionCategory(User $user, string $type): Category
    {
        $name = $type === 'expense' ? 'Goal Contributions' : 'Goal Cashouts';

        return Category::firstOrCreate(
            ['user_id' => $user->id, 'name' => $name, 'type' => $type],
            ['icon' => 'piggy-bank', 'color' => '#3b4a3c']
        );
    }

    public function destroy(Request $request, Goal $goal)
    {
        abort_unless($goal->user_id === $request->user()->id, 403);

        $goal->delete();

        return $this->back('Goal deleted.');
    }
}
