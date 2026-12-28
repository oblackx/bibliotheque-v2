<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'adherent_id', 'action', 'table_cible', 'cible_id', 'details', 'adresse_ip'])]
class JournalActivite extends Model
{
    /**
     * Journal append-only : aucune mise à jour ni suppression depuis l'application
     * (RM17, SEC-21). L'interdiction est appliquée au niveau du modèle (événements
     * Eloquent) et renforcée au niveau service (JournalService, Phase 3).
     */
    protected static function booted(): void
    {
        static::updating(function () {
            return false;
        });

        static::deleting(function () {
            return false;
        });
    }

    protected function casts(): array
    {
        return [
            'details' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adherent(): BelongsTo
    {
        return $this->belongsTo(Adherent::class);
    }
}
