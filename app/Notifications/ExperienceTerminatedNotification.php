<?php

namespace App\Notifications;

use App\Models\WorkExperience;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExperienceTerminatedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly WorkExperience $experience) {}

    public function via(object $notifiable): array { return ['mail', 'database']; }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->experience->termination;
        return (new MailMessage())
            ->subject('A termination has been recorded')
            ->line("Termination type: {$t?->termination_type}")
            ->line("Date: {$t?->termination_date?->toDateString()}")
            ->action('View record', url('/me/experiences'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'              => 'experience.terminated',
            'experience_id'     => $this->experience->uuid,
            'termination_date'  => $this->experience->termination?->termination_date?->toDateString(),
            'termination_type'  => $this->experience->termination?->termination_type,
        ];
    }
}
