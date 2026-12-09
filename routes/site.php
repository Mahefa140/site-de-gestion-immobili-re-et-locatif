<?php

use App\Http\Controllers\AccueilController;
use App\Http\Controllers\DemandeProprietaireController;
use App\Http\Controllers\FavoriController;
use Illuminate\Support\Facades\Route;

// Page d'accueil publique
Route::get('/', AccueilController::class)->middleware('throttle:60,1')->name('home');

// Favoris : réservés aux utilisateurs connectés (liste strictement personnelle)
Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/devenir-proprietaire', [DemandeProprietaireController::class, 'create'])->name('proprietaire.demande');
    Route::post('/devenir-proprietaire', [DemandeProprietaireController::class, 'store'])
        ->middleware('throttle:5,60')->name('proprietaire.demande.store');

    Route::get('/favoris', [FavoriController::class, 'index'])->name('favoris.index');
    Route::put('/favoris/{bien:slug}', [FavoriController::class, 'ajouter'])->name('favoris.ajouter');
    Route::delete('/favoris/{bien:slug}', [FavoriController::class, 'retirer'])->name('favoris.retirer');
});
