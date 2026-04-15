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
        $now = now();

        DB::table('email_templates')->upsert([
            [
                'key' => 'auth.password_reset',
                'name' => 'Wachtwoord reset link',
                'subject' => 'Reset je wachtwoord',
                'category' => 'account',
                'notification_class' => 'Illuminate\\Auth\\Notifications\\ResetPassword',
                'trigger_route' => 'password.email',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'auth.email_verification',
                'name' => 'E-mail verificatie link',
                'subject' => 'Bevestig je e-mailadres',
                'category' => 'account',
                'notification_class' => 'Illuminate\\Auth\\Notifications\\VerifyEmail',
                'trigger_route' => 'verification.send',
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['key'], ['name', 'subject', 'category', 'notification_class', 'trigger_route']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('email_templates')
            ->whereIn('key', ['auth.password_reset', 'auth.email_verification'])
            ->delete();
    }
};
