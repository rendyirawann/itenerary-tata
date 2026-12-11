<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Backend\Dashboard\DashboardAdminController;
use App\Http\Controllers\Backend\Help\LogActivityController;
use App\Http\Controllers\Backend\MyProfile\AccountController as AdminAccountController;
use App\Http\Controllers\Backend\MyProfile\ActivityController as AdminActivityController;
use App\Http\Controllers\Backend\MyProfile\LoginSessionController;
use App\Http\Controllers\Backend\MyProfile\ProfileController;
use App\Http\Controllers\Backend\MyProfile\SecurityController;
use App\Http\Controllers\Backend\Settings\SettingController;
use App\Http\Controllers\Backend\UserManagement\RoleController;
use App\Http\Controllers\Backend\UserManagement\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Itinerary\ActivityController;
use App\Http\Controllers\Itinerary\ExpenseController;
use App\Http\Controllers\Itinerary\NotificationController;
use App\Http\Controllers\Itinerary\PushSubscriptionController;
use App\Http\Controllers\Itinerary\TripController;
use App\Http\Controllers\Itinerary\TripDayController;
use App\Http\Controllers\Itinerary\TripMemberController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
| Aplikasi ini khusus Tata: tidak ada halaman publik. Beranda hanya
| mengarahkan ke halaman masuk (/admin/login) atau ke menu pilihan.
*/

Route::get('/', HomeController::class)->name('home');

// robots.txt & sitemap.xml dinamis — tanpa sesi dan tanpa rate limit "web"
// agar crawler tidak pernah terkena 429.
Route::withoutMiddleware(['throttle:web'])->group(function () {
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
});

// Token CSRF segar untuk tab yang lama terbuka (mencegah error 419 di HP).
Route::get('/session/token', fn () => response()
    ->json(['token' => csrf_token()])
    ->header('Cache-Control', 'no-store, private'))
    ->name('session.token');

