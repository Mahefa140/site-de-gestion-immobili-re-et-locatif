<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategorieBien extends Model
{
    protected $table = 'categories_biens';

    protected $fillable = ['nom', 'slug', 'description', 'est_active'];

    protected function casts(): array
    {
        return [
            'est_active' => 'boolean',
        ];
    }

    public function biens(): HasMany
    {
        return $this->hasMany(Bien::class, 'categorie_id');
    }
}
