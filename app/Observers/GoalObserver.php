<?php

namespace App\Observers;

use App\Models\Goal;
use App\Services\NotificationCenter;

class GoalObserver
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function updated(Goal $goal): void
    {
        if (! $goal->wasChanged(['saved', 'target'])) {
            return;
        }

        $oldTarget = (float) $goal->getRawOriginal('target');
        $oldSaved = (float) $goal->getRawOriginal('saved');
        $newTarget = (float) $goal->target;
        $newSaved = (float) $goal->saved;
        if ($newTarget <= 0 || $oldTarget <= 0) {
            return;
        }

        $previousProgress = $oldSaved / $oldTarget;
        $currentProgress = $newSaved / $newTarget;
        $targetKey = number_format($newTarget, 2, '.', '');

        foreach ([25, 50, 75] as $milestone) {
            if ($previousProgress < $milestone / 100 && $currentProgress >= $milestone / 100) {
                $this->notifications->send(
                    $goal->user,
                    'goal',
                    'Savings goal milestone',
                    'You have reached '.$milestone.'% of your '.$goal->name.' goal.',
                    "goal.milestone:{$goal->getKey()}:{$targetKey}:{$milestone}",
                    ['goal_id' => $goal->getKey(), 'milestone' => $milestone],
                );
            }
        }

        if ($previousProgress < 1 && $currentProgress >= 1) {
            $this->notifications->send(
                $goal->user,
                'goal',
                'Savings goal completed',
                'You reached your '.$goal->name.' savings goal.',
                "goal.completed:{$goal->getKey()}:{$targetKey}",
                ['goal_id' => $goal->getKey()],
            );
        }
    }
}
