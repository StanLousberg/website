<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

class EmailTemplateTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $emailSubject,
        public readonly string $htmlContent,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Test] '.$this->emailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: new HtmlString($this->htmlContent ?: '<p>(geen inhoud)</p>'),
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
