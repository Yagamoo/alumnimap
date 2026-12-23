<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TautanKataSandi extends Mailable
{
    public function __construct(#[\SensitiveParameter] public string $url) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), 'AlumniMap Amikom'), subject: 'Atur ulang kata sandi AlumniMap Amikom');
    }

    public function content(): Content
    {
        return new Content(view: 'email.tautan-kata-sandi', text: 'email.tautan-kata-sandi-teks', with: ['menit' => config('auth.passwords.users.expire')]);
    }
}
