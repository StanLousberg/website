<?php

namespace App\Mail;

use App\Models\EmailLayout;
use App\Models\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

class TemplatedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string>  $variables
     */
    public function __construct(
        private readonly EmailTemplate $template,
        private readonly string $templateLocale,
        private readonly array $variables = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->replaceVariables($this->resolveSubject()),
        );
    }

    public function content(): Content
    {
        $html = $this->resolveHtml();
        $layout = EmailLayout::forLocale($this->templateLocale);
        $fullHtml = $layout ? $layout->wrap($html) : $html;

        return new Content(
            htmlString: new HtmlString($this->replaceVariables($fullHtml ?: '<p></p>')),
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    private function resolveSubject(): string
    {
        return $this->template->translationFor($this->templateLocale)?->subject
            ?? $this->template->subject;
    }

    private function resolveHtml(): string
    {
        return $this->template->translationFor($this->templateLocale)?->html
            ?? $this->template->html
            ?? '';
    }

    /**
     * @param  array<string, string>  $variables
     */
    private function replaceVariables(string $content): string
    {
        foreach ($this->variables as $key => $value) {
            $content = str_replace('{'.$key.'}', $value, $content);
        }

        return $content;
    }
}
