<?php

namespace App\Services;

use App\Models\ContratLocation;
use App\Models\EcheanceLoyer;
use App\Models\Paiement;
use App\Models\Quittance;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Règles financières :
 *  - un paiement DÉCLARÉ n'est jamais considéré comme encaissé ;
 *  - seul un paiement VALIDÉ compte dans le solde d'une échéance ;
 *  - la quittance n'est émise qu'à la validation (ou à la saisie directe par le propriétaire) ;
 *  - aucune ligne financière n'est supprimée : on change son statut (journal d'audit).
 * Les méthodes de décision renvoient [message d'erreur ou null, quittance ou null].
 */
class ServicePaiements
{
    /** Solde restant d'une échéance = montant dû − paiements VALIDÉS. */
    public function reste(EcheanceLoyer $echeance): float
    {
        $valide = (float) Paiement::query()->where('echeance_id', $echeance->id)->where('statut', 'valide')->sum('montant');

        return round((float) $echeance->montant_du - $valide, 2);
    }

    /** Recalcule montant payé et statut de l'échéance à partir des seuls paiements validés. */
    public function recalculer(EcheanceLoyer $echeance): void
    {
        if ($echeance->statut === 'annulee') {
            return;
        }

        $paye = round((float) Paiement::query()->where('echeance_id', $echeance->id)->where('statut', 'valide')->sum('montant'), 2);
        $du = round((float) $echeance->montant_du, 2);

        $echeance->montant_paye = number_format($paye, 2, '.', '');
        $echeance->statut = match (true) {
            $paye >= $du                          => 'payee',
            $paye > 0                             => 'partielle',
            $echeance->date_limite->lt(today())   => 'en_retard',
            default                               => 'a_payer',
        };
        $echeance->save();
    }

    /** @return array{0: ?string, 1: ?Quittance} */
    public function valider(Paiement $paiement, User $par): array
    {
        return DB::transaction(function () use ($paiement, $par) {
            $p = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if (! in_array($p->statut, ['declare', 'en_verification'], true)) {
                return ['Ce paiement a déjà été traité.', null];
            }

            $echeance = EcheanceLoyer::query()->lockForUpdate()->find($p->echeance_id);

            if (! $echeance || $echeance->statut === 'annulee') {
                return ['Cette échéance est annulée : le paiement ne peut pas être validé.', null];
            }
            if (round((float) $p->montant, 2) > $this->reste($echeance) + 0.001) {
                return ['Le montant dépasse le solde restant de l\'échéance (un autre paiement a déjà été validé).', null];
            }

            $p->statut = 'valide';
            $p->valide_par = $par->id;
            $p->valide_le = now();
            $p->motif_rejet = null;
            $p->save();

            $this->recalculer($echeance);

            return [null, $this->creerQuittance($p, $par)];
        });
    }

    /** @return array{0: ?string, 1: null} */
    public function rejeter(Paiement $paiement, User $par, string $motif): array
    {
        return DB::transaction(function () use ($paiement, $par, $motif) {
            $p = Paiement::query()->lockForUpdate()->findOrFail($paiement->id);

            if (! in_array($p->statut, ['declare', 'en_verification'], true)) {
                return ['Ce paiement a déjà été traité.', null];
            }

            $p->statut = 'rejete';
            $p->valide_par = $par->id;
            $p->valide_le = now();
            $p->motif_rejet = $motif;
            $p->save();

            return [null, null];
        });
    }

    /** Paiement reçu en main propre ou hors plateforme, saisi par le propriétaire : validé d'emblée. */
    public function enregistrerParProprietaire(ContratLocation $contrat, EcheanceLoyer $echeance, array $donnees, User $par): array
    {
        return DB::transaction(function () use ($contrat, $echeance, $donnees, $par) {
            $e = EcheanceLoyer::query()->lockForUpdate()->findOrFail($echeance->id);

            if ($e->contrat_id !== $contrat->id) {
                return ['Échéance invalide pour ce contrat.', null];
            }
            if (in_array($e->statut, ['annulee', 'payee'], true)) {
                return ['Cette échéance n\'est pas à payer.', null];
            }
            if (round((float) $donnees['montant'], 2) > $this->reste($e) + 0.001) {
                return ['Le montant dépasse le solde restant de l\'échéance.', null];
            }

            $p = new Paiement($donnees);
            // Champs protégés (hors $fillable) : fixés par le serveur
            $p->contrat_id = $contrat->id;
            $p->echeance_id = $e->id;
            $p->declare_par = $par->id;
            $p->devise = $contrat->devise;
            $p->statut = 'valide';
            $p->valide_par = $par->id;
            $p->valide_le = now();
            $p->save();

            $this->recalculer($e);

            return [null, $this->creerQuittance($p, $par)];
        });
    }

    private function creerQuittance(Paiement $paiement, User $par): Quittance
    {
        $quittance = new Quittance;
        $quittance->paiement_id = $paiement->id;
        $quittance->contrat_id = $paiement->contrat_id;
        $quittance->numero = $this->nouveauNumero();
        $quittance->montant = $paiement->montant;
        $quittance->emise_le = now();
        $quittance->emise_par = $par->id;
        $quittance->save();

        return $quittance;
    }

    private function nouveauNumero(): string
    {
        do {
            $numero = 'QUI-' . now()->format('Y') . '-' . Str::upper(Str::random(8));
        } while (Quittance::query()->where('numero', $numero)->exists());

        return $numero;
    }
}
