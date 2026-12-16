<?php

use App\Http\Controllers\AccessRequestController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\PageApiController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('home');

// Public: ask for access (replaces sign-up) and accept an admin's invite.
Route::middleware('guest')->group(function () {
    Route::get('/request-access', [AccessRequestController::class, 'create'])->name('access-request.create');
    Route::post('/request-access', [AccessRequestController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('access-request.store');

    Route::get('/invitation/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('/invitation', [InvitationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('invitation.store');
});

// Admins: manage users and roles.
Route::middleware(['auth', 'can:manage-users'])->prefix('admin/users')->name('admin.users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/create', [UserController::class, 'create'])->name('create');
    Route::post('/', [UserController::class, 'store'])->name('store');
    Route::patch('/{user}', [UserController::class, 'update'])->name('update');
    Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    Route::post('/{user}/invite', [UserController::class, 'resendInvite'])->name('invite');
});

// Page access is checked by App\Policies\PagePolicy: editors only their own, admins any.
Route::middleware(['auth'])->name('pages.')->group(function () {
    Route::get('/create', [PageController::class, 'create'])->name('create');
    Route::get('/all-pages', [PageController::class, 'all'])->middleware('can:view-all-pages')->name('all');
    Route::get('/{page}/edit', [PageController::class, 'edit'])->middleware('can:update,page')->name('edit');
    Route::delete('/{page}', [PageController::class, 'destroy'])->middleware('can:delete,page')->name('destroy');
});

Route::middleware(['auth'])->prefix('api/pages')->group(function () {
    Route::post('/', [PageApiController::class, 'store']);
    Route::put('/{page}', [PageApiController::class, 'update'])->middleware('can:update,page');
    Route::get('/{page}', [PageApiController::class, 'show'])->middleware('can:view,page');
});

require __DIR__.'/settings.php';
