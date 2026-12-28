<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'nom', 'email', 'mot_de_passe', 'role', 'actif', 'doit_changer_mdp'])]
#[Hidden(['mot_de_passe', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The password column used by authentication providers.
     *
     * @var string
     */
    const PASSWORD_COLUMN = 'mot_de_passe';

    /**
     * Get the password for the user (authentication column).
     *
     * @return string|null
     */
    public function getAuthPassword()
    {
        return $this->mot_de_passe;
    }

    /**
     * Get the email address used for authentication.
     *
     * @return string
     */
    public function getAuthIdentifierName()
    {
        return 'email';
    }

    /**
     * Get the unique identifier for the user.
     *
     * @return mixed
     */
    public function getAuthIdentifier()
    {
        return $this->{$this->getAuthIdentifierName()};
    }

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mot_de_passe' => 'hashed',
            'actif' => 'boolean',
            'doit_changer_mdp' => 'boolean',
        ];
    }

    public function estAdministrateur(): bool
    {
        return $this->role === 'administrateur';
    }

    public function estBibliothecaire(): bool
    {
        return $this->role === 'bibliothecaire';
    }

    public function estPersonnel(): bool
    {
        return in_array($this->role, ['administrateur', 'bibliothecaire'], true);
    }

    public function empruntsEnregistre(): HasMany
    {
        return $this->hasMany(Emprunt::class, 'pret_par');
    }

    public function empruntsRetournes(): HasMany
    {
        return $this->hasMany(Emprunt::class, 'retour_par');
    }

    public function sanctionsLevees(): HasMany
    {
        return $this->hasMany(Sanction::class, 'levee_par');
    }
}
