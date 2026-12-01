<?php

namespace App\Services;

use App\Models\Goal;
use Illuminate\Support\Carbon;

class UpcomingGoalDeadlineNotifier
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function notifyUpcoming(): int
    {
        $today = now()->toDateString();
        $lastDay = now()->addDays(7)->toDateString();
        $created = 0;

        Goal::query()
            ->with('user')
            ->whereBetween('deadline', [$today, $lastDay])
            ->whereColumn('saved', '<', 'target')
            ->orderBy('id')
            ->chunkById(100, function ($goals) use (&$created): void {
                foreach ($goals as $goal) {
                    if ($this->notifications->send(
                        $goal->user,
                        'goal',
                        'Goal deadline approaching',
                        'Your '.$goal->name.' goal is due on '.Carbon::parse($goal->deadline)->toFormattedDateString().'.',
                        'goal.deadline_approaching:'.$goal->getKey().':'.$goal->deadline->format('Y-m-d'),
                        ['goal_id' => $goal->getKey(), 'deadline' => $goal->deadline->format('Y-m-d')],
                    )) {
                        $created++;
                    }
                }
            });

        return $created;
    }
}
