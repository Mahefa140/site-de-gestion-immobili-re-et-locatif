<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContratLocation extends Model
{
    use Journalise;

    protected $table = 'contrats_location';

    protected $fillable = ['date_debut', 'date_fin', 'loyer', 'charges', 'depot_garantie', 'devise', 'periodicite', 'jour_echeance', 'preavis_jours', 'conditions_particulieres'];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
            'date_fin' => 'date',
            'date_resiliation' => 'date',
            'loyer' => 'decimal:2',
            'charges' => 'decimal:2',
            'depot_garantie' => 'decimal:2',
            'depot_restitue' => 'decimal:2',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proprietaire_id');
    }

    public function locataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locataire_id');
    }

    public function candidature(): BelongsTo
    {
        return $this->belongsTo(Candidature::class, 'candidature_id');
    }

    public function echeances(): HasMany
    {
        return $this->hasMany(EcheanceLoyer::class, 'contrat_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'contrat_id');
    }

    public function quittances(): HasMany
    {
        return $this->hasMany(Quittance::class, 'contrat_id');
    }

    public function demandesMaintenance(): HasMany
    {
        return $this->hasMany(DemandeMaintenance::class, 'contrat_id');
    }

    public function estActif(): bool
    {
        return $this->statut === 'actif';
    }
}
