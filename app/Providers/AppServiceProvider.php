<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\Trip;
use App\Policies\TripPolicy;
use App\Support\Brand;
use App\View\Composers\NotificationComposer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Konfigurasi global aplikasi: URL, otorisasi, kebijakan password, rate
 * limiter, penjaga N+1 / mass assignment, logging keamanan, dan branding.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Dihitung sekali per request (dan direset tiap request Octane).
        $this->app->scoped(Brand::KEY, fn () => Brand::compute());
    }

    public function boot(): void
    {
        // Nama hari/bulan & "x menit lalu" dalam Bahasa Indonesia.
        Carbon::setLocale((string) config('app.locale'));

        $this->configureUrls();
        $this->configureModels();
        $this->configureAuthorization();
        $this->configurePasswordPolicy();
        $this->configureRateLimiting();
        $this->configureSecurityLogging();
        $this->shareBranding();
    }

    /** Paksa URL absolut kanonik + HTTPS di production. */
    private function configureUrls(): void
    {
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }

    /**
     * Di luar production: tangkap N+1 (lazy loading) dan atribut yang diam-diam
     * dibuang karena tidak ada di $fillable. Di testing langsung exception;
     * di local hanya dicatat agar halaman admin lama tidak ikut rusak.
     */
    private function configureModels(): void
    {
        if ($this->app->isProduction()) {
            return;
        }

        Model::preventLazyLoading();
        Model::preventSilentlyDiscardingAttributes();

        if (! $this->app->runningUnitTests()) {
            Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
                Log::warning('Lazy loading terdeteksi (N+1)', ['model' => $model::class, 'relation' => $relation]);
            });

            Model::handleDiscardedAttributeViolationUsing(function (Model $model, array $keys): void {
                Log::warning('Atribut dibuang (tidak ada di $fillable)', ['model' => $model::class, 'keys' => $keys]);
            });
        }
    }

    private function configureAuthorization(): void
    {
        Gate::policy(Trip::class, TripPolicy::class);

        // Superadmin otomatis memegang semua izin.
        Gate::before(function ($user, $ability) {
            return $user->hasRole(['Superadmin', 'superadmin']) ? true : null;
        });
    }

    /** Satu kebijakan password untuk register, reset, dan ganti password. */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->letters()->mixedCase()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * Rate limiter bernama untuk web.php, auth.php, dan api.php.
     *
     * User login dikunci per ID (banyak orang di balik satu NAT/Wi-Fi tidak
     * saling men-throttle); tamu per IP. Login & reset password per email+IP.
     */
    private function configureRateLimiting(): void
    {
        $limits = config('security.rate_limits');

        RateLimiter::for('web', fn (Request $request) => Limit::perMinute($limits['web'])
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute($limits['api'])
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('write', fn (Request $request) => Limit::perMinute($limits['write'])
            ->by($request->user()?->getAuthIdentifier() ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute($limits['login'])
                ->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip()),
            Limit::perMinute($limits['login'] * 4)->by($request->ip()),
        ]);

        RateLimiter::for('password', fn (Request $request) => Limit::perMinute($limits['password'])
            ->by(mb_strtolower((string) $request->input('email')) . '|' . $request->ip()));
    }

    /** Event keamanan yang tidak lewat controller kita sendiri. */
    private function configureSecurityLogging(): void
    {
        Event::listen(PasswordReset::class, function (PasswordReset $event): void {
            Log::channel('security')->info('Password direset', [
                'user_id' => $event->user->getAuthIdentifier(),
                'ip' => request()->ip(),
            ]);
        });
    }

    /** Bagikan identitas brand ke semua view. */
    private function shareBranding(): void
    {
        View::composer('*', function ($view) {
            $view->with('brand', Brand::all());

            // Dipertahankan untuk kompatibilitas template admin lama.
            $view->with('appSettings', $this->legacySettings());
        });

        View::composer('backend.layout.navbar', NotificationComposer::class);
    }

    /** @return array<string,string> */
    private function legacySettings(): array
    {
        try {
            return Setting::allCached();
        } catch (\Throwable) {
            return [];
        }
    }
}
