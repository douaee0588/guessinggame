<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message SYNKRA : une version texte et, le plus souvent, une version HTML. */
class SynkraMessage extends Mailable
{
    public function __construct(private readonly string $title, private readonly string $body, private readonly ?string $page = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return $this->page === null
            ? new Content(text: 'emails.text', with: ['body' => $this->body])
            : new Content(text: 'emails.text', with: ['body' => $this->body], htmlString: $this->page);
    }
}
