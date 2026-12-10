<?php

namespace App\Http\Controllers\Proprietaire;

use App\Models\Candidature;
use App\Models\ContratLocation;
use App\Notifications\ContratLocataireNotification;
use App\Services\CycleContrat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Contrats de location du propriétaire connecté : création depuis une candidature acceptée, activation, préavis, résiliation. */
class ContratController
{
    private const STATUTS = ['brouillon', 'actif', 'en_preavis', 'expire', 'resilie', 'annule'];

    public function __construct(private CycleContrat $cycle) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ContratLocation::class);

        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'actif';
        $base = ContratLocation::query()->where('proprietaire_id', $request->user()->id);

        $contrats = (clone $base)
            ->where('statut', $statut)
            ->with(['bien:id,titre', 'locataire:id,name'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ContratLocation $c) => [
                'id'         => $c->id,
                'reference'  => $c->reference,
                'bien'       => $c->bien?->titre,
                'locataire'  => $c->locataire?->name,
                'loyer'      => (float) $c->loyer,
                'devise'     => $c->devise,
                'date_debut' => $c->date_debut?->format('Y-m-d'),
                'date_fin'   => $c->date_fin?->format('Y-m-d'),
                'statut'     => $c->statut,
            ]);

        return Inertia::render('proprietaire/contrats/Index', [
            'contrats'  => $contrats,
            'statut'    => $statut,
            'compteurs' => (clone $base)->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'succes'    => session('succes'),
        ]);
    }

    public function create(Candidature $candidature): Response|RedirectResponse
    {
        Gate::authorize('creerDepuisCandidature', [ContratLocation::class, $candidature]);

        $candidature->load(['bien', 'candidat:id,name', 'contrat']);

        if ($candidature->contrat) {
            return to_route('proprietaire.contrats.show', $candidature->contrat);
        }
        if ($candidature->statut !== 'acceptee') {
            return to_route('proprietaire.candidatures.show', $candidature)
                ->withErrors(['candidature' => 'Seule une candidature acceptée peut donner lieu à un contrat.']);
        }

        $bien = $candidature->bien;

        return Inertia::render('proprietaire/contrats/Form', [
            'contrat'     => null,
            'candidature' => ['id' => $candidature->id, 'candidat' => $candidature->candidat?->name, 'bien' => $bien->titre],
            'defauts'     => [
                'date_debut'     => $candidature->date_emmenagement_souhaitee?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'loyer'          => (float) $bien->loyer,
                'charges'        => (float) $bien->charges,
                'depot_garantie' => (float) $bien->depot_garantie,
                'devise'         => $bien->devise,
                'periodicite'    => $bien->periodicite,
            ],
        ]);
    }

    public function store(Request $request, Candidature $candidature): RedirectResponse
    {
        Gate::authorize('creerDepuisCandidature', [ContratLocation::class, $candidature]);

        $donnees = $this->normaliser($request->validate($this->regles()));

        $erreur = null;
        $contrat = null;

        DB::transaction(function () use ($candidature, $donnees, $request, &$erreur, &$contrat) {
            $c = Candidature::query()->lockForUpdate()->with(['bien', 'contrat'])->findOrFail($candidature->id);

            if ($c->statut !== 'acceptee' || $c->contrat) {
                $erreur = 'Cette candidature n\'est plus éligible à un nouveau contrat.';

                return;
            }
            if ($c->bien === null || $c->bien->statut !== 'disponible') {
                $erreur = 'Le bien n\'est pas disponible pour une nouvelle location.';

                return;
            }

            $nouveau = new ContratLocation($donnees);
            // Champs protégés (hors $fillable) : fixés par le serveur, jamais par le formulaire
            $nouveau->reference = $this->nouvelleReference();
            $nouveau->bien_id = $c->bien_id;
            $nouveau->proprietaire_id = $request->user()->id;
            $nouveau->locataire_id = $c->candidat_id;
            $nouveau->candidature_id = $c->id;
            $nouveau->statut = 'brouillon';
            $nouveau->cree_par = $request->user()->id;

            if ($this->cycle->chevauche($nouveau)) {
                $erreur = 'Un autre contrat actif couvre déjà cette période pour ce bien.';

                return;
            }

            $nouveau->save();
            $contrat = $nouveau;
        });

        if ($erreur !== null || $contrat === null) {
            return back()->withErrors(['date_debut' => $erreur ?? 'Création impossible.'])->withInput();
        }

        return to_route('proprietaire.contrats.show', $contrat)->with('succes', 'Contrat créé en brouillon. Vérifiez-le, puis activez-le.');
    }

    public function show(ContratLocation $contrat): Response
    {
        Gate::authorize('gerer', $contrat);

        $contrat->load(['bien:id,titre,slug', 'locataire:id,name,email,telephone', 'echeances' => fn ($q) => $q->orderBy('periode_debut'), 'paiements' => fn ($q) => $q->orderByDesc('id'), 'paiements.quittance:id,paiement_id']);

        return Inertia::render('proprietaire/contrats/Show', [
            'contrat' => [
                'id'                => $contrat->id,
                'reference'         => $contrat->reference,
                'statut'            => $contrat->statut,
                'date_debut'        => $contrat->date_debut?->format('Y-m-d'),
                'date_fin'          => $contrat->date_fin?->format('Y-m-d'),
                'date_resiliation'  => $contrat->date_resiliation?->format('Y-m-d'),
                'motif_resiliation' => $contrat->motif_resiliation,
                'loyer'             => (float) $contrat->loyer,
                'charges'           => (float) $contrat->charges,
                'depot_garantie'    => (float) $contrat->depot_garantie,
                'devise'            => $contrat->devise,
                'periodicite'       => $contrat->periodicite,
                'jour_echeance'     => $contrat->jour_echeance,
                'preavis_jours'     => $contrat->preavis_jours,
                'conditions'        => $contrat->conditions_particulieres,
            ],
            'bien'      => ['titre' => $contrat->bien?->titre],
            'locataire' => ['nom' => $contrat->locataire?->name, 'email' => $contrat->locataire?->email, 'telephone' => $contrat->locataire?->telephone],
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
                'quittance_id'  => $p->quittance?->id,
            ])->values(),
            'modes'  => \App\Http\Controllers\PaiementController::MODES,
            'succes' => session('succes'),
        ]);
    }

    public function edit(ContratLocation $contrat): Response|RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        if ($contrat->statut !== 'brouillon') {
            return to_route('proprietaire.contrats.show', $contrat)
                ->withErrors(['contrat' => 'Seul un brouillon peut être modifié.']);
        }

        return Inertia::render('proprietaire/contrats/Form', [
            'contrat' => [
                'id'             => $contrat->id,
                'date_debut'     => $contrat->date_debut?->format('Y-m-d'),
                'date_fin'       => $contrat->date_fin?->format('Y-m-d'),
                'loyer'          => (float) $contrat->loyer,
                'charges'        => (float) $contrat->charges,
                'depot_garantie' => (float) $contrat->depot_garantie,
                'devise'         => $contrat->devise,
                'periodicite'    => $contrat->periodicite,
                'jour_echeance'  => $contrat->jour_echeance,
                'preavis_jours'  => $contrat->preavis_jours,
                'conditions_particulieres' => $contrat->conditions_particulieres,
            ],
            'candidature' => null,
            'defauts'     => null,
        ]);
    }

    public function update(Request $request, ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        if ($contrat->statut !== 'brouillon') {
            return back()->withErrors(['contrat' => 'Seul un brouillon peut être modifié.']);
        }

        $contrat->fill($this->normaliser($request->validate($this->regles())))->save();

        return to_route('proprietaire.contrats.show', $contrat)->with('succes', 'Brouillon mis à jour.');
    }

    public function activer(ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        $erreur = $this->cycle->activer($contrat);

        if ($erreur !== null) {
            return back()->withErrors(['contrat' => $erreur]);
        }

        $this->prevenirLocataire($contrat, 'actif');

        return back()->with('succes', 'Contrat activé : les échéances ont été générées et le locataire est prévenu.');
    }

    public function preavis(Request $request, ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        $donnees = $request->validate([
            'date_fin' => ['required', 'date', 'after_or_equal:today', 'before:+5 years'],
        ], [
            'date_fin.required'       => 'Indiquez la date de fin du contrat.',
            'date_fin.after_or_equal' => 'La date de fin doit être aujourd\'hui ou plus tard.',
        ]);

        $erreur = $this->cycle->donnerPreavis($contrat, Carbon::parse($donnees['date_fin']));

        if ($erreur !== null) {
            return back()->withErrors(['contrat' => $erreur]);
        }

        $this->prevenirLocataire($contrat, 'preavis');

        return back()->with('succes', 'Préavis enregistré.');
    }

    public function resilier(Request $request, ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        $donnees = $request->validate([
            'motif' => ['required', 'string', 'min:5', 'max:1000'],
        ], ['motif.required' => 'Le motif de résiliation est obligatoire.', 'motif.min' => 'Le motif doit contenir au moins 5 caractères.']);

        $erreur = $this->cycle->resilier($contrat, $donnees['motif']);

        if ($erreur !== null) {
            return back()->withErrors(['contrat' => $erreur]);
        }

        $this->prevenirLocataire($contrat, 'resilie');

        return back()->with('succes', 'Contrat résilié : le bien est de nouveau disponible.');
    }

    public function annuler(ContratLocation $contrat): RedirectResponse
    {
        Gate::authorize('gerer', $contrat);

        $erreur = $this->cycle->annuler($contrat);

        if ($erreur !== null) {
            return back()->withErrors(['contrat' => $erreur]);
        }

        return to_route('proprietaire.contrats.index', ['statut' => 'annule'])->with('succes', 'Brouillon annulé.');
    }

    private function regles(): array
    {
        return [
            'date_debut'     => ['required', 'date', 'after_or_equal:today', 'before:+3 years'],
            'date_fin'       => ['nullable', 'date', 'after:date_debut', 'before:+30 years'],
            'loyer'          => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'charges'        => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'depot_garantie' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'devise'         => ['required', Rule::in(['MGA', 'EUR', 'USD'])],
            'periodicite'    => ['required', Rule::in(['mensuelle', 'trimestrielle', 'semestrielle', 'annuelle'])],
            'jour_echeance'  => ['required', 'integer', 'between:1,28'],
            'preavis_jours'  => ['nullable', 'integer', 'min:0', 'max:365'],
            'conditions_particulieres' => ['nullable', 'string', 'max:3000'],
        ];
    }

    /** Charges et dépôt vides valent 0 (colonnes non nulles). */
    private function normaliser(array $donnees): array
    {
        $donnees['charges'] = $donnees['charges'] ?? 0;
        $donnees['depot_garantie'] = $donnees['depot_garantie'] ?? 0;

        return $donnees;
    }

    private function nouvelleReference(): string
    {
        do {
            $reference = 'CTR-' . now()->format('Y') . '-' . Str::upper(Str::random(6));
        } while (ContratLocation::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function prevenirLocataire(ContratLocation $contrat, string $evenement): void
    {
        $contrat->loadMissing(['locataire', 'bien:id,titre']);
        $contrat->locataire?->notify(new ContratLocataireNotification($contrat->id, $contrat->bien?->titre ?? 'le bien', $evenement));
    }
}
