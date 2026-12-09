<?php

namespace App\Policies;

use App\Models\Candidature;
use App\Models\ContratLocation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ContratLocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->estActif() && $user->can('contrats.creer');
    }

    /** Créer un contrat : uniquement depuis une candidature ACCEPTÉE d'un de SES biens. */
    public function creerDepuisCandidature(User $user, Candidature $candidature): Response
    {
        $bien = $candidature->bien;

        if (! $bien || $bien->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        if (! $user->estActif() || ! $user->can('contrats.creer')) {
            return Response::deny('Action non autorisée.');
        }

        // On ne peut pas louer à soi-même
        return $candidature->candidat_id === $user->id
            ? Response::deny('Le locataire ne peut pas être le propriétaire du bien.')
            : Response::allow();
    }

    /** Le propriétaire du contrat le gère ; les autres reçoivent une 404. */
    public function gerer(User $user, ContratLocation $contrat): Response
    {
        if ($contrat->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('contrats.creer'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }

    /** Le locataire consulte SON contrat (jamais un brouillon ni un contrat annulé). */
    public function consulterLocataire(User $user, ContratLocation $contrat): Response
    {
        if ($contrat->locataire_id !== $user->id || in_array($contrat->statut, ['brouillon', 'annule'], true)) {
            return Response::denyAsNotFound();
        }

        return Response::allow();
    }
}
