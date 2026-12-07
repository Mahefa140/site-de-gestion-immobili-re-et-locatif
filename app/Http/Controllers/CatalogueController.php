<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use App\Models\Bien;
use App\Models\CategorieBien;
use App\Models\Ville;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Catalogue PUBLIC (visiteurs sans compte).
 * Règle : seuls les biens DISPONIBLES ayant une annonce PUBLIÉE (et non expirée) sont visibles.
 * On n'expose jamais l'adresse exacte, les coordonnées GPS ni l'identité du propriétaire.
 */
class CatalogueController
{
    public function index(Request $request): Response
    {
        $filtres = $request->validate([
            'q'         => ['nullable', 'string', 'max:100'],
            'ville'     => ['nullable', 'integer', 'exists:villes,id'],
            'categorie' => ['nullable', 'integer', 'exists:categories_biens,id'],
            'prix_min'  => ['nullable', 'numeric', 'min:0'],
            'prix_max'  => ['nullable', 'numeric', 'min:0'],
            'pieces'    => ['nullable', 'integer', 'min:1', 'max:20'],
            'tri'       => ['nullable', Rule::in(['recent', 'prix_asc', 'prix_desc'])],
        ]);

        $requete = Bien::query()
            ->where('statut', 'disponible')
            ->whereHas('annonces', fn ($q) => $q->publiees())
            ->with(['ville:id,nom', 'categorie:id,nom', 'media'])
            ->when($filtres['q'] ?? null, function ($q, $terme) {
                // On neutralise les jokers LIKE saisis par l'utilisateur (% et _)
                $like = '%' . addcslashes($terme, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('titre', 'like', $like)->orWhere('quartier', 'like', $like));
            })
            ->when($filtres['ville'] ?? null, fn ($q, $v) => $q->where('ville_id', $v))
            ->when($filtres['categorie'] ?? null, fn ($q, $v) => $q->where('categorie_id', $v))
            ->when($filtres['prix_min'] ?? null, fn ($q, $v) => $q->where('loyer', '>=', $v))
            ->when($filtres['prix_max'] ?? null, fn ($q, $v) => $q->where('loyer', '<=', $v))
            ->when($filtres['pieces'] ?? null, fn ($q, $v) => $q->where('nb_pieces', '>=', $v));

        match ($filtres['tri'] ?? 'recent') {
            'prix_asc'  => $requete->orderBy('loyer'),
            'prix_desc' => $requete->orderByDesc('loyer'),
            default     => $requete->orderByDesc('id'),
        };

        $biens = $requete->paginate(12)->withQueryString()->through(fn (Bien $bien) => [
            'slug'        => $bien->slug,
            'titre'       => $bien->titre,
            'categorie'   => $bien->categorie?->nom,
            'ville'       => $bien->ville?->nom,
            'quartier'    => $bien->quartier,
            'loyer'       => (float) $bien->loyer,
            'charges'     => (float) $bien->charges,
            'devise'      => $bien->devise,
            'periodicite' => $bien->periodicite,
            'nb_pieces'   => $bien->nb_pieces,
            'nb_chambres' => $bien->nb_chambres,
            'surface_m2'  => $bien->surface_m2 !== null ? (float) $bien->surface_m2 : null,
            'est_meuble'  => (bool) $bien->est_meuble,
            'image'       => $this->imagePrincipale($bien),
        ]);

        return Inertia::render('catalogue/Index', [
            'biens'      => $biens,
            'filtres'    => $filtres,
            'villes'     => Ville::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
            'categories' => CategorieBien::query()->where('est_active', true)->orderBy('nom')->get(['id', 'nom']),
        ]);
    }

    public function show(Bien $bien): Response
    {
        // Visible uniquement si le bien est disponible ET qu'une annonce publiée existe
        $annonce = $bien->annonces()->publiees()->latest('publiee_le')->first();
        abort_if($bien->statut !== 'disponible' || $annonce === null, 404);

        // Compteur de vues via requête directe : ne déclenche pas le journal d'audit
        Annonce::query()->whereKey($annonce->id)->increment('nb_vues');

        $bien->load(['ville:id,nom', 'categorie:id,nom', 'equipements:id,nom', 'media']);

        return Inertia::render('catalogue/Show', [
            'bien' => [
                'slug'           => $bien->slug,
                'titre'          => $annonce->titre ?: $bien->titre,
                'categorie'      => $bien->categorie?->nom,
                'ville'          => $bien->ville?->nom,
                'quartier'       => $bien->quartier,
                'description'    => $annonce->contenu ?: $bien->description,
                'conditions'     => $bien->conditions,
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
                'disponible_le'  => $bien->disponible_le?->format('Y-m-d'),
                'equipements'    => $bien->equipements->pluck('nom')->values(),
                'photos'         => $bien->getMedia('photos')->map(fn ($m) => [
                    'url'       => $m->getUrl(),
                    'miniature' => $m->hasGeneratedConversion('miniature') ? $m->getUrl('miniature') : $m->getUrl(),
                ])->values(),
            ],
        ]);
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
