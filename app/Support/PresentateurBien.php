<?php

namespace App\Support;

use App\Models\Bien;
use App\Models\User;

/**
 * Transforme un bien en données PUBLIQUES pour les cartes du catalogue, de l'accueil et des favoris.
 * Jamais d'adresse exacte, de coordonnées GPS ni d'identité du propriétaire.
 */
class PresentateurBien
{
    public static function carte(Bien $bien, array $idsFavoris = []): array
    {
        return [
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
            'image'       => self::image($bien),
            'est_favori'  => in_array($bien->id, $idsFavoris, true),
        ];
    }

    /** Identifiants des biens favoris de l'utilisateur (liste vide pour un visiteur). */
    public static function idsFavoris(?User $utilisateur): array
    {
        return $utilisateur ? $utilisateur->favoris()->pluck('biens.id')->all() : [];
    }

    private static function image(Bien $bien): ?string
    {
        $media = $bien->getFirstMedia('photos');

        if (! $media) {
            return null;
        }

        return $media->hasGeneratedConversion('miniature') ? $media->getUrl('miniature') : $media->getUrl();
    }
}
