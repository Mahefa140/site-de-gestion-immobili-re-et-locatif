<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail au visiteur après la décision du propriétaire.
 * Volontairement sobre : ni adresse exacte ni coordonnées dans le message.
 */
class VisiteTraiteeNotification extends Notification
{
    /** @param string $decision confirmee | refusee | annulee */
    public function __construct(
        public string $titreBien,
        public string $decision,
        public ?string $dateVisite = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting('Bonjour,');

        return match ($this->decision) {
            'confirmee' => $mail
                ->subject('Votre visite est confirmée')
                ->line("Votre demande de visite pour « {$this->titreBien} » est confirmée le {$this->dateVisite}.")
                ->line('Le propriétaire vous communiquera l\'adresse exacte et les modalités.'),
            'annulee' => $mail
                ->subject('Votre visite est annulée')
                ->line("La visite prévue pour « {$this->titreBien} » a été annulée par le propriétaire."),
            default => $mail
                ->subject('Votre demande de visite')
                ->line("Le propriétaire ne peut pas donner suite à votre demande de visite pour « {$this->titreBien} »."),
        };
    }
}
