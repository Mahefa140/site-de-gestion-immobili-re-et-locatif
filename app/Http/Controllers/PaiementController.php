<?php

namespace App\Http\Controllers;

use App\Models\EcheanceLoyer;
use App\Models\Paiement;
use App\Notifications\PaiementDeclareNotification;
use App\Services\ServicePaiements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Côté locataire : déclarer un paiement (jamais « encaissé » avant validation) et ouvrir un justificatif. */
class PaiementController
{
    public const MODES = ['especes', 'virement', 'mobile_money', 'cheque', 'autre'];

    private const MAX_EN_ATTENTE = 3;

    public function __construct(private ServicePaiements $paiements) {}

    public function store(Request $request, EcheanceLoyer $echeance): RedirectResponse
    {
        Gate::authorize('declarer', [Paiement::class, $echeance]);

        $echeance->loadMissing('contrat.bien:id,titre');
        $reste = $this->paiements->reste($echeance);

        if ($reste <= 0) {
            return back()->withErrors(['montant' => 'Cette échéance est déjà intégralement réglée.']);
        }

        $enAttente = Paiement::query()->where('echeance_id', $echeance->id)->where('statut', 'declare')->count();
        if ($enAttente >= self::MAX_EN_ATTENTE) {
            return back()->withErrors(['montant' => 'Plusieurs paiements attendent déjà la vérification du propriétaire pour cette échéance.']);
        }

        $donnees = $request->validate([
            'montant'       => ['required', 'numeric', 'min:0.01', 'max:' . $reste],
            'date_paiement' => ['required', 'date', 'before_or_equal:today', 'after:-1 year'],
            'mode'          => ['required', Rule::in(self::MODES)],
            'reference'     => ['nullable', 'string', 'max:150'],
            'notes'         => ['nullable', 'string', 'max:500'],
            // Justificatif obligatoire sauf pour un paiement en espèces
            'justificatif'  => [Rule::requiredIf($request->input('mode') !== 'especes'), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'montant.max'            => 'Le montant dépasse le solde restant de cette échéance (' . number_format($reste, 2, ',', ' ') . ').',
            'date_paiement.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'date_paiement.after'    => 'La date est trop ancienne.',
            'justificatif.required'  => 'Joignez un justificatif (reçu, capture de transaction) sauf pour un paiement en espèces.',
            'justificatif.mimes'     => 'Formats acceptés : PDF, JPG ou PNG.',
            'justificatif.max'       => 'Le justificatif doit faire 5 Mo au maximum.',
        ]);

        $contrat = $echeance->contrat;

        $chemin = null;
        if ($request->hasFile('justificatif')) {
            // Disque privé, nom aléatoire : jamais accessible par une URL directe
            $fichier = $request->file('justificatif');
            $chemin = $fichier->storeAs('paiements/' . $contrat->id, Str::uuid() . '.' . ($fichier->extension() ?: 'bin'), 'local');
        }

        $paiement = new Paiement(collect($donnees)->only(['montant', 'date_paiement', 'mode', 'reference', 'notes'])->all());
        // Champs protégés (hors $fillable) : fixés par le serveur
        $paiement->contrat_id = $contrat->id;
        $paiement->echeance_id = $echeance->id;
        $paiement->declare_par = $request->user()->id;
        $paiement->devise = $contrat->devise;
        $paiement->justificatif_chemin = $chemin;
        $paiement->statut = 'declare';
        $paiement->save();

        $contrat->proprietaire?->notify(new PaiementDeclareNotification($paiement->id, $contrat->bien?->titre ?? 'le bien'));

        return back()->with('succes', 'Paiement déclaré. Il sera pris en compte après vérification par le propriétaire.');
    }

    public function justificatif(Paiement $paiement): Response
    {
        Gate::authorize('voirJustificatif', $paiement);

        abort_unless($paiement->justificatif_chemin && Storage::disk('local')->exists($paiement->justificatif_chemin), 404);

        $extension = pathinfo($paiement->justificatif_chemin, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($paiement->justificatif_chemin, 'justificatif-' . $paiement->id . '.' . $extension, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, no-store',
        ]);
    }
}
