<?php

namespace Database\Factories;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reserva>
 */
class ReservaFactory extends Factory
{
    protected $model = Reserva::class;

    public function definition(): array
    {
        return [
            'protocolo' => 'AUD-' . now()->format('Y') . '-' . fake()->unique()->numerify('####'),
            'user_id' => User::factory(),
            'auditorio_id' => Auditorio::factory(),
            'status' => StatusReserva::PreReserva,
            'responsavel_nome' => fake()->name(),
            'responsavel_nusp' => (string) fake()->numberBetween(1000000, 9999999),
            'departamento' => 'PSC',
            'telefone' => '(11) 99999-0000',
            'email_contato' => fake()->safeEmail(),
            'titulo' => fake()->sentence(5),
            'finalidade' => Reserva::FINALIDADES[0],
            'outra_instituicao' => false,
            'inscricao_tipo' => 'gratuita',
            'publico_estimado' => 80,
            'uso_vao_livre' => false,
            'coffee_break' => false,
            'recursos' => ['Microfones', 'Projetor'],
            'deseja_divulgacao' => false,
            'possui_audiovisual' => false,
            'aceite_normas' => true,
            'aceite_termos_imagem' => false,
            'aceite_termos_em' => now(),
        ];
    }
}
