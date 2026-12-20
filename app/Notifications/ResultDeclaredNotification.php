<?php

namespace App\Notifications;

use App\Models\Result;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResultDeclaredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Result $result) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Result declared')
            ->line('A new result has been declared.')
            ->line('Winning selection: '.$this->result->winning_selection)
            ->action('View dashboard', url('/dashboard'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'result_id' => $this->result->id,
            'winning_selection' => $this->result->winning_selection,
        ];
    }
}
