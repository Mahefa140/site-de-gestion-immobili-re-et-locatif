<?php

namespace App\Http\Controllers;

use App\Models\ContratLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** « Mon logement » : le locataire consulte SES contrats et leurs échéances (lecture seule). */
class LogementController
{
    public function index(Request $request): Response
    {
        $contrats = ContratLocation::query()
            ->where('locataire_id', $request->user()->id)
            ->whereNotIn('statut', ['brouillon', 'annule'])
            ->with(['bien:id,titre,quartier,ville_id', 'bien.ville:id,nom'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (ContratLocation $c) => [
                'id'         => $c->id,
                'reference'  => $c->reference,
                'bien'       => $c->bien?->titre,
                'lieu'       => collect([$c->bien?->quartier, $c->bien?->ville?->nom])->filter()->implode(', '),
                'loyer'      => (float) $c->loyer,
                'devise'     => $c->devise,
                'date_debut' => $c->date_debut?->format('Y-m-d'),
                'date_fin'   => $c->date_fin?->format('Y-m-d'),
                'statut'     => $c->statut,
            ]);

        return Inertia::render('logement/Index', ['contrats' => $contrats]);
    }

    public function show(ContratLocation $contrat): Response
    {
        Gate::authorize('consulterLocataire', $contrat);

        $contrat->load([
            'bien:id,titre,adresse,quartier,ville_id', 'bien.ville:id,nom',
            'proprietaire:id,name,email,telephone',
            'echeances' => fn ($q) => $q->orderBy('periode_debut'),
            'paiements' => fn ($q) => $q->orderByDesc('id'),
            'paiements.quittance:id,paiement_id',
        ]);

        return Inertia::render('logement/Show', [
            'contrat' => [
                'reference'         => $contrat->reference,
                'statut'            => $contrat->statut,
                'date_debut'        => $contrat->date_debut?->format('Y-m-d'),
                'date_fin'          => $contrat->date_fin?->format('Y-m-d'),
                'loyer'             => (float) $contrat->loyer,
                'charges'           => (float) $contrat->charges,
                'depot_garantie'    => (float) $contrat->depot_garantie,
                'devise'            => $contrat->devise,
                'periodicite'       => $contrat->periodicite,
                'jour_echeance'     => $contrat->jour_echeance,
                'preavis_jours'     => $contrat->preavis_jours,
                'conditions'        => $contrat->conditions_particulieres,
            ],
            // L'adresse exacte et le propriétaire ne sont révélés qu'au locataire d'un contrat en cours ou terminé
            'bien' => [
                'titre'   => $contrat->bien?->titre,
                'adresse' => $contrat->bien?->adresse,
                'lieu'    => collect([$contrat->bien?->quartier, $contrat->bien?->ville?->nom])->filter()->implode(', '),
            ],
            'proprietaire' => [
                'nom'       => $contrat->proprietaire?->name,
                'email'     => $contrat->proprietaire?->email,
                'telephone' => $contrat->proprietaire?->telephone,
            ],
            'echeances' => $contrat->echeances->map(fn ($e) => [
                'id'            => $e->id,
                'periode_debut' => $e->periode_debut?->format('Y-m-d'),
                'periode_fin'   => $e->periode_fin?->format('Y-m-d'),
                'date_limite'   => $e->date_limite?->format('Y-m-d'),
                'montant_du'    => (float) $e->montant_du,
                'montant_paye'  => (float) $e->montant_paye,
                'statut'        => $e->statut,
            ])->values(),
            'paiements' => $contrat->paiements->map(fn ($p) => [
                'id'            => $p->id,
                'echeance_id'   => $p->echeance_id,
                'montant'       => (float) $p->montant,
                'date_paiement' => $p->date_paiement?->format('Y-m-d'),
                'mode'          => $p->mode,
                'statut'        => $p->statut,
                'motif_rejet'   => $p->motif_rejet,
                'quittance_id'  => $p->quittance?->id,
            ])->values(),
            'modes'     => \App\Http\Controllers\PaiementController::MODES,
            'peut_declarer' => in_array($contrat->statut, ['actif', 'en_preavis', 'expire', 'resilie'], true),
            'succes'    => session('succes'),
        ]);
    }
}
