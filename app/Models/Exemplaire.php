<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Exemplaire extends Model
{
    protected $fillable = [
        'code_barre',
        'livre_id',
        'etat',
        'statut',
    ];

    public function livre(): BelongsTo
    {
        return $this->belongsTo(Livre::class);
    }

    public function emprunts(): HasMany
    {
        return $this->hasMany(Emprunt::class);
    }

    public function empruntEnCours(): HasOne
    {
        return $this->hasOne(Emprunt::class)->where('statut', 'en_cours');
    }

    public function scopeDisponibles($query)
    {
        return $query->where('statut', 'disponible');
    }
}
