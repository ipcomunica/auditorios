<?php

namespace App\Enums;

enum StatusReserva: string
{
    case PreReserva = 'pre_reserva';
    case Pendente = 'pendente';
    case Confirmada = 'confirmada';
    case Recusada = 'recusada';
    case RecusadaAutomaticamente = 'recusada_automaticamente';
    case Cancelada = 'cancelada';

    public function label(): string
    {
        return match ($this) {
            self::PreReserva => 'Pré-Reserva',
            self::Pendente => 'Pendente',
            self::Confirmada => 'Confirmada',
            self::Recusada => 'Recusada',
            self::RecusadaAutomaticamente => 'Recusada Automaticamente',
            self::Cancelada => 'Cancelada',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PreReserva => 'badge-warning',
            self::Pendente => 'badge-info',
            self::Confirmada => 'badge-success',
            self::Recusada => 'badge-danger',
            self::RecusadaAutomaticamente => 'badge-dark',
            self::Cancelada => 'badge-secondary',
        };
    }

    public function estaEmAnalise(): bool
    {
        return in_array($this, [self::PreReserva, self::Pendente], true);
    }

    public function podeSerCanceladaPeloSolicitante(): bool
    {
        return in_array($this, [
            self::PreReserva,
            self::Pendente,
            self::Confirmada,
            self::RecusadaAutomaticamente,
        ], true);
    }

    /**
     * @return array<string, string>
     */
    public static function opcoes(): array
    {
        $lista = [];
        foreach (self::cases() as $case) {
            $lista[$case->value] = $case->label();
        }

        return $lista;
    }
}
