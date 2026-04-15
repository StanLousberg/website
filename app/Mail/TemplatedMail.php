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
            htmlString: new HtmlString($this->replaceVariables($fullHtml ?: '<p></p>', true)),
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
    private function replaceVariables(string $content, bool $escapeHtml = false): string
    {
        foreach ($this->variables as $key => $value) {
            $content = str_replace('{'.$key.'}', $this->sanitizeVariable($value, $escapeHtml), $content);
        }

        return $content;
    }

    private function sanitizeVariable(string $value, bool $escapeHtml): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return $escapeHtml ? e($value) : $value;
    }
}
