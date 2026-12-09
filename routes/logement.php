<?php

use App\Http\Controllers\LogementController;
use Illuminate\Support\Facades\Route;

// Espace locataire : lecture seule de SES contrats. Les droits fins sont dans la Policy.
Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/mon-logement', [LogementController::class, 'index'])->name('logement.index');
    Route::get('/mon-logement/{contrat}', [LogementController::class, 'show'])
        ->whereNumber('contrat')->name('logement.show');
});
