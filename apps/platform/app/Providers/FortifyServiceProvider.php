<?php

namespace App\Providers;

/* @chisel-registration */

use App\Actions\Fortify\CreateNewUser;
/* @end-chisel-registration */
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\PasswordResetLinkAnswer;
use App\Services\Identity\FailedSignIns;
use App\Services\Identity\SignInOptions;
use App\Services\Tenancy\SingleSignOn;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // The same answer whether or not the email has an account (S23.17).
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkAnswer::class);
        $this->app->bind(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkAnswer::class);
        $this->app->singleton(FailedSignIns::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->throttleAccountRoutes();

        Event::listen(Failed::class, [FailedSignIns::class, 'failed']);
        Event::listen(Login::class, [FailedSignIns::class, 'succeeded']);
    }

    /**
     * Fortify gives registering, asking for a reset link and resetting a
     * password no limit (S23.17, security review gap 3), so each gets its own
     * named limiter once Fortify's routes exist.
     */
    private function throttleAccountRoutes(): void
    {
        $this->app->booted(function (): void {
            $routes = Route::getRoutes();
            $routes->refreshNameLookups();

            foreach (['register.store' => 'register', 'password.email' => 'password-email', 'password.update' => 'password-reset'] as $name => $limiter) {
                $routes->getByName($name)?->middleware('throttle:'.$limiter);
            }
        });
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        /* @chisel-registration */
        Fortify::createUsersUsing(CreateNewUser::class);
        /* @end-chisel-registration */
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
            'signInOptions' => app(SignInOptions::class)->available(),
            // After "Send code": the number the code went to, so the code box shows.
            'phoneCodeSentTo' => $request->session()->get('phoneCodeSentTo'),
            // Journey screen 2: "Sign in with Texas REALTORS® (single sign-on)".
            'sso' => app(SingleSignOn::class)->button($request),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        /* @chisel-email-verification */
        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/verify-email', [
            'status' => $request->session()->get('status'),
        ]));
        /* @end-chisel-email-verification */

        /* @chisel-registration */
        Fortify::registerView(fn () => Inertia::render('auth/register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'signInOptions' => app(SignInOptions::class)->available(),
        ]));
        /* @end-chisel-registration */

        /* @chisel-2fa */
        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/two-factor-challenge'));
        /* @end-chisel-2fa */

        /* @chisel-password-confirmation */
        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
        /* @end-chisel-password-confirmation */
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        /* @chisel-2fa */
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
        /* @end-chisel-2fa */

        RateLimiter::for('login', function (Request $request) {
            $email = $request->string(Fortify::username())->lower()->value();
            $throttleKey = Str::transliterate($email.'|'.$request->ip());

            // Too many wrong passwords for this email from anywhere (S23.17): paused for the hour.
            $failures = $this->app->make(FailedSignIns::class);

            if ($failures->paused($email)) {
                throw new ThrottleRequestsException(headers: ['Retry-After' => $failures->availableIn($email)]);
            }

            return Limit::perMinute(5)->by($throttleKey);
        });

        // Account routes Fortify leaves open (S23.17): per address, and per email where there is one.
        RateLimiter::for('register', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
        ]);
        RateLimiter::for('password-email', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(5)->by('reset-link|'.hash('sha256', $request->string('email')->lower()->value())),
        ]);
        RateLimiter::for('password-reset', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(10)->by('reset|'.hash('sha256', $request->string('email')->lower()->value())),
        ]);

        /* @chisel-passkeys */
        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->string('credential.id')->value() ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
        /* @end-chisel-passkeys */
    }
}
