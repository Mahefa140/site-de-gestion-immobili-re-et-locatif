<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Journal d'audit : enregistre qui a modifié quoi (anciennes et nouvelles valeurs).
 * Centralisé ici : si l'API d'Activitylog change, on corrige ce seul fichier.
 */
trait Journalise
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($this->getTable());
    }
}
