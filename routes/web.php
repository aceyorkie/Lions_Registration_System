<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\ParticipantRegistrationController;
use App\Http\Controllers\Portal\ActivityController;
use App\Http\Controllers\Portal\AttendanceScannerController;
use App\Http\Controllers\Portal\AuthenticatedSessionController;
use App\Http\Controllers\Portal\ClubController;
use App\Http\Controllers\Portal\NotificationController;
use App\Http\Controllers\Portal\ParticipantController;
use App\Http\Controllers\Portal\ReportController;
use App\Http\Controllers\Portal\SettingsController;
use App\Http\Controllers\Portal\TicketController;
use App\Http\Controllers\PublicTicketPaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$portalDomain = config('portal.domain');
$publicDomain = config('portal.public_domain')
    ?: (filled($portalDomain) ? parse_url((string) config('app.url'), PHP_URL_HOST) : null);
$portalPrefix = trim((string) config('portal.prefix', ''), '/');

if (blank($portalDomain) && $portalPrefix === '') {
    $portalPrefix = 'portal';
}

$registerPublicRoutes = static function (): void {
    Route::get('/', [LandingController::class, 'index'])->name('home');
    Route::post('/register', [ParticipantRegistrationController::class, 'store'])->name('registration.store');
    Route::get('/registration-qr/{participant}', [ParticipantRegistrationController::class, 'qrImage'])
        ->middleware('signed')
        ->name('registration.qr');
    Route::get('/payment-qr-image', [SettingsController::class, 'paymentQrImage'])->name('payment.qr-image');
    Route::get('/ticket-allocation-payment/{reference}', [PublicTicketPaymentController::class, 'showAllocation'])->name('ticket.allocation.payment');
    Route::post('/ticket-allocation-payment/{reference}', [PublicTicketPaymentController::class, 'submitAllocationProof'])->name('ticket.allocation.payment.submit');
};

$registerPortalRoutes = static function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:portal-login')
            ->name('login.store');
    });

    Route::middleware(['auth', 'active'])->group(function (): void {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::middleware('role:admin,council,scanner')->group(function (): void {
            Route::get('/', fn (Request $request) => redirect()->to($request->user()->dashboardRoute()))->name('dashboard');
        });

        Route::middleware('role:admin,council')->group(function (): void {
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
            Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
            Route::get('/clubs', [ClubController::class, 'index'])->name('clubs');
            Route::put('/clubs/{club}', [ClubController::class, 'update'])->name('clubs.update');
            Route::patch('/clubs/{club}/status', [ClubController::class, 'toggleStatus'])->name('clubs.status');
            Route::delete('/clubs/{club}', [ClubController::class, 'destroy'])->name('clubs.destroy');
            Route::get('/tickets', [TicketController::class, 'index'])->name('tickets');
            Route::get('/tickets/council-allocations/{allocation}/proof', [TicketController::class, 'allocationProof'])->name('tickets.allocations.proof');
        });

        Route::middleware('role:admin,scanner')->group(function (): void {
            Route::get('/scanner', [AttendanceScannerController::class, 'index'])->name('scanner');
            Route::post('/scanner/verify', [AttendanceScannerController::class, 'verify'])->name('scanner.verify');
            Route::post('/scanner/check-in', [AttendanceScannerController::class, 'checkIn'])->name('scanner.check-in');
        });

        Route::middleware('role:admin')->group(function (): void {
            Route::get('/scanner/main-venue', [AttendanceScannerController::class, 'mainVenue'])->name('scanner.main-venue');
            Route::post('/clubs', [ClubController::class, 'store'])->name('clubs.store');
            Route::post('/tickets/council-allocations', [TicketController::class, 'storeAllocation'])->name('tickets.allocations.store');
            Route::post('/tickets/council-allocations/{allocation}/approve', [TicketController::class, 'approveAllocationPayment'])->name('tickets.allocations.approve');
            Route::post('/tickets/council-allocations/{allocation}/reject', [TicketController::class, 'rejectAllocationPayment'])->name('tickets.allocations.reject');
            Route::get('/participants', [ParticipantController::class, 'index'])->name('participants');
            Route::get('/participants/verification', [ParticipantController::class, 'verification'])->name('participants.verification');
            Route::patch('/participants/{participant}/payment-status', [ParticipantController::class, 'updatePaymentStatus'])->name('participants.payment-status');
            Route::post('/participants/{participant}/resend-email', [ParticipantController::class, 'resendEmail'])->name('participants.resend-email');
            Route::put('/participants/{participant}', [ParticipantController::class, 'update'])->name('participants.update');
            Route::get('/participants/{participant}/payment-proof', [ParticipantController::class, 'paymentProof'])->name('participants.payment-proof');
            Route::get('/activities', [ActivityController::class, 'index'])->name('activities');
            Route::post('/activities', [ActivityController::class, 'store'])->name('activities.store');
            Route::put('/activities/{activity}', [ActivityController::class, 'update'])->name('activities.update');
            Route::patch('/activities/{activity}/status', [ActivityController::class, 'toggleStatus'])->name('activities.status');
            Route::delete('/activities/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');
            Route::get('/activities/{activity}/attendance', [ActivityController::class, 'attendance'])->name('activities.attendance');
            Route::get('/reports', [ReportController::class, 'index'])->name('reports');
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
            Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
            Route::put('/settings/users/{user}', [SettingsController::class, 'updateUser'])->name('settings.users.update');
            Route::patch('/settings/users/{user}/status', [SettingsController::class, 'toggleUserStatus'])->name('settings.users.status');
            Route::put('/settings/pricing', [SettingsController::class, 'updatePricing'])->name('settings.pricing.update');
            Route::put('/settings/legal', [SettingsController::class, 'updateLegal'])->name('settings.legal.update');
            Route::put('/settings/event-details', [SettingsController::class, 'updateEventDetails'])->name('settings.event.update');
            Route::post('/settings/bank-accounts', [SettingsController::class, 'storeBankAccount'])->name('settings.bank-accounts.store');
            Route::put('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'updateBankAccount'])->name('settings.bank-accounts.update');
            Route::delete('/settings/bank-accounts/{bankAccount}', [SettingsController::class, 'destroyBankAccount'])->name('settings.bank-accounts.destroy');
            Route::post('/settings/payment-qr', [SettingsController::class, 'uploadPaymentQr'])->name('settings.payment-qr.upload');
        });
    });
};

$portalGroup = Route::middleware('portal.noindex')->name('portal.');

if (filled($portalDomain)) {
    $portalGroup = $portalGroup->domain($portalDomain);
}

if ($portalPrefix !== '') {
    $portalGroup = $portalGroup->prefix($portalPrefix);
}

$portalGroup->group($registerPortalRoutes);

if (filled($portalDomain) && filled($publicDomain)) {
    Route::domain($publicDomain)->group($registerPublicRoutes);

    if (app()->environment('local') && $publicDomain === 'localhost') {
        Route::domain('127.0.0.1')->any('/{any?}', function (Request $request) {
            $port = $request->getPort();
            $portSuffix = ($port && ! in_array($port, [80, 443], true)) ? ':'.$port : '';
            $target = $request->getScheme().'://localhost'.$portSuffix.$request->getRequestUri();

            return redirect()->away($target);
        })->where('any', '.*');
    }
} else {
    $registerPublicRoutes();
}
