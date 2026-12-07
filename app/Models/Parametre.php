<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    protected $table = 'parametres';

    protected $fillable = ['cle', 'valeur'];

    /** Lit un paramètre général (ex. : Parametre::valeur('devise_par_defaut', 'MGA')). */
    public static function valeur(string $cle, ?string $defaut = null): ?string
    {
        return static::query()->where('cle', $cle)->value('valeur') ?? $defaut;
    }
}
