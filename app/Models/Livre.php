<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Livre extends Model
{
    protected $fillable = [
        'cote',
        'isbn',
        'titre',
        'editeur',
        'annee',
        'categorie_id',
    ];

    protected $casts = [
        'annee' => 'integer',
    ];

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function exemplaires(): HasMany
    {
        return $this->hasMany(Exemplaire::class);
    }

    public function auteurs(): BelongsToMany
    {
        return $this->belongsToMany(Auteur::class, 'livre_auteur');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function exemplaireDisponible(): ?Exemplaire
    {
        return $this->exemplaires()->disponibles()->first();
    }
}
