<?php

namespace App\Console\Commands;

use App\Models\ContratLocation;
use App\Models\EcheanceLoyer;
use App\Services\CycleContrat;
use App\Services\GenerateurEcheances;
use Illuminate\Console\Command;

class MaintenirContrats extends Command
{
    protected $signature = 'contrats:maintenir';

    protected $description = 'Expire les contrats terminés, génère les échéances des 12 prochains mois et marque les retards.';

    public function handle(CycleContrat $cycle, GenerateurEcheances $echeances): int
    {
        $expires = 0;
        ContratLocation::query()
            ->whereIn('statut', ['actif', 'en_preavis'])
            ->whereNotNull('date_fin')->whereDate('date_fin', '<', today())
            ->each(function (ContratLocation $contrat) use ($cycle, &$expires) {
                $cycle->expirer($contrat);
                $expires++;
            });

        $creees = 0;
        ContratLocation::query()->where('statut', 'actif')->each(function (ContratLocation $contrat) use ($echeances, &$creees) {
            $creees += $echeances->generer($contrat);
        });

        // Échéance non payée dont la date limite est dépassée → en retard (une échéance partielle reste « partielle »)
        $retards = EcheanceLoyer::query()
            ->where('statut', 'a_payer')->whereDate('date_limite', '<', today())
            ->update(['statut' => 'en_retard', 'updated_at' => now()]);

        $this->info("{$expires} contrat(s) expiré(s), {$creees} échéance(s) créée(s), {$retards} échéance(s) en retard.");

        return self::SUCCESS;
    }
}
