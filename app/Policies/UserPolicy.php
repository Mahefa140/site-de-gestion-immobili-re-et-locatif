<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Gestion des comptes (administration). Sans permission : 404, l'espace n'existe pas.
 * Un administrateur ne peut pas modifier son propre compte ici (pas de verrouillage accidentel).
 */
class UserPolicy
{
    public function viewAny(User $user): Response
    {
        return ($user->estActif() && $user->can('utilisateurs.gerer'))
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function gerer(User $admin, User $cible): Response
    {
        if (! $admin->estActif() || ! $admin->can('utilisateurs.gerer')) {
            return Response::denyAsNotFound();
        }

        return $admin->id === $cible->id
            ? Response::deny('Vous ne pouvez pas modifier votre propre compte depuis cette page.')
            : Response::allow();
    }

    public function attribuerRoles(User $admin, User $cible): Response
    {
        if (! $admin->estActif() || ! $admin->can('roles.attribuer')) {
            return Response::denyAsNotFound();
        }

        return $admin->id === $cible->id
            ? Response::deny('Vous ne pouvez pas modifier vos propres rôles.')
            : Response::allow();
    }
}
