<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $table = 'conversations';

    protected $fillable = ['sujet'];

    public function bien(): BelongsTo
    {
        return $this->belongsTo(Bien::class, 'bien_id');
    }

    public function contrat(): BelongsTo
    {
        return $this->belongsTo(ContratLocation::class, 'contrat_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'participants_conversation', 'conversation_id', 'utilisateur_id')
            ->withPivot('derniere_lecture_le');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }
}
