<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('email_layouts')) {
            return;
        }

        DB::table('email_layouts')->get(['id', 'locale', 'header_html'])->each(function (object $layout): void {
            DB::table('email_layouts')
                ->where('id', $layout->id)
                ->update([
                    'header_html' => $this->addGreeting((string) $layout->header_html, (string) $layout->locale),
                ]);
        });

        $this->removeTemplateGreetings();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('email_layouts')) {
            return;
        }

        $greetings = [
            $this->greeting('nl'),
            $this->greeting('en'),
        ];

        DB::table('email_layouts')->get(['id', 'header_html'])->each(function (object $layout) use ($greetings): void {
            DB::table('email_layouts')
                ->where('id', $layout->id)
                ->update([
                    'header_html' => str_replace($greetings, '', (string) $layout->header_html),
                ]);
        });
    }

    private function addGreeting(string $headerHtml, string $locale): string
    {
        $greeting = $this->greeting($locale);

        if (str_contains($headerHtml, $greeting) || str_contains($headerHtml, '{first_name}')) {
            return $headerHtml;
        }

        return $headerHtml.$greeting;
    }

    private function greeting(string $locale): string
    {
        $text = $locale === 'nl' ? 'Hallo' : 'Hello';

        return '<p style="margin:0;padding:0 0 20px 0;font-size:15px;line-height:1.7;color:#3f3f46;">'.$text.' {first_name},</p>';
    }

    private function removeTemplateGreetings(): void
    {
        if (Schema::hasTable('email_templates')) {
            DB::table('email_templates')->get(['id', 'html'])->each(function (object $template): void {
                if ($template->html === null) {
                    return;
                }

                DB::table('email_templates')
                    ->where('id', $template->id)
                    ->update([
                        'html' => $this->stripTemplateGreeting((string) $template->html),
                    ]);
            });
        }

        if (Schema::hasTable('email_template_translations')) {
            DB::table('email_template_translations')->get(['id', 'html'])->each(function (object $translation): void {
                if ($translation->html === null) {
                    return;
                }

                DB::table('email_template_translations')
                    ->where('id', $translation->id)
                    ->update([
                        'html' => $this->stripTemplateGreeting((string) $translation->html),
                    ]);
            });
        }
    }

    private function stripTemplateGreeting(string $html): string
    {
        return str_replace([
            'Hallo {user_name}, ',
            'Hi {user_name}, ',
            "Hallo {recipient_name},<br>\n<br>\n",
            "Hi {recipient_name},<br>\n<br>\n",
        ], '', $html);
    }
};
