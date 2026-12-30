<?php

use App\Http\Controllers\DeviceAdminController;
use App\Http\Controllers\HistoriController;
use App\Http\Controllers\MonitorController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');
Route::redirect('/masuk', '/login');
Route::redirect('/lupa', '/forgot-password');
Route::redirect('/daftar', '/register');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('verified')->group(function () {
        Route::get('/dashboard', MonitorController::class)->name('dashboard');
        Route::get('/tabelhistori', MonitorController::class)->name('tabelhistori');
        Route::get('/status-siram', MonitorController::class)->name('statussiram');
        Route::get('/export-histori/{jumlah?}', [HistoriController::class, 'export'])
            ->middleware('throttle:5,1,exports')->name('export.histori');
        Route::get('/relay-status', [HistoriController::class, 'latest']);

        Route::middleware('can:manage-devices')->prefix('admin')->controller(DeviceAdminController::class)
            ->group(function () {
                Route::get('/', 'index')->name('admin');
                Route::post('/devices', 'store')->name('devices.store');
                Route::match(['put', 'delete'], '/devices/{device}/users/{member}', 'access')->name('devices.access');
            });
    });
});

require __DIR__.'/auth.php';
