<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notification interne pour les administrateurs. */
class NouvelleDemandeProprietaireNotification extends Notification
{
    public function __construct(public int $utilisateurId, public string $nom) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'           => 'demande_proprietaire',
            'utilisateur_id' => $this->utilisateurId,
            'message'        => "{$this->nom} demande à devenir propriétaire.",
        ];
    }
}
