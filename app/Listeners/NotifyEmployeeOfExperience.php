<?php

namespace App\Listeners;

use App\Events\ExperienceCreated;
use App\Events\ExperienceTerminated;
use App\Models\EmployeeProfile;
use App\Notifications\ExperienceCreatedNotification;
use App\Notifications\ExperienceTerminatedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifyEmployeeOfExperience implements ShouldQueue
{
    public function handleCreated(ExperienceCreated $event): void
    {
        $exp = $event->experience;
        $profile = EmployeeProfile::where('employee_id', $exp->employee_id)
            ->where('claim_status', 'verified')->first();

        $profile?->user?->notify(new ExperienceCreatedNotification($exp));
    }

    public function handleTerminated(ExperienceTerminated $event): void
    {
        $exp = $event->experience->fresh('termination');
        $profile = EmployeeProfile::where('employee_id', $exp->employee_id)
            ->where('claim_status', 'verified')->first();

        $profile?->user?->notify(new ExperienceTerminatedNotification($exp));
    }

    public function subscribe(): array
    {
        return [
            ExperienceCreated::class    => 'handleCreated',
            ExperienceTerminated::class => 'handleTerminated',
        ];
    }
}
