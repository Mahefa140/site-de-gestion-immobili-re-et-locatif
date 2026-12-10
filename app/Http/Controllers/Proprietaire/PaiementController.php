<?php

namespace App\Http\Controllers\Proprietaire;

use App\Http\Controllers\PaiementController as PaiementLocataireController;
use App\Models\ContratLocation;
use App\Models\EcheanceLoyer;
use App\Models\Paiement;
use App\Notifications\PaiementTraiteNotification;
use App\Services\ServicePaiements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Côté propriétaire : vérifier les paiements déclarés, ou enregistrer un paiement reçu. */
class PaiementController
{
    private const STATUTS = ['declare', 'valide', 'rejete'];

    public function __construct(private ServicePaiements $paiements) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Paiement::class);

        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'declare';

        // Périmètre strict : uniquement les paiements des contrats de CE propriétaire
        $base = Paiement::query()->whereHas('contrat', fn ($q) => $q->where('proprietaire_id', $request->user()->id));

        $liste = (clone $base)
            ->where('statut', $statut)
            ->with(['contrat:id,bien_id,locataire_id', 'contrat.bien:id,titre', 'contrat.locataire:id,name', 'echeance:id,periode_debut'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Paiement $p) => [
                'id'            => $p->id,
                'bien'          => $p->contrat?->bien?->titre,
                'locataire'     => $p->contrat?->locataire?->name,
                'montant'       => (float) $p->montant,
                'devise'        => $p->devise,
                'mode'          => $p->mode,
                'date_paiement' => $p->date_paiement?->format('Y-m-d'),
                'periode'       => $p->echeance?->periode_debut?->format('Y-m-d'),
                'statut'        => $p->statut,
            ]);

        return Inertia::render('proprietaire/paiements/Index', [
            'paiements' => $liste,
            'statut'    => $statut,
            'compteurs' => (clone $base)->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'succes'    => session('succes'),
        ]);
    }

    public function show(Paiement $paiement): Response
    {
        Gate::authorize('traiter', $paiement);

        $paiement->load(['contrat.bien:id,titre', 'contrat.locataire:id,name', 'echeance', 'quittance:id,paiement_id']);

        return Inertia::render('proprietaire/paiements/Show', [
            'paiement' => [
                'id'            => $paiement->id,
                'statut'        => $paiement->statut,
                'montant'       => (float) $paiement->montant,
                'devise'        => $paiement->devise,
                'mode'          => $paiement->mode,
                'reference'     => $paiement->reference,
                'notes'         => $paiement->notes,
                'date_paiement' => $paiement->date_paiement?->format('Y-m-d'),
                'motif_rejet'   => $paiement->motif_rejet,
                'valide_le'     => $paiement->valide_le?->toIso8601String(),
                'justificatif'  => $paiement->justificatif_chemin ? "/paiements/{$paiement->id}/justificatif" : null,
                'quittance_id'  => $paiement->quittance?->id,
            ],
            'bien'      => $paiement->contrat?->bien?->titre,
            'locataire' => $paiement->contrat?->locataire?->name,
            'echeance'  => $paiement->echeance ? [
                'periode_debut' => $paiement->echeance->periode_debut?->format('Y-m-d'),
                'periode_fin'   => $paiement->echeance->periode_fin?->format('Y-m-d'),
                'montant_du'    => (float) $paiement->echeance->montant_du,
                'reste'         => $this->paiements->reste($paiement->echeance),
            ] : null,
            'contrat_id' => $paiement->contrat_id,
            'succes'     => session('succes'),
        ]);
    }

    public function valider(Paiement $paiement): RedirectResponse
    {
        Gate::authorize('traiter', $paiement);

        [$erreur] = $this->paiements->valider($paiement, request()->user());

        if ($erreur !== null) {
            return back()->withErrors(['paiement' => $erreur]);
        }

        $this->prevenirLocataire($paiement, true);

        return back()->with('succes', 'Paiement validé : l\'échéance est mise à jour et la quittance est émise.');
    }

    public function rejeter(Request $request, Paiement $paiement): RedirectResponse
    {
        Gate::authorize('traiter', $paiement);

        $donnees = $request->validate([
            'motif' => ['required', 'string', 'min:5', 'max:500'],
        ], ['motif.required' => 'Le motif du rejet est obligatoire.', 'motif.min' => 'Le motif doit contenir au moins 5 caractères.']);

        [$erreur] = $this->paiements->rejeter($paiement, $request->user(), $donnees['motif']);

        if ($erreur !== null) {
            return back()->withErrors(['paiement' => $erreur]);
        }

        $this->prevenirLocataire($paiement, false);

        return back()->with('succes', 'Paiement rejeté.');
    }

    /** Paiement reçu en main propre ou hors plateforme : validé d'emblée, quittance émise. */
    public function enregistrer(Request $request, ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('enregistrer', [Paiement::class, $contrat]);

        $donnees = $request->validate([
            'echeance_id'   => ['required', 'integer', Rule::exists('echeances_loyer', 'id')->where('contrat_id', $contrat->id)],
            'montant'       => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'date_paiement' => ['required', 'date', 'before_or_equal:today', 'after:-1 year'],
            'mode'          => ['required', Rule::in(PaiementLocataireController::MODES)],
            'reference'     => ['nullable', 'string', 'max:150'],
            'notes'         => ['nullable', 'string', 'max:500'],
        ], [
            'echeance_id.required'  => 'Choisissez l\'échéance concernée.',
            'echeance_id.exists'    => 'Échéance invalide pour ce contrat.',
            'date_paiement.before_or_equal' => 'La date ne peut pas être dans le futur.',
        ]);

        $echeance = EcheanceLoyer::query()->findOrFail($donnees['echeance_id']);

        [$erreur] = $this->paiements->enregistrerParProprietaire(
            $contrat,
            $echeance,
            collect($donnees)->only(['montant', 'date_paiement', 'mode', 'reference', 'notes'])->all(),
            $request->user()
        );

        if ($erreur !== null) {
            throw ValidationException::withMessages(['montant' => $erreur]);
        }

        return back()->with('succes', 'Paiement enregistré et quittance émise.');
    }

    private function prevenirLocataire(Paiement $paiement, bool $valide): void
    {
        $paiement->loadMissing(['declarant', 'contrat.bien:id,titre']);
        $paiement->declarant?->notify(new PaiementTraiteNotification($paiement->id, $paiement->contrat?->bien?->titre ?? 'le bien', $valide));
    }
}
