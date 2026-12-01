<?php

namespace App\Console\Commands;

use App\Services\UpcomingGoalDeadlineNotifier;
use Illuminate\Console\Command;

class NotifyUpcomingGoalDeadlines extends Command
{
    protected $signature = 'goals:notify-upcoming-deadlines';

    protected $description = 'Notify users when an incomplete savings goal is nearing its deadline.';

    public function handle(UpcomingGoalDeadlineNotifier $notifier): int
    {
        $created = $notifier->notifyUpcoming();
        $this->info("Created {$created} goal deadline notification(s).");

        return self::SUCCESS;
    }
}
