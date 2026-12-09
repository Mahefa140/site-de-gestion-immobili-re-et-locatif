<?php

namespace App\Models;

use App\Models\Concerns\Journalise;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Candidature extends Model
{
    use Journalise;

    protected $table = 'candidatures';

    protected $fillable = ['message', 'date_emmenagement_souhaitee', 'nb_occupants', 'profession'];

    protected function casts(): array
    {
        return [
            'date_emmenagement_souhaitee' => 'date',
            'decidee_le' => 'datetime',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function candidat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'candidat_id');
    }

    public function decideur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decidee_par');
    }

    public function contrat(): HasOne
    {
        return $this->hasOne(ContratLocation::class, 'candidature_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    /**
     * Journal d'audit : uniquement les champs de décision.
     * Le message, la profession et les pièces du candidat ne sont JAMAIS recopiés dans le journal.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['statut', 'motif_decision', 'decidee_par', 'decidee_le'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName($this->getTable());
    }
}
