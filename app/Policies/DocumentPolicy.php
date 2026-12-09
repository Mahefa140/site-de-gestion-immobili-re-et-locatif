<?php

namespace App\Policies;

use App\Models\Candidature;
use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Pièces justificatives : accessibles uniquement aux personnes habilitées.
 * Candidature : le candidat et le propriétaire du bien concerné. Pas l'administration par défaut.
 */
class DocumentPolicy
{
    public function view(User $user, Document $document): Response
    {
        if ($document->documentable_type === (new Candidature)->getMorphClass()) {
            $candidature = $document->documentable;

            if ($candidature instanceof Candidature
                && ($user->id === $candidature->candidat_id || $user->id === $candidature->bien?->proprietaire_id)) {
                return Response::allow();
            }
        }

        // Tout le reste : 404, on ne révèle pas l'existence du document
        return Response::denyAsNotFound();
    }
}