/*
|--------------------------------------------------------------------------
| Aplikasi trip (login)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'forbid-banned-user'])->group(function () {

    // Pilihan setelah login ala profil Netflix: Trip atau Panel Admin.
    Route::get('/menu', PortalController::class)->name('portal');

    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::get('/trips/create', [TripController::class, 'create'])->name('trips.create');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::get('/trips/{trip}/edit', [TripController::class, 'edit'])->name('trips.edit');
    Route::get('/trips/{trip}/data', [TripController::class, 'data'])->name('trips.data');
    Route::get('/trips/{trip}/calendar.ics', [TripController::class, 'calendar'])->name('trips.calendar');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::middleware('throttle:write')->group(function () {
        Route::post('/trips', [TripController::class, 'store'])->name('trips.store');
        Route::put('/trips/{trip}', [TripController::class, 'update'])->name('trips.update');
        Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->name('trips.destroy');

        // scopeBindings: {day}/{activity}/{expense}/{member} wajib milik {trip}
        // yang sama — mencegah IDOR lintas trip.
        Route::scopeBindings()->group(function () {
            Route::post('/trips/{trip}/days', [TripDayController::class, 'store'])->name('trips.days.store');
            Route::patch('/trips/{trip}/days/{day}', [TripDayController::class, 'update'])->name('trips.days.update');
            Route::delete('/trips/{trip}/days/{day}', [TripDayController::class, 'destroy'])->name('trips.days.destroy');

            Route::post('/trips/{trip}/activities', [ActivityController::class, 'store'])->name('trips.activities.store');
            Route::patch('/trips/{trip}/activities/{activity}', [ActivityController::class, 'update'])->name('trips.activities.update');
            Route::patch('/trips/{trip}/activities/{activity}/toggle', [ActivityController::class, 'toggle'])->name('trips.activities.toggle');
            Route::delete('/trips/{trip}/activities/{activity}', [ActivityController::class, 'destroy'])->name('trips.activities.destroy');

            Route::post('/trips/{trip}/expenses', [ExpenseController::class, 'store'])->name('trips.expenses.store');
            Route::patch('/trips/{trip}/expenses/{expense}', [ExpenseController::class, 'update'])->name('trips.expenses.update');
            Route::delete('/trips/{trip}/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('trips.expenses.destroy');

            Route::post('/trips/{trip}/members', [TripMemberController::class, 'store'])->name('trips.members.store');
            Route::delete('/trips/{trip}/members/{member}', [TripMemberController::class, 'destroy'])->name('trips.members.destroy');
        });

        Route::put('/account', [AccountController::class, 'update'])->name('account.update');
        Route::post('/notifications/read', [NotificationController::class, 'markAllRead'])->name('notifications.read');
        Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push.store');
        Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Panel admin (tema Metronic) — tetap tersedia
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'forbid-banned-user'])->group(function () {

    Route::get('/admin/dashboard', [DashboardAdminController::class, 'index'])->name('dashboard');

    Route::get('/admin/my-account', [AdminAccountController::class, 'index'])->name('account.index');
    Route::get('/admin/my-account/{id}/avatar', [AdminAccountController::class, 'editAvatar'])->name('avatar-edit');

    Route::get('/admin/my-activity', [AdminActivityController::class, 'index'])->name('my-activity.index');
    Route::get('/admin/mget-my-activity', [AdminActivityController::class, 'getActivity'])->name('get-my-activity');

    Route::get('/admin/mmy-login-session', [LoginSessionController::class, 'index'])->name('my-login-session.index');
    Route::get('/admin/mget-my-login-session', [LoginSessionController::class, 'getLoginSession'])->name('get-my-login-session');

    // Semua user boleh membuka; controller membatasi data ke milik sendiri
    // untuk non-Superadmin.
    Route::get('/admin/log-activity', [LogActivityController::class, 'index'])->name('log-activity.index');
    Route::get('/admin/get-datalogactivity', [LogActivityController::class, 'getDataLogActivity'])->name('get-datalogactivity');
    Route::get('/admin/log-activity/{id}/detail', [LogActivityController::class, 'detail'])->name('log-activity.detail');
    Route::get('/admin/log-activity/{id}', [LogActivityController::class, 'show'])->name('log-activity.show');

    Route::get('/admin/select/role', [RoleController::class, 'select'])->name('role.select');

    Route::middleware('throttle:write')->group(function () {

        Route::post('/admin/my-account/{id}/update-avatar', [AdminAccountController::class, 'updateAvatar'])->name('avatar-update');
        Route::post('/admin/my-security', [SecurityController::class, 'store'])->name('change.password');
        Route::post('/admin/my-security/logout-other-devices', [SecurityController::class, 'logoutOtherDevices'])
            ->name('security.logout-other-devices');

        Route::middleware('can:view_resources')->group(function () {
            Route::post('/admin/settings/update', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/admin/settings/regenerate-branding', [SettingController::class, 'regenerateBranding'])
                ->name('settings.branding');

            Route::post('/admin/roles/generate-permissions', [RoleController::class, 'generatePermissions'])->name('roles.generate');
            Route::post('/admin/users/mass-delete', [UserController::class, 'massDelete'])->name('users.mass-delete');
            Route::post('/admin/users/{id}/ban', [UserController::class, 'ban'])->name('users.ban');
            Route::post('/admin/users/{id}/unban', [UserController::class, 'unban'])->name('users.unban');
            Route::post('/admin/roles/mass-delete', [RoleController::class, 'massDelete'])->name('roles.mass-delete');
        });
    });

    // Hanya aksi yang benar-benar ada di controller; sisanya dulu memicu 500.
    Route::resource('/admin/my-profile', ProfileController::class)->only(['index', 'edit', 'update']);
    Route::resource('/admin/my-security', SecurityController::class)->only(['index', 'edit', 'update']);

    Route::get('/admin/settings', [SettingController::class, 'index'])
        ->middleware('can:view_resources')
        ->name('settings.index');

    Route::middleware('can:view_resources')->group(function () {
        // Form tambah memakai modal di halaman index, jadi tidak ada aksi create.
        Route::resource('/admin/users', UserController::class)->except(['create'])
            ->where(['user' => '[0-9a-fA-F-]{36}']);
        Route::get('/admin/get-datauser', [UserController::class, 'getDataUsers'])->name('get-users');
        Route::get('/admin/get-user-show-log/{id}', [UserController::class, 'getLoginSession'])->name('get-user-show-log');
        Route::get('/admin/get-user-show-log-activity/{id}', [UserController::class, 'getActivity'])->name('get-user-show-log-activity');

        Route::resource('/admin/roles', RoleController::class)->except(['create'])
            ->where(['role' => '[0-9]+']);
        Route::get('/admin/get-datarole', [RoleController::class, 'getDataRoles'])->name('get-datarole');
    });
});

require __DIR__ . '/auth.php';
