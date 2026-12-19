<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservaHorario extends Model
{
    protected $table = 'reserva_horarios';

    protected $fillable = [
        'reserva_id',
        'data',
        'hora_inicio',
        'hora_fim',
        'link_transmissao',
    ];

    protected $casts = [
        'data' => 'date',
    ];

    public function reserva(): BelongsTo
    {
        return $this->belongsTo(Reserva::class);
    }

    public function horaInicioCurta(): string
    {
        return substr((string) $this->hora_inicio, 0, 5);
    }

    public function horaFimCurta(): string
    {
        return substr((string) $this->hora_fim, 0, 5);
    }

    public function resumoFormatado(): string
    {
        return sprintf(
            '%s (%s às %s)',
            $this->data?->format('d/m/Y') ?? '',
            $this->horaInicioCurta(),
            $this->horaFimCurta()
        );
    }
}
