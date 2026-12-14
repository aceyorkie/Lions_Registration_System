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
use App\Http\Controllers\Portal\TicketController;
use App\Http\Controllers\PublicTicketPaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::post('/register', [ParticipantRegistrationController::class, 'store'])->name('registration.store');
Route::get('/registration-qr/{participant}', [ParticipantRegistrationController::class, 'qrImage'])
    ->middleware('signed')
    ->name('registration.qr');
Route::get('/ticket-payment/{reference}', [PublicTicketPaymentController::class, 'show'])->name('ticket.payment');
Route::get('/ticket-payment/{reference}/pdf', [PublicTicketPaymentController::class, 'downloadPdf'])->name('ticket.payment.pdf');
Route::post('/ticket-payment/{reference}', [PublicTicketPaymentController::class, 'submitProof'])->name('ticket.payment.submit');

Route::prefix('portal')->name('portal.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('/login', [AuthenticatedSessionController::class, 'store'])
            ->middleware('throttle:portal-login')
            ->name('login.store');
    });

    Route::middleware(['auth', 'active'])->group(function () {
        Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::middleware('role:admin,council')->group(function () {
            Route::get('/', fn (Request $request) => redirect()->to($request->user()->dashboardRoute()))->name('dashboard');
            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
            Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
            Route::get('/clubs', [ClubController::class, 'index'])->name('clubs');
            Route::post('/clubs', [ClubController::class, 'store'])->name('clubs.store');
            Route::put('/clubs/{club}', [ClubController::class, 'update'])->name('clubs.update');
            Route::patch('/clubs/{club}/status', [ClubController::class, 'toggleStatus'])->name('clubs.status');
            Route::delete('/clubs/{club}', [ClubController::class, 'destroy'])->name('clubs.destroy');
            Route::get('/tickets', [TicketController::class, 'index'])->name('tickets');
            Route::post('/tickets/assignments', [TicketController::class, 'storeAssignment'])->name('tickets.assignments.store');
            Route::post('/tickets/assignments/{assignment}/approve', [TicketController::class, 'approvePayment'])->name('tickets.assignments.approve');
            Route::post('/tickets/assignments/{assignment}/reject', [TicketController::class, 'rejectPayment'])->name('tickets.assignments.reject');
            Route::post('/tickets/assignments/{assignment}/physical-distributions', [TicketController::class, 'storePhysicalDistribution'])->name('tickets.assignments.physical');
            Route::post('/tickets/assignments/{assignment}/resend-email', [TicketController::class, 'resendEmail'])->name('tickets.assignments.resend-email');
            Route::post('/tickets/assignments/{assignment}/cancel', [TicketController::class, 'cancelAssignment'])->name('tickets.assignments.cancel');
            Route::get('/tickets/assignments/{assignment}/proof', [TicketController::class, 'paymentProof'])->name('tickets.assignments.proof');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/tickets/council-allocations', [TicketController::class, 'storeAllocation'])->name('tickets.allocations.store');
            Route::patch('/tickets/council-allocations/{allocation}/approval', [TicketController::class, 'toggleAllocationApproval'])->name('tickets.allocations.approval');
            Route::get('/scanner', [AttendanceScannerController::class, 'index'])->name('scanner');
            Route::post('/scanner/verify', [AttendanceScannerController::class, 'verify'])->name('scanner.verify');
            Route::post('/scanner/check-in', [AttendanceScannerController::class, 'checkIn'])->name('scanner.check-in');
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
            Route::view('/settings', 'portal.settings')->name('settings');
        });
    });
});
