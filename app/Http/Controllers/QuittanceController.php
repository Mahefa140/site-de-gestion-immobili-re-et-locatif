<?php

namespace App\Http\Controllers;

use App\Models\Quittance;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Quittance imprimable. Visible uniquement par le locataire et le propriétaire du contrat. */
class QuittanceController
{
    public function show(Quittance $quittance): Response
    {
        Gate::authorize('view', $quittance);

        $quittance->load([
            'paiement.echeance',
            'contrat.bien:id,titre,adresse,quartier,ville_id', 'contrat.bien.ville:id,nom',
            'contrat.proprietaire:id,name', 'contrat.locataire:id,name',
        ]);

        $contrat = $quittance->contrat;
        $paiement = $quittance->paiement;
        $echeance = $paiement?->echeance;

        return Inertia::render('quittances/Show', [
            'quittance' => [
                'numero'        => $quittance->numero,
                'emise_le'      => $quittance->emise_le?->toIso8601String(),
                'montant'       => (float) $quittance->montant,
                'devise'        => $contrat->devise,
                'mode'          => $paiement?->mode,
                'date_paiement' => $paiement?->date_paiement?->format('Y-m-d'),
                'periode_debut' => $echeance?->periode_debut?->format('Y-m-d'),
                'periode_fin'   => $echeance?->periode_fin?->format('Y-m-d'),
                'reference_contrat' => $contrat->reference,
            ],
            'bien' => [
                'titre'   => $contrat->bien?->titre,
                'adresse' => $contrat->bien?->adresse,
                'lieu'    => collect([$contrat->bien?->quartier, $contrat->bien?->ville?->nom])->filter()->implode(', '),
            ],
            'proprietaire' => $contrat->proprietaire?->name,
            'locataire'    => $contrat->locataire?->name,
        ]);
    }
}
