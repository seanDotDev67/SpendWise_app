<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SpendWiseNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationCenter
{
    public function send(
        User $user,
        string $category,
        string $title,
        string $message,
        ?string $dedupeKey = null,
        array $context = [],
    ): bool {
        $notification = new SpendWiseNotification($title, $message, $category, $context);
        $now = now();

        try {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => SpendWiseNotification::class,
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->getKey(),
                'data' => json_encode($notification->toDatabase($user), JSON_THROW_ON_ERROR),
                'read_at' => null,
                'dedupe_key' => $dedupeKey,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $exception) {
            if ($this->isDuplicateDedupeKey($exception)) {
                return false;
            }

            throw $exception;
        }

        return true;
    }

    private function isDuplicateDedupeKey(QueryException $exception): bool
    {
        $driver = DB::connection()->getDriverName();
        $errorCode = $exception->errorInfo[1] ?? null;
        $message = $exception->getMessage();

        if ($driver === 'mysql') {
            return (int) $errorCode === 1062
                && str_contains($message, 'notifications_notifiable_dedupe_unique');
        }

        if ($driver === 'sqlite') {
            return (int) $errorCode === 19
                && str_contains($message, 'notifications.notifiable_type')
                && str_contains($message, 'notifications.notifiable_id')
                && str_contains($message, 'notifications.dedupe_key');
        }

        return false;
    }
}
