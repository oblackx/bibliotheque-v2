<?php

namespace App\Policies;

use App\Models\Emprunt;
use Illuminate\Support\Facades\Auth;

class EmpruntPolicy
{
    protected function currentUser()
    {
        return Auth::guard('personnel')->user() ?? Auth::guard('adherent')->user();
    }

    protected function role(): ?string
    {
        $u = $this->currentUser();
        if (! $u) {
            return null;
        }
        if ($u->estAdministrateur()) {
            return 'administrateur';
        }
        if ($u->estBibliothecaire()) {
            return 'bibliothecaire';
        }
        return 'adherent';
    }

    public function viewAny(): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function view(Emprunt $emprunt): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if (in_array($this->role(), ['administrateur', 'bibliothecaire'], true)) {
            return true;
        }
        // Identité lue depuis la session (SEC-11)
        return $emprunt->adherent_id === $u->getKey();
    }

    public function create(): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function update(Emprunt $emprunt): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function delete(Emprunt $emprunt): bool
    {
        return $this->role() === 'administrateur';
    }

    public function retourner(Emprunt $emprunt): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }
}
