<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sanction extends Model
{
    protected $fillable = [
        'adherent_id',
        'emprunt_id',
        'type',
        'date_debut',
        'date_fin',
        'motif',
        'levee',
        'levee_par',
        'date_levee',
        'motif_levee',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'levee' => 'boolean',
        'date_levee' => 'datetime',
        'type' => 'string',
    ];

    public function adherent(): BelongsTo
    {
        return $this->belongsTo(Adherent::class);
    }

    public function emprunt(): BelongsTo
    {
        return $this->belongsTo(Emprunt::class);
    }

    public function leveePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'levee_par');
    }

    public function estExclusion(): bool
    {
        return $this->type === 'exclusion';
    }

    public function estActive(): bool
    {
        if ($this->levee) {
            return false;
        }

        return $this->date_fin === null || $this->date_fin->isToday() || $this->date_fin->isFuture();
    }
}
