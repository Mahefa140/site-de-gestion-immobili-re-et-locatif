<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DemandeProprietaireTraiteeNotification extends Notification
{
    public function __construct(public bool $acceptee) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'    => 'demande_proprietaire_traitee',
            'message' => $this->acceptee
                ? 'Votre compte propriétaire est validé : vous pouvez publier vos biens.'
                : 'Votre demande pour devenir propriétaire n\'a pas été acceptée.',
        ];
    }
}
