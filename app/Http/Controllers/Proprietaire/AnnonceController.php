<?php

namespace App\Http\Controllers\Proprietaire;

use App\Models\Bien;
use App\Models\Parametre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class AnnonceController
{
    /** Transition autorisée côté serveur : brouillon / refusée  →  en attente (ou publiée si pas de modération). */
    public function soumettre(Bien $bien): RedirectResponse
    {
        $annonce = $bien->annonces()->latest('id')->first();
        abort_if($annonce === null, 404);

        Gate::authorize('soumettre', $annonce);

        if (! in_array($annonce->statut, ['brouillon', 'refusee'], true)) {
            return back()->withErrors(['annonce' => 'Cette annonce ne peut pas être soumise dans son état actuel.']);
        }

        $manques = [];
        if ($bien->getMedia('photos')->isEmpty()) {
            $manques[] = 'au moins une photo';
        }
        if (blank($annonce->contenu)) {
            $manques[] = 'une description';
        }
        if ((float) $bien->loyer <= 0) {
            $manques[] = 'un loyer supérieur à 0';
        }
        if ($manques) {
            return back()->withErrors(['annonce' => 'Pour soumettre l\'annonce, il faut : ' . implode(', ', $manques) . '.']);
        }

        $moderation = Parametre::valeur('moderation_activee', '1') === '1';

        $annonce->statut = $moderation ? 'en_attente' : 'publiee';
        $annonce->soumise_le = now();
        $annonce->motif_refus = null;
        if (! $moderation) {
            $annonce->publiee_le = now();
        }
        $annonce->save();

        return back()->with('succes', $moderation
            ? 'Annonce soumise : un administrateur doit la valider avant sa publication.'
            : 'Annonce publiée.');
    }
}
