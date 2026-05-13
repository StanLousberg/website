<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $greetings = [
            '<p style="margin:0;padding:0 0 20px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Hallo {name},</p>',
            '<p style="margin:0;padding:0 0 20px 0;font-size:15px;line-height:1.7;color:#3f3f46;">Hello {name},</p>',
        ];

        DB::table('email_layouts')->get(['id', 'header_html'])->each(function (object $layout) use ($greetings): void {
            DB::table('email_layouts')
                ->where('id', $layout->id)
                ->update([
                    'header_html' => str_replace($greetings, '', (string) $layout->header_html),
                ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
