<?php

namespace App\Services;

use App\Models\ProfilePhoto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ScheduledAccountPurger
{
    public function __construct(private readonly SupabaseStorage $supabaseStorage) {}

    public function purge(int $userId): bool
    {
        return DB::transaction(function () use ($userId): bool {
            $user = User::query()->lockForUpdate()->find($userId);
            if (
                $user === null
                || $user->deletion_scheduled_at === null
                || $user->deletion_scheduled_at->isFuture()
            ) {
                return false;
            }

            $this->removeStoredPhoto($user->profile_photo_path, (int) $user->getKey());

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            $user->notifications()->delete();
            $user->transactions()->delete();
            DB::table('budgets')->where('user_id', $user->getKey())->delete();
            $user->goals()->delete();
            $user->categories()->delete();
            ProfilePhoto::query()->where('user_id', $user->getKey())->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            return (bool) $user->delete();
        });
    }

    private function removeStoredPhoto(?string $path, int $userId): void
    {
        if ($path === null || str_starts_with($path, 'db:')) {
            return;
        }

        if (str_starts_with($path, 'supabase:'.$userId.'/')) {
            if (! SupabaseStorage::configured() || ! $this->supabaseStorage->delete(substr($path, 9))) {
                throw new RuntimeException('Unable to remove the account profile photo from remote storage.');
            }

            return;
        }

        if (str_starts_with($path, 'profile-photos/'.$userId.'/')) {
            if (! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Unable to remove the account profile photo from local storage.');
            }
        }
    }
}
