<?php

namespace App\Notifications;

use App\Models\Dispute;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DisputeRaisedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Dispute $dispute) {}

    public function via(object $notifiable): array { return ['mail', 'database']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage())
            ->subject('A dispute has been raised against a record')
            ->line($this->dispute->subject)
            ->action('Review dispute', url('/admin/disputes/' . $this->dispute->uuid));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'dispute.raised',
            'dispute_id'  => $this->dispute->uuid,
            'subject'     => $this->dispute->subject,
        ];
    }
}
