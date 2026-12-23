<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class KataSandiDiubah extends Mailable
{
    public function __construct(public string $waktu, public string $urlLupa) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), 'AlumniMap Amikom'), subject: 'Kata sandi AlumniMap Amikom diubah');
    }

    public function content(): Content
    {
        return new Content(view: 'email.kata-sandi-diubah', text: 'email.kata-sandi-diubah-teks');
    }
}
