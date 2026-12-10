<?php
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\ContactBienController;
use Illuminate\Support\Facades\Route;



Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/biens', [CatalogueController::class, 'index'])->name('catalogue.index');
    Route::get('/biens/{bien:slug}', [CatalogueController::class, 'show'])->name('catalogue.show');
    Route::post('/biens/{bien:slug}/visite', [ContactBienController::class, 'visite'])
    ->middleware('throttle:5,10')->name('catalogue.visite');
});
require __DIR__.'/proprietaire.php';
require __DIR__.'/logement.php';
require __DIR__.'/site.php';
require __DIR__.'/candidatures.php';
require __DIR__.'/administration.php';
require __DIR__.'/paiements.php';
require __DIR__.'/settings.php';
