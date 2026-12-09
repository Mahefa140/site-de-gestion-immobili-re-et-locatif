<?php

namespace App\Http\Controllers\Proprietaire;

use App\Http\Requests\BienRequest;
use App\Models\Annonce;
use App\Models\Bien;
use App\Models\CategorieBien;
use App\Models\Equipement;
use App\Models\Ville;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Espace propriétaire : gestion de SES biens uniquement (Policy sur chaque action). */
class BienController
{
    private const STATUTS = ['disponible', 'loue', 'en_preavis', 'inactif', 'archive'];

    public function index(Request $request): Response
    {
        $statut = $request->query('statut');

        $biens = $request->user()->biens()
            ->with(['ville:id,nom', 'categorie:id,nom', 'media', 'annonces:id,bien_id,statut'])
            ->when(in_array($statut, self::STATUTS, true), fn ($q) => $q->where('statut', $statut))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Bien $bien) => [
                'id'             => $bien->id,
                'titre'          => $bien->titre,
                'categorie'      => $bien->categorie?->nom,
                'ville'          => $bien->ville?->nom,
                'quartier'       => $bien->quartier,
                'loyer'          => (float) $bien->loyer,
                'devise'         => $bien->devise,
                'statut'         => $bien->statut,
                'annonce_statut' => $bien->annonces->sortByDesc('id')->first()?->statut,
                'nb_photos'      => $bien->getMedia('photos')->count(),
                'image'          => $this->imagePrincipale($bien),
            ]);

        return Inertia::render('proprietaire/biens/Index', [
            'biens'  => $biens,
            'statut' => in_array($statut, self::STATUTS, true) ? $statut : null,
            'succes' => session('succes'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('proprietaire/biens/Form', [
            'bien'    => null,
            'options' => $this->options(),
            'succes'  => session('succes'),
        ]);
    }

    public function store(BienRequest $request): RedirectResponse
    {
        Gate::authorize('create', Bien::class);

        $donnees = $request->validated();
        $equipements = Arr::pull($donnees, 'equipements', []);

        $bien = DB::transaction(function () use ($donnees, $equipements, $request) {
            $bien = new Bien($donnees);
            // Champs protégés (hors $fillable) : fixés par le serveur, jamais par le formulaire
            $bien->proprietaire_id = $request->user()->id;
            $bien->statut = 'disponible';
            $bien->slug = $this->genererSlug($donnees['titre']);
            $bien->save();

            $bien->equipements()->sync($equipements);

            // Une annonce brouillon est créée avec le bien ; elle sera soumise à validation plus tard
            $annonce = new Annonce(['titre' => $bien->titre, 'contenu' => $bien->description]);
            $annonce->bien_id = $bien->id;
            $annonce->statut = 'brouillon';
            $annonce->save();

            return $bien;
        });

        return to_route('proprietaire.biens.edit', $bien)
            ->with('succes', 'Bien créé. Ajoutez des photos, puis soumettez l\'annonce à validation.');
    }

    public function edit(Bien $bien): Response
    {
        Gate::authorize('update', $bien);

        $bien->load(['equipements:id', 'media', 'annonces']);
        $annonce = $bien->annonces->sortByDesc('id')->first();

        return Inertia::render('proprietaire/biens/Form', [
            'bien' => [
                'id'             => $bien->id,
                'titre'          => $bien->titre,
                'categorie_id'   => $bien->categorie_id,
                'ville_id'       => $bien->ville_id,
                'quartier'       => $bien->quartier,
                'adresse'        => $bien->adresse,
                'description'    => $bien->description,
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
                'disponible_le'  => $bien->disponible_le?->format('Y-m-d'),
                'statut'         => $bien->statut,
                'equipements'    => $bien->equipements->pluck('id')->values()->all(),
                'photos'         => $bien->getMedia('photos')->map(fn ($m) => [
                    'id'        => $m->id,
                    'url'       => $m->getUrl(),
                    'miniature' => $m->hasGeneratedConversion('miniature') ? $m->getUrl('miniature') : $m->getUrl(),
                ])->values(),
                'annonce' => $annonce ? [
                    'statut'      => $annonce->statut,
                    'motif_refus' => $annonce->motif_refus,
                ] : null,
            ],
            'options' => $this->options(),
            'succes'  => session('succes'),
        ]);
    }

    public function update(BienRequest $request, Bien $bien): RedirectResponse
    {
        Gate::authorize('update', $bien);

        $donnees = $request->validated();
        $equipements = Arr::pull($donnees, 'equipements', []);

        DB::transaction(function () use ($bien, $donnees, $equipements) {
            $bien->fill($donnees)->save();
            $bien->equipements()->sync($equipements);

            // Tant que l'annonce n'est pas en cours de validation ou publiée, elle suit la fiche du bien
            $annonce = $bien->annonces()->latest('id')->first();
            if ($annonce && in_array($annonce->statut, ['brouillon', 'refusee'], true)) {
                $annonce->fill(['titre' => $bien->titre, 'contenu' => $bien->description])->save();
            }
        });

        return back()->with('succes', 'Modifications enregistrées.');
    }

    /** « Supprimer » = archiver : on garde l'historique contractuel et financier. */
    public function destroy(Bien $bien): RedirectResponse
    {
        Gate::authorize('archive', $bien);

        if ($bien->contrats()->whereIn('statut', ['en_attente', 'actif', 'en_preavis'])->exists()) {
            return back()->withErrors(['archive' => 'Ce bien a un contrat en cours : il ne peut pas être archivé.']);
        }

        DB::transaction(function () use ($bien) {
            $bien->statut = 'archive';
            $bien->save();

            $bien->annonces()->whereIn('statut', ['brouillon', 'en_attente', 'approuvee', 'publiee', 'suspendue', 'refusee'])
                ->get()
                ->each(function (Annonce $annonce) {
                    $annonce->statut = 'archivee';
                    $annonce->save();
                });
        });

        return to_route('proprietaire.biens.index')->with('succes', 'Bien archivé.');
    }

    private function options(): array
    {
        return [
            'villes'      => Ville::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
            'categories'  => CategorieBien::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
            'equipements' => Equipement::query()->orderBy('nom')->get(['id', 'nom']),
        ];
    }

    private function genererSlug(string $titre): string
    {
        $base = Str::limit(Str::slug($titre), 200, '') ?: 'bien';

        do {
            $slug = $base . '-' . Str::lower(Str::random(6));
        } while (Bien::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }

    private function imagePrincipale(Bien $bien): ?string
    {
        $media = $bien->getFirstMedia('photos');

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('miniature') ? $media->getUrl('miniature') : $media->getUrl();
    }
}
