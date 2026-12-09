<?php

namespace App\Http\Controllers\Administration;

use App\Models\Annonce;
use App\Notifications\AnnonceModereeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Modération des annonces : réservée aux utilisateurs ayant la permission « annonces.moderer ». */
class AnnonceModerationController
{
    private const STATUTS = ['en_attente', 'publiee', 'refusee', 'suspendue', 'archivee'];

    /**
     * Transitions autorisées, contrôlées CÔTÉ SERVEUR (un bouton masqué ne protège rien).
     * 'de'    : statuts de départ acceptés
     * 'vers'  : statut d'arrivée
     * 'motif' : un motif est obligatoire
     */
    private const TRANSITIONS = [
        'approuver' => ['de' => ['en_attente'], 'vers' => 'publiee',   'motif' => false, 'decision' => 'publiee',   'message' => 'Annonce approuvée et publiée.'],
        'refuser'   => ['de' => ['en_attente'], 'vers' => 'refusee',   'motif' => true,  'decision' => 'refusee',   'message' => 'Annonce refusée.'],
        'suspendre' => ['de' => ['publiee'],    'vers' => 'suspendue', 'motif' => true,  'decision' => 'suspendue', 'message' => 'Annonce suspendue.'],
        'reactiver' => ['de' => ['suspendue'],  'vers' => 'publiee',   'motif' => false, 'decision' => 'reactivee', 'message' => 'Annonce réactivée.'],
    ];

    public function index(Request $request): Response
    {
        Gate::authorize('moderer', Annonce::class);

        $statut = in_array($request->query('statut'), self::STATUTS, true) ? $request->query('statut') : 'en_attente';

        $annonces = Annonce::query()
            ->where('statut', $statut)
            ->whereHas('bien')
            ->with(['bien.ville:id,nom', 'bien.categorie:id,nom', 'bien.proprietaire:id,name', 'bien.media'])
            ->orderBy($statut === 'en_attente' ? 'soumise_le' : 'id', $statut === 'en_attente' ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Annonce $a) => [
                'id'           => $a->id,
                'titre'        => $a->titre,
                'statut'       => $a->statut,
                'categorie'    => $a->bien->categorie?->nom,
                'ville'        => $a->bien->ville?->nom,
                'proprietaire' => $a->bien->proprietaire?->name,
                'loyer'        => (float) $a->bien->loyer,
                'devise'       => $a->bien->devise,
                'nb_photos'    => $a->bien->getMedia('photos')->count(),
                'soumise_le'   => $a->soumise_le?->toIso8601String(),
                'image'        => $this->imagePrincipale($a),
            ]);

