<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\NouvelleDemandeProprietaireNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Devenir propriétaire » : l'utilisateur DEMANDE ; seul un administrateur accorde le rôle.
 * Le rôle n'est jamais attribué depuis un formulaire public.
 */
class DemandeProprietaireController
{
    public function create(Request $request): Response|RedirectResponse
    {
        $utilisateur = $request->user();

        if ($utilisateur->hasRole('proprietaire')) {
            return to_route('proprietaire.biens.index');
        }

        return Inertia::render('compte/DevenirProprietaire', [
            'telephone'  => $utilisateur->telephone,
            'adresse'    => $utilisateur->adresse,
            'demande_le' => $utilisateur->demande_proprietaire_le,
            'succes'     => session('succes'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $utilisateur = $request->user();

        abort_if($utilisateur->statut !== 'actif', 403);

        if ($utilisateur->hasRole('proprietaire')) {
            return to_route('proprietaire.biens.index');
        }

        if ($utilisateur->demande_proprietaire_le !== null) {
            return back()->withErrors(['telephone' => 'Votre demande est déjà en cours d\'examen.']);
        }

        $donnees = $request->validate([
            'telephone'  => ['required', 'string', 'max:30', 'regex:/^[0-9+()\s.\-]{6,30}$/'],
            'adresse'    => ['nullable', 'string', 'max:255'],
            'conditions' => ['accepted'],
        ], [
            'telephone.required'  => 'Le téléphone est obligatoire pour être contacté par les visiteurs.',
            'telephone.regex'     => 'Numéro de téléphone invalide.',
            'conditions.accepted' => 'Vous devez accepter de publier des informations exactes sur vos biens.',
        ]);

        $utilisateur->forceFill([
            'telephone'               => $donnees['telephone'],
            'adresse'                 => $donnees['adresse'] ?? null,
            'demande_proprietaire_le' => now(),
        ])->save();

        $administrateurs = User::role('admin')->where('statut', 'actif')->get();
        Notification::send($administrateurs, new NouvelleDemandeProprietaireNotification($utilisateur->id, $utilisateur->name));

        return back()->with('succes', 'Demande envoyée. Un administrateur va l\'examiner.');
    }
}
