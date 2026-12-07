<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuiviMaintenance extends Model
{
    protected $table = 'suivis_maintenance';

    // Alimenté par le serveur uniquement (jamais directement par une requête HTTP).
    protected $guarded = [];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(DemandeMaintenance::class, 'demande_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }
}
