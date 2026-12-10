<?php

namespace App\Policies;

use App\Models\ContratLocation;
use App\Models\EcheanceLoyer;
use App\Models\Paiement;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PaiementPolicy
{
    /** Le propriétaire consulte la liste des paiements de SES contrats. */
    public function viewAny(User $user): bool
    {
        return $user->estActif() && $user->can('paiements.valider');
    }

    /** Le locataire déclare un paiement sur une échéance de SON contrat, tant qu'elle est à payer. */
    public function declarer(User $user, EcheanceLoyer $echeance): Response
    {
        $contrat = $echeance->contrat;

        if (! $contrat || $contrat->locataire_id !== $user->id || in_array($contrat->statut, ['brouillon', 'annule'], true)) {
            return Response::denyAsNotFound();
        }

        if (! $user->estActif()) {
            return Response::deny('Votre compte ne permet pas cette action.');
        }

        return in_array($echeance->statut, ['annulee', 'payee'], true)
            ? Response::deny('Cette échéance n\'est pas à payer.')
            : Response::allow();
    }

    /** Valider ou rejeter : uniquement le propriétaire du contrat concerné. */
    public function traiter(User $user, Paiement $paiement): Response
    {
        $contrat = $paiement->contrat;

        if (! $contrat || $contrat->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('paiements.valider'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }

    public function enregistrer(User $user, ContratLocation $contrat): Response
    {
        if ($contrat->proprietaire_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return ($user->estActif() && $user->can('paiements.valider'))
            ? Response::allow()
            : Response::deny('Action non autorisée.');
    }

    /** Justificatif : celui qui l'a déposé (locataire) et le propriétaire du contrat. */
    public function voirJustificatif(User $user, Paiement $paiement): Response
    {
        $contrat = $paiement->contrat;

        if ($contrat && ($user->id === $contrat->proprietaire_id || $user->id === $contrat->locataire_id)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
