<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class UsageReportSummary extends Mailable
{
    use Queueable;

    public function __construct(public string $date, public int $sent, public int $failed) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Usage reports {$this->date}: {$this->sent} sent, {$this->failed} failed");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.usage-report-summary');
    }
}
