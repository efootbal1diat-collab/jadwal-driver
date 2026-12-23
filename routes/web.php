<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ScheduleAdminController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ScheduleController::class, 'index'])->name('home');
Route::get('/feed/schedules', [ScheduleController::class, 'feed'])->name('schedules.feed');
Route::get('/media/jadwal/{schedule}', [ScheduleController::class, 'image'])->name('schedules.image');

Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [ScheduleAdminController::class, 'index'])->name('index');
    Route::post('/schedules', [ScheduleAdminController::class, 'store'])->name('schedules.store');
    Route::delete('/schedules/{schedule}', [ScheduleAdminController::class, 'destroy'])->name('schedules.destroy');
    Route::get('/account', [AuthController::class, 'editAccount'])->name('account');
    Route::put('/account', [AuthController::class, 'updateAccount'])->name('account.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
