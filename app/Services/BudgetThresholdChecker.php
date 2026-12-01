<?php

namespace App\Services;

use App\Models\Budget;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Carbon;

class BudgetThresholdChecker
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function check(User $user, int $categoryId, string $month): void
    {
        $budget = Budget::query()
            ->where('user_id', $user->getKey())
            ->where('category_id', $categoryId)
            ->first();

        if ($budget === null || (float) $budget->amount <= 0) {
            return;
        }

        $monthStart = Carbon::createFromFormat('!Y-m', $month);
        $spent = (float) Transaction::query()
            ->where('user_id', $user->getKey())
            ->where('category_id', $categoryId)
            ->where('type', 'expense')
            ->whereBetween('date', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()])
            ->sum('amount');

        $ratio = $spent / (float) $budget->amount;
        $categoryName = $budget->category()->value('name') ?? 'a category';
        $thresholds = [
            80 => ['Budget at 80%', 'You have used at least 80% of your '.$categoryName.' budget.'],
            100 => ['Budget limit reached', 'You have reached your '.$categoryName.' budget limit.'],
        ];

        foreach ($thresholds as $threshold => [$title, $message]) {
            if ($ratio >= $threshold / 100) {
                $this->notifications->send(
                    $user,
                    'budget',
                    $title,
                    $message,
                    "budget.threshold:{$budget->getKey()}:{$month}:{$threshold}",
                    ['budget_id' => $budget->getKey(), 'category_id' => $categoryId, 'month' => $month, 'threshold' => $threshold],
                );
            }
        }

        if ($ratio > 1) {
            $this->notifications->send(
                $user,
                'budget',
                'Budget exceeded',
                'You have exceeded your '.$categoryName.' budget.',
                "budget.threshold:{$budget->getKey()}:{$month}:exceeded",
                ['budget_id' => $budget->getKey(), 'category_id' => $categoryId, 'month' => $month, 'threshold' => 'exceeded'],
            );
        }
    }
}
