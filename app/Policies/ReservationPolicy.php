<?php

namespace App\Policies;

use App\Models\Reservation;
use Illuminate\Support\Facades\Auth;

class ReservationPolicy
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

    public function view(Reservation $reservation): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if (in_array($this->role(), ['administrateur', 'bibliothecaire'], true)) {
            return true;
        }
        return $reservation->adherent_id === $u->getKey();
    }

    public function create(): bool
    {
        return $this->role() === 'adherent';
    }

    public function update(Reservation $reservation): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if ($this->role() === 'adherent') {
            return $reservation->adherent_id === $u->getKey();
        }
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function delete(Reservation $reservation): bool
    {
        return $this->role() === 'administrateur';
    }
}
