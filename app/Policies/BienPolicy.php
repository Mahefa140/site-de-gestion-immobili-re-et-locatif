<?php

namespace App\Policies;

use App\Models\Bien;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Règle d'or : une PERMISSION dit quelle action est permise, la POLICY vérifie
 * que la ressource appartient bien à l'utilisateur.
 * Un propriétaire qui vise le bien d'un autre reçoit une 404 (on ne révèle pas son existence).
 */
class BienPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estActif() && $user->can('biens.creer');
    }

    public function view(User $user, Bien $bien): Response
    {
        if ($user->can('biens.voir_tous') || $user->id === $bien->proprietaire_id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->estActif() && $user->can('biens.creer');
    }

    public function update(User $user, Bien $bien): Response
    {
        if ($user->id !== $bien->proprietaire_id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('biens.modifier'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }

    /** Un bien ne se supprime pas : il s'archive (historique contractuel conservé). */
    public function archive(User $user, Bien $bien): Response
    {
        return $this->update($user, $bien);
    }
}
