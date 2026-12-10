<?php

namespace App\Policies;

use App\Models\Quittance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class QuittancePolicy
{
    /** Une quittance n'est visible que par les deux parties du contrat concerné. */
    public function view(User $user, Quittance $quittance): Response
    {
        $contrat = $quittance->contrat;

        if ($contrat && ($user->id === $contrat->proprietaire_id || $user->id === $contrat->locataire_id)) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }
}
