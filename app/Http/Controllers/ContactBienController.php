<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\Visite;
use App\Notifications\NouvelleDemandeVisiteNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Demandes des visiteurs (avec ou sans compte) sur un bien du catalogue public. */
class ContactBienController
{
    public function visite(Request $request, Bien $bien): RedirectResponse
    {
        // Seuls les biens réellement visibles au public peuvent recevoir une demande
        abort_unless($bien->statut === 'disponible' && $bien->annonces()->publiees()->exists(), 404);

        $utilisateur = $request->user();

        if ($utilisateur && $utilisateur->id === $bien->proprietaire_id) {
            return back()->withErrors(['nom_visiteur' => 'Vous ne pouvez pas demander une visite de votre propre bien.']);
        }

        $messageSucces = 'Demande envoyée. Le propriétaire vous répondra par e-mail ou par téléphone.';

        // Champ piège (invisible pour un humain) : un robot le remplit. On feint le succès sans rien enregistrer.
        if (filled($request->input('site_web'))) {
            return back()->with('succes', $messageSucces);
        }

        $donnees = $request->validate([
            'nom_visiteur'       => ['required', 'string', 'max:150'],
            'email_visiteur'     => ['required', 'email:rfc', 'max:255'],
            'telephone_visiteur' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s.\-]{6,30}$/'],
            'message'            => ['nullable', 'string', 'max:1000'],
            'souhait_debut'      => ['required', 'date', 'after:now', 'before:+6 months'],
            'souhait_fin'        => ['nullable', 'date', 'after:souhait_debut'],
            'consentement'       => ['accepted'],
        ], [
            'required'                  => 'Ce champ est obligatoire.',
            'email'                     => 'Saisissez une adresse e-mail valide.',
            'regex'                     => 'Numéro de téléphone invalide.',
            'souhait_debut.after'       => 'Choisissez une date et une heure à venir.',
            'souhait_debut.before'      => 'Choisissez une date dans les six prochains mois.',
            'souhait_fin.after'         => 'L\'heure de fin doit suivre l\'heure de début.',
            'consentement.accepted'     => 'Vous devez accepter que vos coordonnées soient transmises au propriétaire.',
        ]);

        $email = mb_strtolower($donnees['email_visiteur']);

        $doublon = Visite::query()
            ->where('bien_id', $bien->id)
            ->where('email_visiteur', $email)
            ->where('statut', 'en_attente')
            ->where('created_at', '>=', now()->subDay())
            ->exists();

        if ($doublon) {
            return back()->withErrors(['email_visiteur' => 'Une demande est déjà en cours pour ce bien avec cette adresse e-mail.']);
        }

        $visite = new Visite(array_merge($donnees, ['email_visiteur' => $email, 'consentement' => true]));
        // Champs protégés (hors $fillable) : fixés par le serveur
        $visite->bien_id = $bien->id;
        $visite->utilisateur_id = $utilisateur?->id;
        $visite->statut = 'en_attente';
        $visite->save();

        $bien->proprietaire?->notify(new NouvelleDemandeVisiteNotification($bien->id, $bien->titre));

        return back()->with('succes', $messageSucces);
    }
}
