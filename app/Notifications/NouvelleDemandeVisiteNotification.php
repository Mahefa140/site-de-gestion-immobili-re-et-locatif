<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notification interne pour le propriétaire (aucune coordonnée du visiteur dans le contenu). */
class NouvelleDemandeVisiteNotification extends Notification
{
    public function __construct(public int $bienId, public string $titreBien) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'    => 'visite_demandee',
            'bien_id' => $this->bienId,
            'message' => "Nouvelle demande de visite pour « {$this->titreBien} ».",
        ];
    }
}
