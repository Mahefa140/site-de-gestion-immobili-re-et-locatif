<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ville extends Model
{
    protected $table = 'villes';

    protected $fillable = ['nom', 'region', 'latitude', 'longitude', 'est_active'];

    protected function casts(): array
    {
        return [
            'est_active' => 'boolean',
        ];
    }

    public function biens(): HasMany
    {
        return $this->hasMany(Bien::class, 'ville_id');
    }
}
