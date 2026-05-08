<?php

namespace App\Notifications;

use App\Models\WorkExperience;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExperienceCreatedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly WorkExperience $experience) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->experience->company?->legal_name ?? 'a company';
        return (new MailMessage())
            ->subject('A new work experience has been recorded for you')
            ->greeting("Hello {$notifiable->first_name},")
            ->line("{$company} has recorded a work experience against your National ID.")
            ->line("Position: {$this->experience->job_title}")
            ->line("Start: {$this->experience->start_date?->toDateString()}")
            ->action('Review', url('/me/experiences'))
            ->line('If you do not recognize this record, please raise a dispute.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'           => 'experience.created',
            'experience_id'  => $this->experience->uuid,
            'company'        => $this->experience->company?->legal_name,
            'job_title'      => $this->experience->job_title,
            'start_date'     => $this->experience->start_date?->toDateString(),
        ];
    }
}
