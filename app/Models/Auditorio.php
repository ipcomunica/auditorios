<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Auditorio extends Model
{
    use HasFactory;

    protected $table = 'auditorios';

    protected $fillable = [
        'nome',
        'slug',
        'bloco',
        'capacidade',
        'cor_hex',
        'tem_vao_livre',
        'tem_copa',
        'ativo',
    ];

    protected $casts = [
        'capacidade' => 'integer',
        'tem_vao_livre' => 'boolean',
        'tem_copa' => 'boolean',
        'ativo' => 'boolean',
    ];

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function scopeAtivos(Builder $query): Builder
    {
        return $query->where('ativo', true);
    }
}
