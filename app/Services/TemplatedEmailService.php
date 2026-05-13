<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

class TemplatedEmailService
{
    /**
     * @param  array<string, string|null>  $variables
     */
    public function send(User $recipient, string $templateKey, array $variables = []): bool
    {
        return $this->sendToAddress($recipient, $recipient->email, $templateKey, $variables);
    }

    /**
     * @param  array<string, string|null>  $variables
     */
    public function sendToAddress(User $recipient, string $email, string $templateKey, array $variables = []): bool
    {
        $template = EmailTemplate::query()
            ->where('key', $templateKey)
            ->where('enabled', true)
            ->with('translations')
            ->first();

        if ($template === null) {
            return false;
        }

        Mail::to($email)->send(new TemplatedMail(
            $template,
            $recipient->preferredLocale(),
            $this->normalizeVariables($recipient, $variables),
        ));

        return true;
    }

    /**
     * @param  array<string, string|null>  $variables
     * @return array<string, string>
     */
    private function normalizeVariables(User $recipient, array $variables): array
    {
        return collect([
            'first_name' => $recipient->first_name ?: $recipient->display_name,
            'name' => $recipient->display_name,
            'recipient_name' => $recipient->display_name,
            ...$variables,
        ])
            ->map(static fn (?string $value): string => (string) $value)
            ->all();
    }
}
