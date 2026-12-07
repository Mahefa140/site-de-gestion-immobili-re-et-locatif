<?php
use App\Http\Controllers\CatalogueController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/biens', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/biens/{bien:slug}', [CatalogueController::class, 'show'])->name('catalogue.show');
});
require __DIR__.'/settings.php';
