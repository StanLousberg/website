<?php

namespace App\Providers;

use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureNotificationMails();
    }

    /**
     * Override the default notification mails with the database-driven templates.
     */
    protected function configureNotificationMails(): void
    {
        ResetPassword::toMailUsing(function (mixed $notifiable, string $token): MailMessage|TemplatedMail {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $template = EmailTemplate::where('key', 'auth.password_reset')
                ->where('enabled', true)
                ->with('translations')
                ->first();

            if ($template === null) {
                return (new MailMessage)->action('Reset Password', $url);
            }

            return (new TemplatedMail($template, $notifiable->preferredLocale(), [
                'url' => $url,
                'first_name' => $notifiable->first_name ?: $notifiable->display_name,
                'name' => $notifiable->display_name,
                'user_name' => $notifiable->display_name,
            ]))
                ->to($notifiable->email);
        });

        VerifyEmail::toMailUsing(function (mixed $notifiable, string $url): MailMessage|TemplatedMail {
            $template = EmailTemplate::where('key', 'auth.email_verification')
                ->where('enabled', true)
                ->with('translations')
                ->first();

            if ($template === null) {
                return (new MailMessage)->action('Verify Email Address', $url);
            }

            return (new TemplatedMail($template, $notifiable->preferredLocale(), [
                'url' => $url,
                'first_name' => $notifiable->first_name ?: $notifiable->display_name,
                'name' => $notifiable->display_name,
                'user_name' => $notifiable->display_name,
            ]))
                ->to($notifiable->email);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(function (): Password {
            $password = Password::min(12)
                ->mixedCase()
                ->numbers()
                ->symbols();

            if (app()->isProduction()) {
                $password->uncompromised();
            }

            return $password;
        });

        Event::listen(Login::class, function (Login $event): void {
            if (! Schema::hasColumn('users', 'last_seen_at')) {
                return;
            }

            $event->user->forceFill([
                'last_seen_at' => now(),
            ])->saveQuietly();
        });
    }
}
