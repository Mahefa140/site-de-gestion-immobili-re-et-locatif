<?php

namespace App\Policies;

use App\Models\Annonce;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AnnoncePolicy
{
    /** Le propriétaire du bien soumet son annonce à validation. */
    public function soumettre(User $user, Annonce $annonce): Response
    {
        $bien = $annonce->bien;

        if (! $bien || $user->id !== $bien->proprietaire_id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('annonces.soumettre'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }

    /**
     * Modération (administration). Sans la permission, l'espace n'existe pas :
     * on répond 404 plutôt que 403 pour ne pas révéler l'adresse de l'administration.
     */
    public function moderer(User $user): Response
    {
        return ($user->estActif() && $user->can('annonces.moderer'))
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
