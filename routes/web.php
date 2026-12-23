<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BomController;
use App\Http\Controllers\PlantController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\IwsLedgerController;

Route::get('/', [SsoController::class, 'redirect'])->name('login');
Route::get('/auth/microsoft', [SsoController::class, 'redirect'])->name('auth.azure');
Route::get('/auth/azure/callback', [SsoController::class, 'callback'])->name('auth.azure.callback');
// Retain the old callback URL as a state-checked SSO callback only.
Route::get('/auth/login', [SsoController::class, 'callback']);
Route::view('/auth/contact-admin', 'auth.contact-admin')->name('auth.contact-admin');

Route::middleware(['auth', 'account.ready', 'plant'])->group(function () {
    Route::post('/logout', [SsoController::class, 'logout'])->name('logout');
    Route::post('/plant', [PlantController::class, 'select'])->name('plant.select');
    Route::get('/profile/avatar', [SsoController::class, 'avatar'])->name('profile.avatar');
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/home/data', [HomeController::class, 'getData'])->name('home.data');
    Route::get('/bom-flow', [HomeController::class, 'bomFlow'])->name('bom-flow');
    Route::get('/bom-flow/monitoring', [HomeController::class, 'bomFlowMonitoring'])->name('bom-flow.monitoring');
    Route::get('/monitoring', [HomeController::class, 'monitoring'])->name('monitoring');
    Route::get('/iws', [IwsLedgerController::class, 'index'])->name('iws.index');
    Route::get('/iws/monitoring', [IwsLedgerController::class, 'index'])->name('iws.monitoring');
    Route::get('/iws/stock', [IwsLedgerController::class, 'stock'])->name('iws.stock');

    Route::middleware('admin')->group(function () {
        Route::get('/user', [AccountController::class, 'index'])->name('users.index');
        Route::patch('/user/{user}', [AccountController::class, 'update'])->name('users.update');
        Route::get('/bom', [BomController::class, 'index'])->name('bom.index');
        Route::get('/iws/bom', [IwsLedgerController::class, 'bom'])->name('iws.bom');
        Route::post('/iws/bom', [IwsLedgerController::class, 'storeBom'])->name('iws.bom.store');
        Route::post('/bom/store', [BomController::class, 'store'])->name('bom.store');
        Route::get('/bom/export', [BomController::class, 'export'])->name('bom.export');
        Route::get('/bom/template', [BomController::class, 'template'])->name('bom.template');
        Route::post('/bom/upload', [BomController::class, 'upload'])->name('bom.upload');
        Route::get('/api', [BomController::class, 'saveApiData']);
        Route::get('/data', [BomController::class, 'data']);
        Route::get('/L302', [BomController::class, 'L302']);
        Route::get('/L305', [BomController::class, 'L305']);
        Route::get('/L310', [BomController::class, 'L310']);
        Route::get('/L306', [BomController::class, 'L306']);
    });
});
