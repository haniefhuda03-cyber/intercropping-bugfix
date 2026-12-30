<?php

use App\Http\Controllers\HistoriController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\MonitorEventsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::get('/devices', [MonitorController::class, 'search']);
    Route::get('/sensors', [HistoriController::class, 'index']);
    Route::get('/sensors/latest', [HistoriController::class, 'latest']);
    Route::get('/sensors/events', MonitorEventsController::class);
    Route::get('/mqtt/status', [HistoriController::class, 'status']);
});
