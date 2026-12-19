<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OdpController;
use App\Http\Controllers\TopologyController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/password/change', [AuthController::class, 'showChange'])->name('password.change');
    Route::post('/password/change', [AuthController::class, 'change'])->name('password.update');

    Route::group([], function () {
        // Semua role
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/topology', TopologyController::class)->name('topology');
        Route::get('/odp', [OdpController::class, 'index'])->name('odp.index');
        Route::get('/odp/{odp}', [OdpController::class, 'show'])->whereNumber('odp')->name('odp.show');
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('/export/xlsx', [BackupController::class, 'xlsx'])->name('export.xlsx');

        // Izin: odp
        Route::middleware('can:odp')->group(function () {
            Route::post('/odp', [OdpController::class, 'store'])->name('odp.store');
            Route::post('/odp/reorder', [OdpController::class, 'reorder'])->name('odp.reorder');
            Route::post('/odp/{odp}/reorder', [OdpController::class, 'move'])->name('odp.move');
            Route::put('/odp/{odp}', [OdpController::class, 'update'])->name('odp.update');
            Route::delete('/odp/{odp}', [OdpController::class, 'destroy'])->name('odp.destroy');
        });

        // Izin: cust
        Route::middleware('can:cust')->group(function () {
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        });

        // Recycle bin: restore dicek per tipe di controller; sisanya super
        Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])
            ->where('type', 'odp|customer')->whereNumber('id')->name('trash.restore');

        // Super Admin
        Route::middleware('can:super')->group(function () {
            Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
            Route::delete('/trash/{type}/{id}', [TrashController::class, 'destroy'])
                ->where('type', 'odp|customer')->whereNumber('id')->name('trash.destroy');
            Route::delete('/trash', [TrashController::class, 'empty'])->name('trash.empty');

            Route::get('/export/json', [BackupController::class, 'json'])->name('export.json');
            Route::post('/import', [BackupController::class, 'import'])->name('import');

            Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
            Route::delete('/logs', [ActivityLogController::class, 'clear'])->name('logs.clear');

            Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
            Route::resource('areas', AreaController::class)->only(['store', 'update', 'destroy']);
        });
    });
});
