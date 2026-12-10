<?php

use App\Http\Controllers\PaiementController;
use App\Http\Controllers\QuittanceController;
use Illuminate\Support\Facades\Route;

/*
| Paiements côté locataire, justificatifs et quittances.
| Connexion + e-mail vérifié obligatoires ; les droits fins sont dans les Policies.
*/
Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::post('/mon-logement/echeances/{echeance}/paiement', [PaiementController::class, 'store'])
        ->whereNumber('echeance')->middleware('throttle:10,10')->name('paiements.store');

    Route::get('/paiements/{paiement}/justificatif', [PaiementController::class, 'justificatif'])
        ->whereNumber('paiement')->name('paiements.justificatif');

    Route::get('/quittances/{quittance}', [QuittanceController::class, 'show'])
        ->whereNumber('quittance')->name('quittances.show');
});
