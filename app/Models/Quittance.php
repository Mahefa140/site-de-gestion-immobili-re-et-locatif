<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quittance extends Model
{
    use Journalise;

    protected $table = 'quittances';

    // Alimenté par le serveur uniquement (jamais directement par une requête HTTP).
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'emise_le' => 'datetime',
        ];
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(ContratLocation::class, 'contrat_id');
    }

    public function emetteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emise_par');
    }
}
