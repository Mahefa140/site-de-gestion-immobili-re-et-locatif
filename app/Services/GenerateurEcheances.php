<?php

namespace App\Services;

use App\Models\ContratLocation;
use App\Models\EcheanceLoyer;
use Carbon\CarbonInterface;

/**
 * Génère les échéances de loyer d'un contrat selon sa périodicité.
 * Chaque échéance = loyer + charges pour une période ; la clé unique (contrat, début de période)
 * empêche tout doublon, même si la génération est relancée.
 */
class GenerateurEcheances
{
    private const PAS_EN_MOIS = ['mensuelle' => 1, 'trimestrielle' => 3, 'semestrielle' => 6, 'annuelle' => 12];

    /** @return int nombre d'échéances créées */
    public function generer(ContratLocation $contrat, ?CarbonInterface $horizon = null): int
    {
        $horizon ??= now()->addMonths(12)->endOfDay();
        $pas = self::PAS_EN_MOIS[$contrat->periodicite] ?? 1;
        $debut = $contrat->date_debut->copy()->startOfDay();
        $fin = $contrat->date_fin?->copy()->endOfDay();
        $montant = number_format((float) $contrat->loyer + (float) $contrat->charges, 2, '.', '');
        $crees = 0;

        for ($n = 0; $n < 600; $n++) {
            // Chaque période se calcule depuis la date de début (pas de dérive de fin de mois)
            $periodeDebut = $debut->copy()->addMonthsNoOverflow($n * $pas);

            if ($periodeDebut->gt($horizon) || ($fin && $periodeDebut->gt($fin))) {
                break;
            }

            $periodeFin = $debut->copy()->addMonthsNoOverflow(($n + 1) * $pas)->subDay()->startOfDay();
            if ($fin && $periodeFin->gt($fin)) {
                $periodeFin = $fin->copy()->startOfDay();
            }

            $existe = EcheanceLoyer::query()
                ->where('contrat_id', $contrat->id)
                ->whereDate('periode_debut', $periodeDebut->toDateString())
                ->exists();

            if ($existe) {
                continue;
            }

            // Génération automatique : pas d'événements, donc pas de ligne de journal par échéance
            EcheanceLoyer::withoutEvents(function () use ($contrat, $periodeDebut, $periodeFin, $montant) {
                $echeance = new EcheanceLoyer;
                $echeance->contrat_id = $contrat->id;
                $echeance->periode_debut = $periodeDebut->toDateString();
                $echeance->periode_fin = $periodeFin->toDateString();
                $echeance->date_limite = $this->dateLimite($periodeDebut, (int) $contrat->jour_echeance)->toDateString();
                $echeance->loyer = $contrat->loyer;
                $echeance->charges = $contrat->charges;
                $echeance->montant_du = $montant;
                $echeance->montant_paye = 0;
                $echeance->statut = 'a_payer';
                $echeance->save();
            });

            $crees++;
        }

        return $crees;
    }

    /** Annule les échéances futures NON payées (une échéance déjà payée en partie n'est jamais touchée). */
    public function annulerFutures(ContratLocation $contrat, CarbonInterface $apres): int
    {
        return EcheanceLoyer::query()
            ->where('contrat_id', $contrat->id)
            ->where('statut', 'a_payer')
            ->whereDate('periode_debut', '>', $apres->toDateString())
            ->update(['statut' => 'annulee', 'updated_at' => now()]);
    }

    /** Jour d'échéance du mois de la période ; jamais avant le début de la période. */
    private function dateLimite(CarbonInterface $debut, int $jour): CarbonInterface
    {
        $candidate = $debut->copy()->day(max(1, min(28, $jour)));

        return $candidate->lt($debut) ? $debut->copy() : $candidate;
    }
}
