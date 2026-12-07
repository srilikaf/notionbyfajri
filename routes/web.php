<?php

use App\Http\Controllers\ImageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CalendarController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('pages.index')
        : view('welcome');
});

Route::get('/dashboard', function () {
    return redirect()->route('pages.index');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/search', [PageController::class, 'search'])->name('pages.search');
    Route::get('/trash', [PageController::class, 'trash'])->name('pages.trash');
    Route::patch('/trash/{id}', [PageController::class, 'restore'])->name('pages.restore');
    Route::delete('/trash/{id}', [PageController::class, 'forceDelete'])->name('pages.forceDelete');
    Route::patch('/pages/{page}/favorite', [PageController::class, 'favorite'])->name('pages.favorite');
    Route::post('/pages/{page}/cover', [PageController::class, 'updateCover'])->name('pages.cover');
    Route::delete('/pages/{page}/cover', [PageController::class, 'destroyCover'])->name('pages.cover.destroy');
    Route::post('/pages/{page}/image', [ImageController::class, 'store'])->name('pages.image');

    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::put('/calendar/{event}', [CalendarController::class, 'update'])->name('calendar.update');
    Route::delete('/calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    Route::resource('pages', PageController::class)->except(['create', 'edit']);
});

require __DIR__.'/auth.php';