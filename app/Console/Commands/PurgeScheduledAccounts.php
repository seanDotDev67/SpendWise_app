<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ScheduledAccountPurger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PurgeScheduledAccounts extends Command
{
    protected $signature = 'accounts:purge-scheduled-deletions';

    protected $description = 'Permanently delete accounts whose recovery periods have expired.';

    public function handle(ScheduledAccountPurger $purger): int
    {
        $deleted = 0;
        $failed = 0;
        $now = now();

        User::query()
            ->whereNotNull('deletion_scheduled_at')
            ->where('deletion_scheduled_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($purger, &$deleted, &$failed): void {
                foreach ($users as $user) {
                    $accountRef = hash_hmac('sha256', (string) $user->getKey(), (string) config('app.key'));

                    try {
                        if ($purger->purge((int) $user->getKey())) {
                            $deleted++;
                            Log::info('Scheduled account deletion completed.', ['account_ref' => $accountRef]);
                        }
                    } catch (Throwable $exception) {
                        $failed++;
                        Log::error('Scheduled account deletion failed.', [
                            'account_ref' => $accountRef,
                            'exception' => $exception::class,
                        ]);
                    }
                }
            });

        $this->info("Deleted {$deleted} account(s); {$failed} deletion(s) failed.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
