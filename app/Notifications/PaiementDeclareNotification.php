<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Au propriétaire : un locataire a déclaré un paiement à vérifier (aucun montant dans le message). */
class PaiementDeclareNotification extends Notification
{
    public function __construct(public int $paiementId, public string $titreBien) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'paiement_declare',
            'paiement_id' => $this->paiementId,
            'message'     => "Un paiement est à vérifier pour « {$this->titreBien} ».",
        ];
    }
}
