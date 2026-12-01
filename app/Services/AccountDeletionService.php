<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AccountDeletionService
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function requestDeletion(User $user): Carbon
    {
        return DB::transaction(function () use ($user): Carbon {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($account->deletion_scheduled_at !== null) {
                return $account->deletion_scheduled_at;
            }

            $requestedAt = now();
            $scheduledAt = $requestedAt->copy()->addDays(30);

            $account->forceFill([
                'deletion_requested_at' => $requestedAt,
                'deletion_scheduled_at' => $scheduledAt,
                'remember_token' => str()->random(60),
            ])->save();

            $this->notifications->send(
                $account,
                'account',
                'Account deletion scheduled',
                'Your account is scheduled for permanent deletion on '.$scheduledAt->toFormattedDateString().'. You can cancel before then.',
                'account.deletion.requested:'.$requestedAt->toISOString(),
                ['scheduled_at' => $scheduledAt->toISOString()],
            );

            return $scheduledAt;
        });
    }

    public function cancelDeletion(User $user): string
    {
        return DB::transaction(function () use ($user): string {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($account->deletion_scheduled_at === null || $account->deletion_requested_at === null) {
                return 'not_pending';
            }

            if ($account->deletion_scheduled_at->lessThanOrEqualTo(now())) {
                return 'expired';
            }

            $requestedAt = $account->deletion_requested_at->toISOString();
            $account->forceFill([
                'deletion_requested_at' => null,
                'deletion_scheduled_at' => null,
            ])->save();

            $this->notifications->send(
                $account,
                'account',
                'Account deletion cancelled',
                'Your account deletion request was cancelled. Your SpendWise account is active again.',
                'account.deletion.cancelled:'.$requestedAt,
            );

            return 'cancelled';
        });
    }
}
