<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notification interne (table "notifications") envoyée au propriétaire après une décision.
 * Le contenu reste volontairement sobre : aucune donnée confidentielle.
 */
class AnnonceModereeNotification extends Notification
{
    /** @param string $decision publiee | refusee | suspendue | reactivee */
    public function __construct(
        public int $bienId,
        public string $titre,
        public string $decision,
        public ?string $motif = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $message = match ($this->decision) {
            'publiee'   => "Votre annonce « {$this->titre} » est publiée.",
            'reactivee' => "Votre annonce « {$this->titre} » est de nouveau publiée.",
            'refusee'   => "Votre annonce « {$this->titre} » a été refusée.",
            'suspendue' => "Votre annonce « {$this->titre} » a été suspendue.",
            default     => "Votre annonce « {$this->titre} » a été mise à jour.",
        };

        return [
            'type'     => 'annonce_moderee',
            'bien_id'  => $this->bienId,
            'decision' => $this->decision,
            'message'  => $message,
            'motif'    => $this->motif,
        ];
    }
}
