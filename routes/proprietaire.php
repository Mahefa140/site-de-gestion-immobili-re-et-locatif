<?php

use App\Http\Controllers\Proprietaire\AnnonceController;
use App\Http\Controllers\Proprietaire\BienController;
use App\Http\Controllers\Proprietaire\CandidatureController;
use App\Http\Controllers\Proprietaire\ContratController;
use App\Http\Controllers\Proprietaire\PaiementController;
use App\Http\Controllers\Proprietaire\PhotoBienController;
use App\Http\Controllers\Proprietaire\VisiteController;
use App\Models\Bien;
use App\Models\Candidature;
use App\Models\ContratLocation;
use App\Models\Paiement;
use App\Models\Visite;
use Illuminate\Support\Facades\Route;

/*
| Espace propriétaire. Chaque route est protégée DEUX fois :
|  1) ici, par le middleware "can" (la Policy dit si l'utilisateur peut utiliser cette fonction) ;
|  2) dans le contrôleur, par Gate::authorize() sur le bien visé (il doit lui appartenir).
*/
Route::middleware(['auth', 'verified', 'throttle:120,1'])
    ->prefix('espace-proprietaire')
    ->name('proprietaire.')
    ->group(function () {
        Route::get('biens', [BienController::class, 'index'])
            ->middleware('can:viewAny,' . Bien::class)->name('biens.index');

        Route::get('biens/creer', [BienController::class, 'create'])
            ->middleware('can:create,' . Bien::class)->name('biens.create');

        Route::post('biens', [BienController::class, 'store'])
            ->middleware('can:create,' . Bien::class)->name('biens.store');

        Route::get('biens/{bien}/modifier', [BienController::class, 'edit'])->name('biens.edit');
        Route::put('biens/{bien}', [BienController::class, 'update'])->name('biens.update');
        Route::delete('biens/{bien}', [BienController::class, 'destroy'])->name('biens.destroy');

        Route::post('biens/{bien}/photos', [PhotoBienController::class, 'store'])->name('biens.photos.store');
        Route::delete('biens/{bien}/photos/{photo}', [PhotoBienController::class, 'destroy'])
            ->whereNumber('photo')->name('biens.photos.destroy');
        Route::patch('biens/{bien}/photos/{photo}/principale', [PhotoBienController::class, 'principale'])
            ->whereNumber('photo')->name('biens.photos.principale');

        Route::post('biens/{bien}/annonce/soumettre', [AnnonceController::class, 'soumettre'])
            ->name('biens.annonce.soumettre');

        // Demandes de visite
        Route::get('visites', [VisiteController::class, 'index'])
            ->middleware('can:viewAny,' . Visite::class)->name('visites.index');
        Route::post('visites/{visite}/confirmer', [VisiteController::class, 'confirmer'])
            ->whereNumber('visite')->name('visites.confirmer');
        Route::post('visites/{visite}/refuser', [VisiteController::class, 'refuser'])
            ->whereNumber('visite')->name('visites.refuser');
        Route::post('visites/{visite}/terminer', [VisiteController::class, 'terminer'])
            ->whereNumber('visite')->name('visites.terminer');
        Route::post('visites/{visite}/annuler', [VisiteController::class, 'annuler'])
            ->whereNumber('visite')->name('visites.annuler');

        // Candidatures
        Route::get('candidatures', [CandidatureController::class, 'index'])
            ->middleware('can:viewAny,' . Candidature::class)->name('candidatures.index');
        Route::get('candidatures/{candidature}', [CandidatureController::class, 'show'])
            ->whereNumber('candidature')->name('candidatures.show');
        Route::post('candidatures/{candidature}/demander-infos', [CandidatureController::class, 'demanderInfos'])
            ->whereNumber('candidature')->name('candidatures.demander-infos');
        Route::post('candidatures/{candidature}/accepter', [CandidatureController::class, 'accepter'])
            ->whereNumber('candidature')->name('candidatures.accepter');
        Route::post('candidatures/{candidature}/refuser', [CandidatureController::class, 'refuser'])
            ->whereNumber('candidature')->name('candidatures.refuser');

        // Contrats de location
        Route::get('candidatures/{candidature}/contrat/creer', [ContratController::class, 'create'])
            ->whereNumber('candidature')->name('contrats.create');
        Route::post('candidatures/{candidature}/contrat', [ContratController::class, 'store'])
            ->whereNumber('candidature')->name('contrats.store');

        Route::get('contrats', [ContratController::class, 'index'])
            ->middleware('can:viewAny,' . ContratLocation::class)->name('contrats.index');
        Route::get('contrats/{contrat}', [ContratController::class, 'show'])
            ->whereNumber('contrat')->name('contrats.show');
        Route::get('contrats/{contrat}/modifier', [ContratController::class, 'edit'])
            ->whereNumber('contrat')->name('contrats.edit');
        Route::put('contrats/{contrat}', [ContratController::class, 'update'])
            ->whereNumber('contrat')->name('contrats.update');
        Route::post('contrats/{contrat}/activer', [ContratController::class, 'activer'])
            ->whereNumber('contrat')->name('contrats.activer');
        Route::post('contrats/{contrat}/preavis', [ContratController::class, 'preavis'])
            ->whereNumber('contrat')->name('contrats.preavis');
        Route::post('contrats/{contrat}/resilier', [ContratController::class, 'resilier'])
            ->whereNumber('contrat')->name('contrats.resilier');
        Route::post('contrats/{contrat}/annuler', [ContratController::class, 'annuler'])
            ->whereNumber('contrat')->name('contrats.annuler');

        // Paiements
        Route::get('paiements', [PaiementController::class, 'index'])
            ->middleware('can:viewAny,' . Paiement::class)->name('paiements.index');
        Route::get('paiements/{paiement}', [PaiementController::class, 'show'])
            ->whereNumber('paiement')->name('paiements.show');
        Route::post('paiements/{paiement}/valider', [PaiementController::class, 'valider'])
            ->whereNumber('paiement')->name('paiements.valider');
        Route::post('paiements/{paiement}/rejeter', [PaiementController::class, 'rejeter'])
            ->whereNumber('paiement')->name('paiements.rejeter');
        Route::post('contrats/{contrat}/paiements', [PaiementController::class, 'enregistrer'])
            ->whereNumber('contrat')->name('contrats.paiements.store');
    });
