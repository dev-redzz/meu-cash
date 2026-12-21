<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TwoFactorCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly User $user, public readonly string $code, public readonly int $minutes)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} é o seu código de acesso ao Meu Cash");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.two-factor-code', with: ['user' => $this->user, 'code' => $this->code, 'minutes' => $this->minutes]);
    }
}
