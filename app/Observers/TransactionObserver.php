<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Services\BudgetThresholdChecker;
use App\Services\NotificationCenter;

class TransactionObserver
{
    public function __construct(
        private readonly NotificationCenter $notifications,
        private readonly BudgetThresholdChecker $budgets,
    ) {}

    public function created(Transaction $transaction): void
    {
        $this->notify($transaction, 'created', 'Transaction added', 'A transaction was added to your account.');
        $this->checkBudget($transaction);
    }

    public function updated(Transaction $transaction): void
    {
        $changeFingerprint = substr(hash('sha256', json_encode($transaction->getChanges())), 0, 16);
        $this->notify(
            $transaction,
            'updated:'.$transaction->updated_at?->format('YmdHis.u').':'.$changeFingerprint,
            'Transaction updated',
            'A transaction in your account was updated.',
        );

        $oldType = $transaction->getRawOriginal('type');
        $oldCategoryId = (int) $transaction->getRawOriginal('category_id');
        $oldMonth = substr((string) $transaction->getRawOriginal('date'), 0, 7);
        if ($oldType === 'expense') {
            $this->budgets->check($transaction->user, $oldCategoryId, $oldMonth);
        }
        $this->checkBudget($transaction);
    }

    public function deleted(Transaction $transaction): void
    {
        $this->notify($transaction, 'deleted', 'Transaction deleted', 'A transaction was deleted from your account.');
        $this->checkBudget($transaction);
    }

    private function notify(Transaction $transaction, string $eventKey, string $title, string $message): void
    {
        $this->notifications->send(
            $transaction->user,
            'transaction',
            $title,
            $message,
            "transaction.{$eventKey}:{$transaction->getKey()}",
            ['transaction_id' => $transaction->getKey()],
        );
    }

    private function checkBudget(Transaction $transaction): void
    {
        if ($transaction->type !== 'expense') {
            return;
        }

        $this->budgets->check(
            $transaction->user,
            (int) $transaction->category_id,
            $transaction->date->format('Y-m'),
        );
    }
}
