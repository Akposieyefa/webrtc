<?php

use App\Http\Controllers\MeetingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MeetingController::class, 'index'])->name('home');

Route::prefix('meetings/{room}')->where(['room' => '[A-Za-z0-9][A-Za-z0-9_-]{0,63}'])->group(function (): void {
    Route::post('/join', [MeetingController::class, 'join'])->name('meetings.join');
    Route::get('/poll', [MeetingController::class, 'poll'])->name('meetings.poll');
    Route::post('/signals', [MeetingController::class, 'signal'])->name('meetings.signals.store');
    Route::delete('/leave', [MeetingController::class, 'leave'])->name('meetings.leave');
});
