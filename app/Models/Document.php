<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use SoftDeletes;

    protected $table = 'documents';

    // Alimenté par le serveur uniquement (jamais directement par une requête HTTP).
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'conserver_jusqu_au' => 'date',
        ];
    }

    public function deposePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'depose_par');
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }
}
