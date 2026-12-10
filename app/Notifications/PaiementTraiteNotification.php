<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Au locataire : paiement validé (quittance disponible) ou rejeté. E-mail sobre, sans montant ni motif. */
class PaiementTraiteNotification extends Notification
{
    public function __construct(public int $paiementId, public string $titreBien, public bool $valide) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function message(): string
    {
        return $this->valide
            ? "Votre paiement pour « {$this->titreBien} » a été validé. Votre quittance est disponible."
            : "Votre paiement pour « {$this->titreBien} » n'a pas été validé. Consultez votre espace pour le motif.";
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => $this->valide ? 'paiement_valide' : 'paiement_rejete', 'paiement_id' => $this->paiementId, 'message' => $this->message()];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre paiement de loyer')
            ->greeting('Bonjour,')
            ->line($this->message())
            ->line('Connectez-vous à votre espace pour consulter le détail.');
    }
}
