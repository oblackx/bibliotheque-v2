<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['nom', 'prenom', 'email', 'mot_de_passe', 'statut', 'numero_adherent', 'telephone', 'adresse', 'date_adhesion', 'doit_changer_mdp'])]
#[Hidden(['mot_de_passe'])]
class Adherent extends Authenticatable
{
    use HasFactory, Notifiable;
    const PASSWORD_COLUMN = 'mot_de_passe';

    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    public function getAuthIdentifierName()
    {
        return 'email';
    }

    public function getAuthIdentifier()
    {
        return $this->{$this->getAuthIdentifierName()};
    }

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'statut' => 'string',
            'doit_changer_mdp' => 'boolean',
            'date_adhesion' => 'date',
        ];
    }

    public function estActif(): bool
    {
        return $this->statut === 'actif';
    }

    public function peutEmprunter(): bool
    {
        return $this->estActif() && !$this->estExclu();
    }

    public function peutReserver(): bool
    {
        return $this->estActif() && !$this->estExclu();
    }

    public function estExclu(): bool
    {
        return $this->sanctions()
            ->where('type', 'exclusion')
            ->where('levee', false)
            ->where(function ($q) {
                $q->whereNull('date_fin')
                  ->orWhere('date_fin', '>=', today());
            })
            ->exists();
    }

    public function empruntsEnCours()
    {
        return $this->hasMany(Emprunt::class, 'adherent_id')->where('statut', 'en_cours');
    }

    public function nbEmpruntsEnCours(): int
    {
        return $this->empruntsEnCours()->count();
    }

    public function sanctions()
    {
        return $this->hasMany(Sanction::class, 'adherent_id');
    }

    public function emprunts()
    {
        return $this->hasMany(Emprunt::class, 'adherent_id');
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'adherent_id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'adherent_id');
    }
}
