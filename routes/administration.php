<?php

use App\Http\Controllers\Administration\AnnonceModerationController;
use App\Http\Controllers\Administration\UtilisateurController;
use App\Models\Annonce;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
| Administration. Protégée DEUX fois :
|  1) middleware "can:moderer" (permission annonces.moderer) ;
|  2) Gate::authorize() dans chaque action du contrôleur.
| Sans permission : 404 (l'espace n'existe pas pour les autres utilisateurs).
*/
Route::middleware(['auth', 'verified', 'throttle:120,1', 'can:moderer,' . Annonce::class])
    ->prefix('administration')
    ->name('administration.')
    ->group(function () {
        Route::get('annonces', [AnnonceModerationController::class, 'index'])->name('annonces.index');
        Route::get('annonces/{annonce}', [AnnonceModerationController::class, 'show'])
            ->whereNumber('annonce')->name('annonces.show');

        Route::post('annonces/{annonce}/approuver', [AnnonceModerationController::class, 'approuver'])
            ->whereNumber('annonce')->name('annonces.approuver');
        Route::post('annonces/{annonce}/refuser', [AnnonceModerationController::class, 'refuser'])
            ->whereNumber('annonce')->name('annonces.refuser');
        Route::post('annonces/{annonce}/suspendre', [AnnonceModerationController::class, 'suspendre'])
            ->whereNumber('annonce')->name('annonces.suspendre');
        Route::post('annonces/{annonce}/reactiver', [AnnonceModerationController::class, 'reactiver'])
            ->whereNumber('annonce')->name('annonces.reactiver');
    });

/*
| Gestion des comptes : permissions « utilisateurs.gerer » (liste, statut, demandes)
| et « roles.attribuer » (rôles), vérifiées à nouveau par la UserPolicy dans le contrôleur.
*/
Route::middleware(['auth', 'verified', 'throttle:120,1', 'can:viewAny,' . User::class])
    ->prefix('administration')
    ->name('administration.')
    ->group(function () {
        Route::get('utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs.index');
        Route::post('utilisateurs/{utilisateur}/valider-proprietaire', [UtilisateurController::class, 'validerProprietaire'])
            ->whereNumber('utilisateur')->name('utilisateurs.valider');
        Route::post('utilisateurs/{utilisateur}/refuser-proprietaire', [UtilisateurController::class, 'refuserProprietaire'])
            ->whereNumber('utilisateur')->name('utilisateurs.refuser');
        Route::post('utilisateurs/{utilisateur}/suspendre', [UtilisateurController::class, 'suspendre'])
            ->whereNumber('utilisateur')->name('utilisateurs.suspendre');
        Route::post('utilisateurs/{utilisateur}/reactiver', [UtilisateurController::class, 'reactiver'])
            ->whereNumber('utilisateur')->name('utilisateurs.reactiver');
        Route::put('utilisateurs/{utilisateur}/roles', [UtilisateurController::class, 'roles'])
            ->whereNumber('utilisateur')->name('utilisateurs.roles');
    });
