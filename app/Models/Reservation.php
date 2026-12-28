<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = [
        'adherent_id',
        'livre_id',
        'exemplaire_id',
        'date_reservation',
        'rang',
        'statut',
        'date_notification',
        'date_limite_retrait',
    ];

    protected $casts = [
        'date_reservation' => 'datetime',
        'date_notification' => 'datetime',
        'date_limite_retrait' => 'datetime',
        'rang' => 'integer',
        'statut' => 'string',
    ];

    public function adherent(): BelongsTo
    {
        return $this->belongsTo(Adherent::class);
    }

    public function livre(): BelongsTo
    {
        return $this->belongsTo(Livre::class);
    }

    public function exemplaire(): BelongsTo
    {
        return $this->belongsTo(Exemplaire::class);
    }

    public function scopeEnAttente($query)
    {
        return $query->where('statut', 'en_attente');
    }

    public function scopeNotifiee($query)
    {
        return $query->where('statut', 'notifiee');
    }
}
