<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Paiement extends Model
{
    use Journalise;

    protected $table = 'paiements';

    protected $fillable = ['montant', 'devise', 'date_paiement', 'mode', 'reference', 'justificatif_chemin', 'notes'];

    protected function casts(): array
    {
        return [
            'montant' => 'decimal:2',
            'date_paiement' => 'date',
            'valide_le' => 'datetime',
        ];
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(ContratLocation::class, 'contrat_id');
    }

    public function echeance(): BelongsTo
    {
        return $this->belongsTo(EcheanceLoyer::class, 'echeance_id');
    }

    public function declarant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'declare_par');
    }

    public function validateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function quittance(): HasOne
    {
        return $this->hasOne(Quittance::class, 'paiement_id');
    }

    public function estValide(): bool
    {
        return $this->statut === 'valide';
    }
}
