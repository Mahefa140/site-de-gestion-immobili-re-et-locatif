<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class DemandeMaintenance extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'demandes_maintenance';

    protected $fillable = ['titre', 'description', 'priorite'];

    protected function casts(): array
    {
        return [
            'resolue_le' => 'datetime',
            'cloturee_le' => 'datetime',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(ContratLocation::class, 'contrat_id');
    }

    public function locataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locataire_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function suivis(): HasMany
    {
        return $this->hasMany(SuiviMaintenance::class, 'demande_id');
    }

    public function registerMediaCollections(): void
    {
        // Photos jointes : disque privé (non accessible publiquement)
        $this->addMediaCollection('photos')->useDisk('local');
    }
}
