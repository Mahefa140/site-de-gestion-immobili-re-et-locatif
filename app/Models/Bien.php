<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Bien extends Model implements HasMedia
{
    use SoftDeletes, InteractsWithMedia;

    protected $table = 'biens';

    protected $fillable = ['categorie_id', 'ville_id', 'titre', 'slug', 'description', 'adresse', 'quartier', 'latitude', 'longitude', 'surface_m2', 'nb_pieces', 'nb_chambres', 'nb_salles_bain', 'est_meuble', 'loyer', 'charges', 'depot_garantie', 'devise', 'periodicite', 'conditions', 'disponible_le'];

    protected function casts(): array
    {
        return [
            'est_meuble' => 'boolean',
            'loyer' => 'decimal:2',
            'charges' => 'decimal:2',
            'depot_garantie' => 'decimal:2',
            'disponible_le' => 'date',
        ];
    }

    public function proprietaire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proprietaire_id');
    }

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(CategorieBien::class, 'categorie_id');
    }

    public function ville(): BelongsTo
    {
        return $this->belongsTo(Ville::class, 'ville_id');
    }

    public function equipements(): BelongsToMany
    {
        return $this->belongsToMany(Equipement::class, 'bien_equipement', 'bien_id', 'equipement_id');
    }

    public function annonces(): HasMany
    {
        return $this->hasMany(Annonce::class, 'bien_id');
    }

    public function visites(): HasMany
    {
        return $this->hasMany(Visite::class, 'bien_id');
    }

    public function candidatures(): HasMany
    {
        return $this->hasMany(Candidature::class, 'bien_id');
    }

    public function contrats(): HasMany
    {
        return $this->hasMany(ContratLocation::class, 'bien_id');
    }

    public function depenses(): HasMany
    {
        return $this->hasMany(Depense::class, 'bien_id');
    }

    public function demandesMaintenance(): HasMany
    {
        return $this->hasMany(DemandeMaintenance::class, 'bien_id');
    }

    public function scopeDisponibles($requete)
    {
        return $requete->where('statut', 'disponible');
    }

    public function registerMediaCollections(): void
    {
        // Photos publiques des annonces
        $this->addMediaCollection('photos')->useDisk('public');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('miniature')
            ->width(400)
            ->performOnCollections('photos');
    }
}
