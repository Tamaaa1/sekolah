<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
        $this->configurePasswordResetMail();
    }

    /**
     * Configure Fortify actions and authentication.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::authenticateUsing(function (Request $request) {
            $request->validate([
                'email' => ['required', 'string', 'email'],
                'password' => ['required', 'string'],
            ]);

            // Verifikasi Google reCAPTCHA v3 pada Login
            if (! app()->environment('testing') && ! empty(config('services.recaptcha.secret_key'))) {
                $recaptcha = app(\App\Services\RecaptchaService::class);
                if (! $recaptcha->verify($request->input('recaptcha_token'), 'login', $request->ip())) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'email' => ['Verifikasi keamanan reCAPTCHA gagal. Terdeteksi aktivitas bot mencurigakan.'],
                    ]);
                }
            }

            $user = User::where('email', Str::lower($request->email))->first();

            if ($user && Hash::check($request->password, $user->password)) {
                return $user;
            }

            return null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/confirm-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return [
                Limit::perMinute(5)->by($throttleKey),
                Limit::perMinute(10)->by($request->ip()),
            ];
        });
    }

    /**
     * Configure localized and branded password reset notification mail.
     */
    private function configurePasswordResetMail(): void
    {
        \Illuminate\Auth\Notifications\ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $schoolName = config('app.name', 'SMP Negeri 5 Sambas');

            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject("Instruksi Atur Ulang Kata Sandi - {$schoolName}")
                ->greeting("Halo, {$notifiable->name}!")
                ->line("Kami menerima permohonan untuk mengatur ulang kata sandi akun Anda di Portal {$schoolName}.")
                ->action('Atur Ulang Kata Sandi', $url)
                ->line('Tautan pemulihan kata sandi ini hanya berlaku selama 60 menit.')
                ->line('Jika Anda tidak pernah meminta pengaturan ulang kata sandi ini, silakan abaikan pesan email ini dengan aman. Akun Anda tetap terlindungi.')
                ->salutation("Salam hangat,\nTim IT & Administrasi {$schoolName}");
        });
    }
}