        return Inertia::render('administration/annonces/Index', [
            'annonces'   => $annonces,
            'statut'     => $statut,
            'compteurs'  => Annonce::query()->whereHas('bien')->selectRaw('statut, count(*) as total')->groupBy('statut')->pluck('total', 'statut'),
            'succes'     => session('succes'),
        ]);
    }

    public function show(Annonce $annonce): Response
    {
        Gate::authorize('moderer', Annonce::class);

        $annonce->load(['bien.ville:id,nom', 'bien.categorie:id,nom', 'bien.proprietaire:id,name,email,telephone', 'bien.equipements:id,nom', 'bien.media', 'examinateur:id,name']);
        $bien = $annonce->bien;
        abort_if($bien === null, 404);

        return Inertia::render('administration/annonces/Show', [
            'annonce' => [
                'id'          => $annonce->id,
                'statut'      => $annonce->statut,
                'titre'       => $annonce->titre,
                'contenu'     => $annonce->contenu,
                'motif_refus' => $annonce->motif_refus,
                'soumise_le'  => $annonce->soumise_le?->toIso8601String(),
                'examinee_le' => $annonce->examinee_le?->toIso8601String(),
                'examinateur' => $annonce->examinateur?->name,
            ],
            'bien' => [
                'titre'          => $bien->titre,
                'statut'         => $bien->statut,
                'categorie'      => $bien->categorie?->nom,
                'ville'          => $bien->ville?->nom,
                'quartier'       => $bien->quartier,
                'adresse'        => $bien->adresse,
                'surface_m2'     => $bien->surface_m2 !== null ? (float) $bien->surface_m2 : null,
                'nb_pieces'      => $bien->nb_pieces,
                'nb_chambres'    => $bien->nb_chambres,
                'nb_salles_bain' => $bien->nb_salles_bain,
                'est_meuble'     => (bool) $bien->est_meuble,
                'loyer'          => (float) $bien->loyer,
                'charges'        => (float) $bien->charges,
                'depot_garantie' => (float) $bien->depot_garantie,
                'devise'         => $bien->devise,
                'periodicite'    => $bien->periodicite,
                'conditions'     => $bien->conditions,
                'equipements'    => $bien->equipements->pluck('nom')->values(),
                'photos'         => $bien->getMedia('photos')->map(fn ($m) => [
                    'url'       => $m->getUrl(),
                    'miniature' => $m->hasGeneratedConversion('miniature') ? $m->getUrl('miniature') : $m->getUrl(),
                ])->values(),
            ],
            'proprietaire' => [
                'nom'       => $bien->proprietaire?->name,
                'email'     => $bien->proprietaire?->email,
                'telephone' => $bien->proprietaire?->telephone,
            ],
            'succes' => session('succes'),
        ]);
    }

    public function approuver(Request $request, Annonce $annonce): RedirectResponse
    {
        return $this->transiter($request, $annonce, 'approuver', null);
    }

    public function refuser(Request $request, Annonce $annonce): RedirectResponse
    {
        return $this->transiter($request, $annonce, 'refuser', $this->motif($request));
    }

    public function suspendre(Request $request, Annonce $annonce): RedirectResponse
    {
        return $this->transiter($request, $annonce, 'suspendre', $this->motif($request));
    }

    public function reactiver(Request $request, Annonce $annonce): RedirectResponse
    {
        return $this->transiter($request, $annonce, 'reactiver', null);
    }

    private function motif(Request $request): string
    {
        Gate::authorize('moderer', Annonce::class);

        return $request->validate([
            'motif' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'motif.required' => 'Le motif est obligatoire.',
            'motif.min'      => 'Le motif doit contenir au moins 5 caractères.',
            'motif.max'      => 'Le motif est trop long (1000 caractères maximum).',
        ])['motif'];
    }

    private function transiter(Request $request, Annonce $annonce, string $action, ?string $motif): RedirectResponse
    {
        Gate::authorize('moderer', Annonce::class);

        $regle = self::TRANSITIONS[$action];
        $erreur = null;
        $mise_a_jour = null;

        // Verrou : deux administrateurs ne peuvent pas traiter la même annonce en même temps
        DB::transaction(function () use ($request, $annonce, $regle, $motif, &$erreur, &$mise_a_jour) {
            $a = Annonce::query()->lockForUpdate()->with('bien.proprietaire')->findOrFail($annonce->id);

            if (! in_array($a->statut, $regle['de'], true)) {
                $erreur = 'Cette annonce a déjà été traitée ou n\'est plus dans un état permettant cette action.';

                return;
            }

            // Séparation des rôles : on ne valide pas ses propres annonces
            if ($a->bien?->proprietaire_id === $request->user()->id) {
                $erreur = 'Vous ne pouvez pas modérer votre propre annonce : un autre administrateur doit la traiter.';

                return;
            }

            if ($regle['vers'] === 'publiee' && ($a->bien === null || $a->bien->statut !== 'disponible')) {
                $erreur = 'Le bien n\'est plus disponible : l\'annonce ne peut pas être publiée.';

                return;
            }

            $a->statut = $regle['vers'];
            $a->examinee_par = $request->user()->id;
            $a->examinee_le = now();

            if ($regle['vers'] === 'publiee') {
                $a->publiee_le = now();
                $a->motif_refus = null;
            } else {
                $a->motif_refus = $motif;
            }

            $a->save(); // tracé dans le journal d'audit (qui a changé quoi)
            $mise_a_jour = $a;
        });

        if ($erreur !== null) {
            return back()->withErrors(['moderation' => $erreur]);
        }

        $mise_a_jour->bien?->proprietaire?->notify(new AnnonceModereeNotification(
            bienId: $mise_a_jour->bien_id,
            titre: $mise_a_jour->titre,
            decision: $regle['decision'],
            motif: $motif,
        ));

        return to_route('administration.annonces.show', $mise_a_jour)->with('succes', $regle['message']);
    }

    private function imagePrincipale(Annonce $annonce): ?string
    {
        $media = $annonce->bien->getFirstMedia('photos');

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('miniature') ? $media->getUrl('miniature') : $media->getUrl();
    }
}
