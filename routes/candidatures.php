<?php

use App\Http\Controllers\CandidatureController;
use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

/*
| Candidatures (côté candidat) et téléchargement des documents privés.
| Utilisateur connecté et vérifié obligatoire ; les droits fins sont dans les Policies.
*/
Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/biens/{bien:slug}/candidature', [CandidatureController::class, 'create'])->name('candidatures.create');
    Route::post('/biens/{bien:slug}/candidature', [CandidatureController::class, 'store'])
        ->middleware('throttle:10,60')->name('candidatures.store');

    Route::get('/mes-candidatures', [CandidatureController::class, 'index'])->name('candidatures.index');
    Route::get('/mes-candidatures/{candidature}', [CandidatureController::class, 'show'])
        ->whereNumber('candidature')->name('candidatures.show');
    Route::post('/mes-candidatures/{candidature}/completer', [CandidatureController::class, 'completer'])
        ->whereNumber('candidature')->name('candidatures.completer');
    Route::post('/mes-candidatures/{candidature}/retirer', [CandidatureController::class, 'retirer'])
        ->whereNumber('candidature')->name('candidatures.retirer');

    Route::get('/documents/{document}', [DocumentController::class, 'telecharger'])
        ->whereNumber('document')->name('documents.telecharger');
});
