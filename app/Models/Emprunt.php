<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Emprunt extends Model
{
    protected $fillable = [
        'adherent_id',
        'exemplaire_id',
        'type',
        'date_emprunt',
        'date_retour_prevue',
        'date_retour_effective',
        'nb_prolongations',
        'statut',
        'pret_par',
        'retour_par',
    ];

    protected $casts = [
        'date_emprunt' => 'datetime',
        'date_retour_prevue' => 'date',
        'date_retour_effective' => 'datetime',
        'nb_prolongations' => 'integer',
        'statut' => 'string',
    ];

    public function adherent(): BelongsTo
    {
        return $this->belongsTo(Adherent::class);
    }

    public function exemplaire(): BelongsTo
    {
        return $this->belongsTo(Exemplaire::class);
    }

    public function pretPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pret_par');
    }

    public function retourPar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retour_par');
    }

    public function sanction(): HasOne
    {
        return $this->hasOne(Sanction::class);
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeEnRetard($query)
    {
        return $query->where('statut', 'en_cours')
            ->where('date_retour_prevue', '<', today());
    }

    public function estEnRetard(): bool
    {
        return $this->statut === 'en_cours' && $this->date_retour_prevue && $this->date_retour_prevue->isPast();
    }

    public function joursDeRetard(): int
    {
        if (! $this->estEnRetard()) {
            return 0;
        }

        return (int) $this->date_retour_prevue->diffInDays(Carbon::now(), false);
    }
}
