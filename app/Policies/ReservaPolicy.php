<?php

namespace App\Policies;

use App\Models\Reserva;
use App\Models\User;

class ReservaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, Reserva $reserva): bool
    {
        return $this->ehEquipe($user) || $reserva->user_id === $user->id;
    }

    public function cancel(User $user, Reserva $reserva): bool
    {
        if ($this->ehEquipe($user)) {
            return true;
        }

        return $reserva->user_id === $user->id
            && $reserva->status->podeSerCanceladaPeloSolicitante();
    }

    public function triar(User $user, ?Reserva $reserva = null): bool
    {
        return $this->ehEquipe($user);
    }

    public function downloadArquivo(User $user, Reserva $reserva): bool
    {
        return $this->view($user, $reserva);
    }

    private function ehEquipe(User $user): bool
    {
        return $user->hasAnyRole(['equipe-auditorio', 'admin'])
            || $user->can('admin');
    }
}
