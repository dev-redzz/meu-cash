<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ConfirmEmailChangeMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly User $user, public readonly string $url)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirme seu novo e-mail no Meu Cash');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.confirm-email-change', with: ['user' => $this->user, 'url' => $this->url]);
    }
}
