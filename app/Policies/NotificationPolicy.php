<?php

namespace App\Policies;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationPolicy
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
        return (bool) $this->currentUser();
    }

    public function view(Notification $notification): bool
    {
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        if (in_array($this->role(), ['administrateur', 'bibliothecaire'], true)) {
            return true;
        }
        return $notification->adherent_id === $u->getKey();
    }

    public function create(): bool
    {
        return in_array($this->role(), ['administrateur', 'bibliothecaire'], true);
    }

    public function update(Notification $notification): bool
    {
        // Seul le propriétaire peut marquer une notification lue
        $u = $this->currentUser();
        if (! $u) {
            return false;
        }
        return $notification->adherent_id === $u->getKey();
    }

    public function delete(Notification $notification): bool
    {
        return $this->role() === 'administrateur';
    }
}
