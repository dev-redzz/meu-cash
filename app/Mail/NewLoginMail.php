<?php

namespace App\Mail;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewLoginMail extends Mailable
{
    use Queueable;

    public function __construct(public readonly User $user, public readonly UserDevice $device, public readonly string $protectUrl)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Novo acesso à sua conta no Meu Cash');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.new-login', with: [
            'user' => $this->user,
            'device' => $this->device,
            'url' => $this->protectUrl,
            'when' => $this->device->created_at->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i'),
        ]);
    }
}
