<?php

namespace App\Http\Controllers\Proprietaire;

use App\Models\Candidature;
use App\Notifications\CandidatureCandidatNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Côté propriétaire : examiner et décider sur les candidatures de SES biens. */
class CandidatureController
{
    private const STATUTS = ['deposee', 'infos_demandees', 'acceptee', 'refusee', 'retiree'];

    /** Transitions autorisées, contrôlées côté serveur. */
    private const TRANSITIONS = [
        'demander_infos' => ['de' => ['deposee'], 'vers' => 'infos_demandees', 'message' => 'Informations demandées au candidat.', 'motif' => 'obligatoire'],
        'accepter'       => ['de' => ['deposee', 'infos_demandees'], 'vers' => 'acceptee', 'message' => 'Candidature acceptée.', 'motif' => 'facultatif'],
        'refuser'        => ['de' => ['deposee', 'infos_demandees'], 'vers' => 'refusee', 'message' => 'Candidature refusée.', 'motif' => 'facultatif'],
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Candidature::class);

        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'deposee';

        // Périmètre strict : uniquement les candidatures des biens de CE propriétaire
        $base = Candidature::query()->whereHas('bien', fn ($q) => $q->where('proprietaire_id', $request->user()->id));

        $candidatures = (clone $base)
            ->where('statut', $statut)
            ->with(['bien:id,titre', 'candidat:id,name'])
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Candidature $c) => [
                'id'     => $c->id,
                'bien'   => $c->bien?->titre,
                'nom'    => $c->candidat?->name,
                'statut' => $c->statut,
                'depose' => $c->created_at?->toIso8601String(),
            ]);

        return Inertia::render('proprietaire/candidatures/Index', [
            'candidatures' => $candidatures,
            'statut'       => $statut,
            'compteurs'    => (clone $base)->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'succes'       => session('succes'),
        ]);
    }

    public function show(Candidature $candidature): Response
    {
        Gate::authorize('examiner', $candidature);

        $candidature->load(['bien:id,titre,slug', 'candidat:id,name,email,telephone', 'documents', 'contrat:id,candidature_id']);

        return Inertia::render('proprietaire/candidatures/Show', [
            'candidature' => [
                'id'            => $candidature->id,
                'statut'        => $candidature->statut,
                'message'       => $candidature->message,
                'profession'    => $candidature->profession,
                'nb_occupants'  => $candidature->nb_occupants,
                'date_emmenagement' => $candidature->date_emmenagement_souhaitee?->format('Y-m-d'),
                'motif'         => $candidature->motif_decision,
                'depose'        => $candidature->created_at?->toIso8601String(),
                'decide_le'     => $candidature->decidee_le?->toIso8601String(),
            ],
            'bien'     => ['titre' => $candidature->bien?->titre],
            'contrat_id'         => $candidature->contrat?->id,
            'peut_creer_contrat' => $candidature->statut === 'acceptee' && $candidature->contrat === null,
            'candidat' => [
                'nom'       => $candidature->candidat?->name,
                'email'     => $candidature->candidat?->email,
                'telephone' => $candidature->candidat?->telephone,
            ],
            'documents' => $candidature->documents->map(fn ($d) => [
                'id'        => $d->id,
                'titre'     => $d->titre,
                'categorie' => $d->categorie,
                'taille'    => $d->taille_octets,
                'url'       => '/documents/' . $d->id,
            ])->values(),
            'succes' => session('succes'),
        ]);
    }

    public function demanderInfos(Request $request, Candidature $candidature): RedirectResponse
    {
        return $this->decider($request, $candidature, 'demander_infos');
    }

    public function accepter(Request $request, Candidature $candidature): RedirectResponse
    {
        return $this->decider($request, $candidature, 'accepter');
    }

    public function refuser(Request $request, Candidature $candidature): RedirectResponse
    {
        return $this->decider($request, $candidature, 'refuser');
    }

    private function decider(Request $request, Candidature $candidature, string $action): RedirectResponse
    {
        Gate::authorize('examiner', $candidature);

        $regle = self::TRANSITIONS[$action];

        $donnees = $request->validate([
            'motif' => [$regle['motif'] === 'obligatoire' ? 'required' : 'nullable', 'string', 'min:5', 'max:1000'],
        ], [
            'motif.required' => 'Précisez les informations que vous attendez du candidat.',
            'motif.min'      => 'Le message doit contenir au moins 5 caractères.',
            'motif.max'      => 'Le message est trop long (1000 caractères maximum).',
        ]);

        $erreur = null;
        $maj = null;

        // Verrou : une candidature ne peut pas être décidée deux fois en même temps
        DB::transaction(function () use ($candidature, $regle, $donnees, $request, $action, &$erreur, &$maj) {
            $c = Candidature::query()->lockForUpdate()->with('bien')->findOrFail($candidature->id);

            if (! in_array($c->statut, $regle['de'], true)) {
                $erreur = 'Cette candidature a déjà été traitée ou n\'est plus dans un état permettant cette action.';

                return;
            }

            if ($action === 'accepter') {
                if ($c->bien === null || $c->bien->statut !== 'disponible') {
                    $erreur = 'Ce bien n\'est plus disponible.';

                    return;
                }

                $autreAcceptee = Candidature::query()
                    ->where('bien_id', $c->bien_id)->where('statut', 'acceptee')->whereKeyNot($c->id)->exists();
                if ($autreAcceptee) {
                    $erreur = 'Une autre candidature est déjà acceptée pour ce bien.';

                    return;
                }
            }

            $c->statut = $regle['vers'];
            $c->motif_decision = $donnees['motif'] ?? null;
            $c->decidee_par = $request->user()->id;
            $c->decidee_le = now();
            $c->save(); // décision tracée dans le journal d'audit

            $maj = $c;
        });

        if ($erreur !== null) {
            return back()->withErrors(['candidature' => $erreur]);
        }

        $maj->candidat?->notify(new CandidatureCandidatNotification($maj->id, $maj->bien?->titre ?? 'le bien', $regle['vers'] === 'infos_demandees' ? 'infos_demandees' : $regle['vers']));

        return back()->with('succes', $regle['message']);
    }
}
