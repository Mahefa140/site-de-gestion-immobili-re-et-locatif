<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Décision du propriétaire, signalée au candidat. L'e-mail ne contient ni motif ni donnée personnelle. */
class CandidatureCandidatNotification extends Notification
{
    /** @param string $decision infos_demandees | acceptee | refusee */
    public function __construct(public int $candidatureId, public string $titreBien, public string $decision) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function message(): string
    {
        return match ($this->decision) {
            'infos_demandees' => "Le propriétaire demande des informations complémentaires pour votre candidature sur « {$this->titreBien} ».",
            'acceptee'        => "Votre candidature sur « {$this->titreBien} » a été acceptée.",
            default           => "Votre candidature sur « {$this->titreBien} » n'a pas été retenue.",
        };
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'           => 'candidature_' . $this->decision,
            'candidature_id' => $this->candidatureId,
            'message'        => $this->message(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Mise à jour de votre candidature')
            ->greeting('Bonjour,')
            ->line($this->message())
            ->line('Connectez-vous à votre espace pour consulter le détail.');
    }
}
