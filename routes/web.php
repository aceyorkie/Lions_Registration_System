<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::get('/ticket-payment/{reference}', fn (string $reference) => view('ticket-payment', ['reference' => $reference]))->name('ticket.payment');

Route::prefix('portal')->name('portal.')->group(function () {
    Route::view('/login', 'portal.login')->name('login');
    Route::view('/', 'portal.dashboard')->name('dashboard');
    Route::view('/scanner', 'portal.scanner')->name('scanner');
    Route::view('/participants', 'portal.participants')->name('participants');
    Route::view('/activities', 'portal.activities')->name('activities');
    Route::get('/activities/{activity}/attendance', fn (string $activity) => view('portal.activity-attendance', ['activityId' => $activity]))->name('activities.attendance');
    Route::view('/clubs', 'portal.clubs')->name('clubs');
    Route::view('/reports', 'portal.reports')->name('reports');
    Route::view('/tickets', 'portal.tickets')->name('tickets');
    Route::view('/settings', 'portal.settings')->name('settings');
});
