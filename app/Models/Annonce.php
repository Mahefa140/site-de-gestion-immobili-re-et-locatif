<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Annonce extends Model
{
    use Journalise;

    protected $table = 'annonces';

    protected $fillable = ['titre', 'contenu'];

    protected function casts(): array
    {
        return [
            'est_mise_en_avant' => 'boolean',
            'soumise_le' => 'datetime',
            'examinee_le' => 'datetime',
            'publiee_le' => 'datetime',
            'expire_le' => 'datetime',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function examinateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examinee_par');
    }

    public function signalements(): HasMany
    {
        return $this->hasMany(SignalementAnnonce::class, 'annonce_id');
    }

    /** Annonces visibles par le public : publiées et non expirées. */
    public function scopePubliees($requete)
    {
        return $requete->where('statut', 'publiee')
            ->where(fn ($q) => $q->whereNull('expire_le')->orWhere('expire_le', '>', now()));
    }
}
