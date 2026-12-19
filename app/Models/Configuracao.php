<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $primaryKey = 'chave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'chave',
        'valor',
        'descricao',
    ];

    public static function valor(string $chave, string $default = ''): string
    {
        $registro = static::query()->find($chave);

        return $registro ? (string) $registro->valor : $default;
    }

    public static function inteiro(string $chave, int $default = 0): int
    {
        return (int) static::valor($chave, (string) $default);
    }
}
