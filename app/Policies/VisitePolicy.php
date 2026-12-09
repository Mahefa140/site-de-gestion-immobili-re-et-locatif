<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visite;
use Illuminate\Auth\Access\Response;

class VisitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estActif() && $user->can('visites.gerer');
    }

    /** Seul le propriétaire du bien concerné traite la demande ; les autres reçoivent une 404. */
    public function traiter(User $user, Visite $visite): Response
    {
        $bien = $visite->bien;

        if (! $bien || $bien->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('visites.gerer'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }
}
