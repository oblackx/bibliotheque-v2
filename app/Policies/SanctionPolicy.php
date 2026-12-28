<?php

namespace App\Policies;

use App\Models\Sanction;
use Illuminate\Support\Facades\Auth;

class SanctionPolicy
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

    public function view(Sanction $sanction): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if (in_array($this->role(), ['administrateur', 'bibliothecaire'], true)) {
            return true;
        }
        return $sanction->adherent_id === $u->getKey();
    }

    public function create(): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function update(Sanction $sanction): bool
    {
        return $this->role() === 'administrateur';
    }

    public function delete(Sanction $sanction): bool
    {
        return $this->role() === 'administrateur';
    }
}
