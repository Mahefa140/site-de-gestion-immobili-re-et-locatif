<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visite extends Model
{
    protected $table = 'visites';

    protected $fillable = ['nom_visiteur', 'email_visiteur', 'telephone_visiteur', 'message', 'souhait_debut', 'souhait_fin', 'consentement'];

    protected function casts(): array
    {
        return [
            'souhait_debut' => 'datetime',
            'souhait_fin' => 'datetime',
            'confirmee_le' => 'datetime',
            'consentement' => 'boolean',
        ];
    }

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'utilisateur_id');
    }

    public function traitePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par');
    }
}
