<?php

namespace App\Services;

use App\Models\Bien;
use App\Models\ContratLocation;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Cycle de vie d'un contrat : brouillon → actif → préavis → résilié / expiré (ou annulé).
 * Chaque méthode renvoie NULL si tout va bien, ou un message d'erreur lisible.
 */
class CycleContrat
{
    public function __construct(private GenerateurEcheances $echeances) {}

    /** Un autre contrat ACTIF couvre-t-il déjà la même période pour ce bien ? */
    public function chevauche(ContratLocation $contrat): bool
    {
        return ContratLocation::query()
            ->where('bien_id', $contrat->bien_id)
            ->when($contrat->id, fn ($q, $id) => $q->whereKeyNot($id))
            ->whereIn('statut', ['actif', 'en_preavis'])
            ->whereDate('date_debut', '<=', $contrat->date_fin?->toDateString() ?? '9999-12-31')
            ->where(fn ($q) => $q->whereNull('date_fin')->orWhereDate('date_fin', '>=', $contrat->date_debut->toDateString()))
            ->exists();
    }

    public function activer(ContratLocation $contrat): ?string
    {
        return DB::transaction(function () use ($contrat) {
            // Verrous : deux activations simultanées sur le même bien sont impossibles
            $bien = Bien::query()->lockForUpdate()->find($contrat->bien_id);
            $c = ContratLocation::query()->lockForUpdate()->with('locataire')->findOrFail($contrat->id);

            if ($c->statut !== 'brouillon') {
                return 'Ce contrat n\'est plus un brouillon.';
            }
            if (! $bien || $bien->statut !== 'disponible') {
                return 'Le bien n\'est pas disponible pour une nouvelle location.';
            }
            if ($this->chevauche($c)) {
                return 'Un autre contrat actif couvre déjà cette période pour ce bien.';
            }

            $c->statut = 'actif';
            $c->save();

            $bien->statut = 'loue';
            $bien->save();

            $c->locataire?->assignRole('locataire');
            $this->echeances->generer($c);

            return null;
        });
    }

    public function donnerPreavis(ContratLocation $contrat, CarbonInterface $dateFin): ?string
    {
        return DB::transaction(function () use ($contrat, $dateFin) {
            $c = ContratLocation::query()->lockForUpdate()->findOrFail($contrat->id);

            if ($c->statut !== 'actif') {
                return 'Seul un contrat actif peut faire l\'objet d\'un préavis.';
            }
            if ($dateFin->lt($c->date_debut)) {
                return 'La date de fin ne peut pas précéder le début du contrat.';
            }

            $c->date_fin = $dateFin->toDateString();
            $c->statut = 'en_preavis';
            $c->save();

            Bien::query()->whereKey($c->bien_id)->update(['statut' => 'en_preavis', 'updated_at' => now()]);
            $this->echeances->annulerFutures($c, $dateFin);

            return null;
        });
    }

    public function resilier(ContratLocation $contrat, string $motif): ?string
    {
        return DB::transaction(function () use ($contrat, $motif) {
            $c = ContratLocation::query()->lockForUpdate()->findOrFail($contrat->id);

            if (! in_array($c->statut, ['actif', 'en_preavis'], true)) {
                return 'Ce contrat n\'est plus en cours.';
            }

            $c->statut = 'resilie';
            $c->date_resiliation = today()->toDateString();
            $c->motif_resiliation = $motif;
            $c->save();

            $this->echeances->annulerFutures($c, today());
            $this->liberer($c);

            return null;
        });
    }

    /** Fin naturelle (date de fin dépassée) : utilisé par la tâche quotidienne. */
    public function expirer(ContratLocation $contrat): void
    {
        DB::transaction(function () use ($contrat) {
            $c = ContratLocation::query()->lockForUpdate()->findOrFail($contrat->id);

            if (! in_array($c->statut, ['actif', 'en_preavis'], true)) {
                return;
            }

            $c->statut = 'expire';
            $c->save();

            $this->echeances->annulerFutures($c, $c->date_fin ?? today());
            $this->liberer($c);
        });
    }

    public function annuler(ContratLocation $contrat): ?string
    {
        if ($contrat->statut !== 'brouillon') {
            return 'Seul un brouillon peut être annulé : un contrat actif se résilie.';
        }

        $contrat->statut = 'annule';
        $contrat->save();

        return null;
    }

    /** Le bien redevient disponible et le locataire perd le rôle, s'il n'a plus aucun contrat en cours. */
    private function liberer(ContratLocation $contrat): void
    {
        $autreSurLeBien = ContratLocation::query()
            ->where('bien_id', $contrat->bien_id)->whereKeyNot($contrat->id)
            ->whereIn('statut', ['actif', 'en_preavis'])->exists();

        if (! $autreSurLeBien) {
            Bien::query()->whereKey($contrat->bien_id)->whereIn('statut', ['loue', 'en_preavis'])
                ->update(['statut' => 'disponible', 'updated_at' => now()]);
        }

        $autreContratLocataire = ContratLocation::query()
            ->where('locataire_id', $contrat->locataire_id)->whereKeyNot($contrat->id)
            ->whereIn('statut', ['actif', 'en_preavis'])->exists();

        if (! $autreContratLocataire) {
            $contrat->locataire?->removeRole('locataire');
        }
    }
}
