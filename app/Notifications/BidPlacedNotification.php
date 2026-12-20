<?php

namespace App\Notifications;

use App\Models\Bid;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BidPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Bid $bid) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Bid accepted')
            ->line('Your bid was accepted.')
            ->line('Selection: '.$this->bid->selection)
            ->line('Amount: ₹'.number_format((float) $this->bid->amount, 2))
            ->action('View bids', url('/bids/place'));
    }

    public function toArray(object $notifiable): array
    {
        return [
            'bid_id' => $this->bid->id,
            'selection' => $this->bid->selection,
            'amount' => $this->bid->amount,
        ];
    }
}
