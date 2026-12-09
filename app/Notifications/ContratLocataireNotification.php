<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Information sobre au locataire (aucun montant ni donnée personnelle dans l'e-mail). */
class ContratLocataireNotification extends Notification
{
    /** @param string $evenement actif | preavis | resilie */
    public function __construct(public int $contratId, public string $titreBien, public string $evenement) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function message(): string
    {
        return match ($this->evenement) {
            'actif'   => "Votre contrat de location pour « {$this->titreBien} » est actif.",
            'preavis' => "Un préavis a été enregistré sur votre contrat pour « {$this->titreBien} ».",
            default   => "Votre contrat de location pour « {$this->titreBien} » a été résilié.",
        };
    }

    public function toArray(object $notifiable): array
    {
        return ['type' => 'contrat_' . $this->evenement, 'contrat_id' => $this->contratId, 'message' => $this->message()];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre contrat de location')
            ->greeting('Bonjour,')
            ->line($this->message())
            ->line('Connectez-vous à votre espace pour consulter le détail.');
    }
}
