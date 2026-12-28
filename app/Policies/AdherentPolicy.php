<?php

namespace App\Policies;

use App\Models\Adherent;
use Illuminate\Support\Facades\Auth;

class AdherentPolicy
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

    public function view(Adherent $adherent): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if (in_array($this->role(), ['administrateur', 'bibliothecaire'], true)) {
            return true;
        }
        return $adherent->getKey() === $u->getKey();
    }

    public function create(): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function update(Adherent $adherent): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        // Un adhérent ne modifie que son propre profil ; le personnel modifie tout
        if ($this->role() === 'adherent') {
            return $adherent->getKey() === $u->getKey();
        }
        return true;
    }

    public function delete(Adherent $adherent): bool
    {
        return $this->role() === 'administrateur';
    }
}
