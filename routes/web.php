<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkSessionController;
use App\Http\Middleware\IsAdmin;
use App\Http\Middleware\IsManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $applications = auth()->user()->applications()->latest()->get();

    return view('dashboard', compact('applications'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    if (config('features.profile_settings')) {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    }

    Route::get('/application/create', [ApplicationController::class, 'create'])->name('application.create');
    Route::post('/application', [ApplicationController::class, 'store'])->name('application.store');
    Route::get('/application/{application}', [ApplicationController::class, 'show'])->name('application.show');
    Route::post('/application/{application}/message', [ApplicationController::class, 'sendMessage'])->name('application.message');
    Route::post('/application/{application}/mark-as-read', [ApplicationController::class, 'markAsRead'])->name('application.mark-as-read');
    Route::get('/application/{application}/unread-count', [ApplicationController::class, 'getUnreadCount']);
    Route::get('/application/{application}/messages', [ApplicationController::class, 'getMessages']);

    Route::middleware([IsManager::class])->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
        Route::patch('/application/{application}', [ApplicationController::class, 'update'])->name('application.update');
        Route::post('/application/{application}/export-sheet', [ApplicationController::class, 'exportToSheet'])->name('application.export-sheet');

        Route::post('/application/{application}/work-session/start', [WorkSessionController::class, 'start'])->name('work-session.start');
        Route::post('/application/{application}/work-session/pause', [WorkSessionController::class, 'pause'])->name('work-session.pause');
        Route::post('/application/{application}/work-session/ping', [WorkSessionController::class, 'ping'])->name('work-session.ping');
        Route::get('/manager/board', [WorkSessionController::class, 'board'])->name('manager.board');
    });

    Route::prefix('admin')->middleware([IsAdmin::class])->group(function () {
        Route::get('/panel', [AdminUserController::class, 'dashboard'])->name('admin.panel');
        Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('admin.users.store');
        Route::patch('/users/{user}/manager', [AdminUserController::class, 'updateManager'])->name('admin.users.manager');
        Route::patch('/users/{user}/password', [AdminUserController::class, 'updatePassword'])->name('admin.users.password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');
    });
});

require __DIR__.'/auth.php';
