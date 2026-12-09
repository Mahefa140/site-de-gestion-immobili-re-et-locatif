<?php

namespace App\Policies;

use App\Models\Bien;
use App\Models\Candidature;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CandidaturePolicy
{
    /** Tout compte actif peut candidater, sauf sur son propre bien (règle par Policy, pas par rôle). */
    public function deposer(User $user, Bien $bien): Response
    {
        if (! $user->estActif()) {
            return Response::deny('Votre compte ne permet pas cette action.');
        }

        return $user->id === $bien->proprietaire_id
            ? Response::deny('Vous ne pouvez pas candidater sur votre propre bien.')
            : Response::allow();
    }

    /** Le candidat consulte SES candidatures uniquement. */
    public function consulter(User $user, Candidature $candidature): Response
    {
        return $user->id === $candidature->candidat_id ? Response::allow() : Response::denyAsNotFound();
    }

    /** Le candidat peut compléter ou retirer tant que la candidature est ouverte. */
    public function modifier(User $user, Candidature $candidature): Response
    {
        $consulter = $this->consulter($user, $candidature);
        if ($consulter->denied()) {
            return $consulter;
        }

        return in_array($candidature->statut, ['deposee', 'infos_demandees'], true)
            ? Response::allow()
            : Response::deny('Cette candidature ne peut plus être modifiée.');
    }

    public function viewAny(User $user): bool
    {
        return $user->estActif() && $user->can('candidatures.traiter');
    }

    /** Le propriétaire du bien concerné examine et décide ; les autres reçoivent une 404. */
    public function examiner(User $user, Candidature $candidature): Response
    {
        $bien = $candidature->bien;

        if (! $bien || $bien->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('candidatures.traiter'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }
}
