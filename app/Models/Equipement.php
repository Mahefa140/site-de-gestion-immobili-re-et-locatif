<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Equipement extends Model
{
    protected $table = 'equipements';

    protected $fillable = ['nom', 'icone'];

    public function biens(): BelongsToMany
    {
        return $this->belongsToMany(Bien::class, 'bien_equipement', 'equipement_id', 'bien_id');
    }
}
