<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcheanceLoyer extends Model
{
    use Journalise;

    protected $table = 'echeances_loyer';

    // Alimenté par le serveur uniquement (jamais directement par une requête HTTP).
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'periode_debut' => 'date',
            'periode_fin' => 'date',
            'date_limite' => 'date',
            'loyer' => 'decimal:2',
            'charges' => 'decimal:2',
            'montant_du' => 'decimal:2',
            'montant_paye' => 'decimal:2',
        ];
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(ContratLocation::class, 'contrat_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'echeance_id');
    }
}
