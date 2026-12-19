<?php

namespace Database\Factories;

use App\Models\Auditorio;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Auditorio>
 */
class AuditorioFactory extends Factory
{
    protected $model = Auditorio::class;

    public function definition(): array
    {
        $nome = 'Auditório ' . fake()->unique()->words(2, true);

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome),
            'bloco' => 'Bloco G',
            'capacidade' => 190,
            'cor_hex' => '#1a73e8',
            'tem_vao_livre' => true,
            'tem_copa' => true,
            'ativo' => true,
        ];
    }
}
