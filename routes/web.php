<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AgentController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\PrinterPageController;
use App\Http\Controllers\Web\TeknisiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Beranda: teknisi langsung ke daftar printer yang perlu ditangani, role lain ke ringkasan.
Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect()->route('login');
    }

    return redirect()->route($user->isTeknisi() ? 'printers.attention' : 'dashboard');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/password', [AccountController::class, 'editPassword'])->name('account.password.edit');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('manage');
        Route::get('/users', [AdminController::class, 'users'])->name('users.index');
        Route::get('/users/create', [AdminController::class, 'createUser'])->name('users.create');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::get('/users/{user}/edit', [AdminController::class, 'editUser'])->name('users.edit');
        Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
        Route::get('/sites', [AdminController::class, 'sites'])->name('sites.index');
        Route::get('/sites/create', [AdminController::class, 'createSite'])->name('sites.create');
        Route::get('/sites/{site}', [AdminController::class, 'editSite'])->whereNumber('site')->name('sites.edit');
        Route::post('/sites', [AdminController::class, 'storeSite'])->name('sites.store');
        Route::get('/agents', [AgentController::class, 'index'])->name('agents.index');
        Route::post('/agents/{agentEnrollment}/approve', [AgentController::class, 'approve'])->whereNumber('agentEnrollment')->name('agents.approve');
        Route::post('/agents/{agentEnrollment}/reject', [AgentController::class, 'reject'])->whereNumber('agentEnrollment')->name('agents.reject');
        Route::put('/agents/{agentEnrollment}/site', [AgentController::class, 'move'])->whereNumber('agentEnrollment')->name('agents.move');
        Route::delete('/agents/{agentEnrollment}', [AgentController::class, 'destroy'])->whereNumber('agentEnrollment')->name('agents.destroy');
        Route::put('/sites/{site}', [AdminController::class, 'updateSite'])->name('sites.update');
        Route::delete('/sites/{site}', [AdminController::class, 'destroySite'])->name('sites.destroy');
    });

    // Khusus teknisi: dashboard dan menu kerjanya (Profil, Site, Laporan). Printer memakai halaman printers.* yang sudah ada.
    Route::middleware('role:teknisi')->prefix('teknisi')->name('teknisi.')->group(function () {
        Route::get('/', [TeknisiController::class, 'dashboard'])->name('dashboard');
        Route::get('/profil', [TeknisiController::class, 'profile'])->name('profile');
        Route::get('/sites', [TeknisiController::class, 'sites'])->name('sites');
        Route::get('/laporan', [TeknisiController::class, 'reports'])->name('reports');
    });

    // Admin & teknisi
    Route::middleware('role:admin,teknisi')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/printers', [PrinterPageController::class, 'index'])->name('printers.index');
        Route::get('/printers/attention', [PrinterPageController::class, 'attention'])->name('printers.attention');
        Route::get('/printers/export', [PrinterPageController::class, 'export'])->name('printers.export');
        Route::get('/printers/{printer}/usage/export', [PrinterPageController::class, 'exportUsage'])->name('printers.usage.export');
        Route::get('/printers/{printer}/billing', [PrinterPageController::class, 'billing'])->name('printers.billing');
        Route::get('/printers/{printer}', [PrinterPageController::class, 'show'])->name('printers.show');
    });

    // Khusus admin
    Route::delete('/printers/{printer}', [PrinterPageController::class, 'destroy'])
        ->middleware('role:admin')
        ->name('printers.destroy');
});
