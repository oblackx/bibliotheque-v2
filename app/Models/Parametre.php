<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    protected $primaryKey = 'cle';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['valeur'];

    /**
     * La table parametres ne comporte qu'updated_at (pas de created_at).
     */
    public function updateTimestamps(): self
    {
        $this->setUpdatedAt($this->freshTimestamp());

        return $this;
    }

    /**
     * Valeur du paramètre sous forme d'entier.
     */
    public function entier(): int
    {
        return (int) $this->valeur;
    }

    /**
     * Lit un paramètre par sa cle, ou retourne la valeur par défaut.
     */
    public static function get(string $cle, mixed $default = null): ?string
    {
        return static::where('cle', $cle)->value('valeur') ?? $default;
    }
}
