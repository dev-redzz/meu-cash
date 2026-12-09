<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DailySummaryMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly array $summary, public readonly string $text, public readonly User $user)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Fechamento do dia '.$this->summary['day']->format('d/m').' · '.$this->summary['company']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.daily-summary', with: ['s' => $this->summary, 'user' => $this->user]);
    }
}
