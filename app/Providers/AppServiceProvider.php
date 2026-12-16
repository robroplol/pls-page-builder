<?php

namespace App\Providers;

use App\Mail\Transport\GraphTransport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PageHtmlGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') == 'production') {
            URL::forceScheme('https');
        }
        $this->configureDefaults();
        $this->configureMail();

        // Admins manage users and roles.
        Gate::define('manage-users', fn (User $user): bool => $user->isAdmin());
        Gate::define('view-all-pages', fn (User $user): bool => $user->isAdmin());
    }

    protected function configureMail(): void
    {
        Mail::extend('graph', fn () => new GraphTransport(
            (string) config('services.graph_mail.tenant_id'),
            (string) config('services.graph_mail.client_id'),
            (string) config('services.graph_mail.client_secret'),
            (string) config('services.graph_mail.sender'),
        ));

        ResetPassword::toMailUsing(function (object $notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));
            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Reset your PLS Page Builder password')
                ->line('We received a request to reset the password for your PLS Page Builder account.')
                ->action('Reset Password', $url)
                ->line("This link expires in {$minutes} minutes and can only be used once.")
                ->line('If you didn\'t ask to reset your password, you can ignore this email.');
        });
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null
        );
    }
}
