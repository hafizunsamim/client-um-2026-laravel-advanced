<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WaitlistSlotGiven extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'A slot you waited for is yours: '.$this->booking->facility->name);
    }

    public function content(): Content
    {
        return new Content(htmlString: '<p>'.e($this->booking->facility->name).' on '
            .$this->booking->starts_at->format('l j F Y, H:i').' is now booked for you.</p>');
    }
}
