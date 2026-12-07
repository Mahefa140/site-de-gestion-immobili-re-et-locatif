<?php

namespace App\Models\Concerns;

use App\Models\Bien;
use App\Models\Candidature;
use App\Models\Conversation;
use App\Models\ContratLocation;
use App\Models\DemandeMaintenance;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Relations métier du modèle User (à ajouter avec : use RelationsImmobilieres;). */
trait RelationsImmobilieres
{
    public function biens(): HasMany
    {
        return $this->hasMany(Bien::class, 'proprietaire_id');
    }

    public function contratsProprietaire(): HasMany
    {
        return $this->hasMany(ContratLocation::class, 'proprietaire_id');
    }

    public function contratsLocataire(): HasMany
    {
        return $this->hasMany(ContratLocation::class, 'locataire_id');
    }

    public function candidatures(): HasMany
    {
        return $this->hasMany(Candidature::class, 'candidat_id');
    }

    public function demandesMaintenance(): HasMany
    {
        return $this->hasMany(DemandeMaintenance::class, 'locataire_id');
    }

    public function favoris(): BelongsToMany
    {
        return $this->belongsToMany(Bien::class, 'favoris', 'utilisateur_id', 'bien_id')->withTimestamps();
    }

    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'participants_conversation', 'utilisateur_id', 'conversation_id')
            ->withPivot('derniere_lecture_le');
    }

    public function estActif(): bool
    {
        return $this->statut === 'actif';
    }
}
