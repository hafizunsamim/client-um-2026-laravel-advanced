<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingDecided extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking, public ?string $reason = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Your booking was {$this->booking->status}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.booking-decided');
    }
}
