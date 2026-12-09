<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notification interne au propriétaire : nouvelle candidature ou candidature complétée. */
class CandidatureProprietaireNotification extends Notification
{
    /** @param string $evenement deposee | completee */
    public function __construct(public int $candidatureId, public string $titreBien, public string $evenement) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'           => 'candidature_' . $this->evenement,
            'candidature_id' => $this->candidatureId,
            'message'        => $this->evenement === 'completee'
                ? "Une candidature pour « {$this->titreBien} » a été complétée."
                : "Nouvelle candidature pour « {$this->titreBien} ».",
        ];
    }
}
