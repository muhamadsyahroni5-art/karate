<?php

namespace App\Mail;

use App\Models\Alert;
use App\Models\Athlete;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Alert $alert,
        public Athlete $athlete,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Peringatan Atlet: '.$this->alert->type->label(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.alert',
        );
    }
}
