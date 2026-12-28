<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    protected $fillable = ['nom', 'duree_pret_jours'];

    protected $casts = [
        'duree_pret_jours' => 'integer',
    ];

    public function livres(): HasMany
    {
        return $this->hasMany(Livre::class);
    }
}
