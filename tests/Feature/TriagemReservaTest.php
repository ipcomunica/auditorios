<?php

namespace Tests\Feature;

use App\Enums\StatusReserva;
use App\Mail\ReservaStatusAtualizado;
use App\Models\Auditorio;
use App\Models\Reserva;
use App\Models\ReservaHorario;
use App\Models\User;
use Database\Seeders\AuditorioSeeder;
use Database\Seeders\ConfiguracaoSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class TriagemReservaTest extends TestCase
{
    use RefreshDatabase;

    private User $equipe;
    private Auditorio $carolina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesSeeder::class, AuditorioSeeder::class, ConfiguracaoSeeder::class]);

        $this->equipe = User::factory()->create(['codpes' => '2000001', 'email' => 'equipe@usp.br']);
        $this->equipe->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $this->equipe->assignRole('equipe-auditorio');

        $this->carolina = Auditorio::where('slug', 'carolina-bori')->firstOrFail();
    }

    private function criarReservaComHorario(array $attrs = [], string $data = '2027-05-10'): Reserva
    {
        $reserva = Reserva::factory()->create(array_merge([
            'auditorio_id' => $this->carolina->id,
            'status' => StatusReserva::PreReserva,
        ], $attrs));

        ReservaHorario::create([
            'reserva_id' => $reserva->id,
            'data' => $data,
            'hora_inicio' => '09:00:00',
            'hora_fim' => '12:00:00',
        ]);

        return $reserva->fresh('horarios');
    }

    public function test_trava_obrigatoria_exige_link_youtube_ao_confirmar_transmissao(): void
    {
        Mail::fake();
        $reserva = $this->criarReservaComHorario([
            'possui_audiovisual' => true,
            'tipo_audiovisual' => 'transmissao',
            'aceite_termos_imagem' => true,
        ]);

        // Sem link e sem exceção -> bloqueado
        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'confirmar',
            ])
            ->assertSessionHasErrors('links_transmissao');

        $this->assertEquals(StatusReserva::PreReserva, $reserva->fresh()->status);

        // Com link válido do YouTube -> confirmado
        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'confirmar',
                'links_transmissao' => 'https://youtube.com/live/abc123XYZ',
            ])
            ->assertRedirect(route('reservas.show', $reserva));

        $reserva->refresh();
        $this->assertEquals(StatusReserva::Confirmada, $reserva->status);
        $this->assertSame('https://youtube.com/live/abc123XYZ', $reserva->links_transmissao);
        Mail::assertSent(ReservaStatusAtualizado::class);
    }

    public function test_permite_excecao_controlada_sem_link_youtube_com_motivo(): void
    {
        Mail::fake();
        $reserva = $this->criarReservaComHorario([
            'possui_audiovisual' => true,
            'tipo_audiovisual' => 'transmissao_gravacao',
            'aceite_termos_imagem' => true,
        ]);

        // Exceção sem motivo -> bloqueado
        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'confirmar',
                'transmissao_link_excecao' => '1',
            ])
            ->assertSessionHasErrors('transmissao_excecao_motivo');

        // Exceção com motivo -> confirmado
        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'confirmar',
                'transmissao_link_excecao' => '1',
                'transmissao_excecao_motivo' => 'Transmissão no canal próprio do coletivo.',
            ])
            ->assertRedirect(route('reservas.show', $reserva));

        $this->assertEquals(StatusReserva::Confirmada, $reserva->fresh()->status);
    }

    public function test_equipe_pode_reverter_recusa_automatica_para_confirmada(): void
    {
        Mail::fake();
        $reserva = $this->criarReservaComHorario([
            'status' => StatusReserva::RecusadaAutomaticamente,
            'alertas_regra' => ['Antecedência inferior ao mínimo de 8 dias.'],
        ]);

        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'confirmar',
                'observacao_equipe' => 'Autorização excepcional concedida pela chefia.',
            ])
            ->assertRedirect(route('reservas.show', $reserva));

        $reserva->refresh();
        $this->assertEquals(StatusReserva::Confirmada, $reserva->status);
        $this->assertSame($this->equipe->id, $reserva->decidido_por);
        Mail::assertSent(ReservaStatusAtualizado::class);
    }

    public function test_impede_confirmar_quando_outra_reserva_ja_foi_confirmada_no_horario(): void
    {
        $confirmada = $this->criarReservaComHorario(['status' => StatusReserva::Confirmada], '2027-05-12');
        $concorrente = $this->criarReservaComHorario(['status' => StatusReserva::PreReserva], '2027-05-12');

        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $concorrente), [
                'acao' => 'confirmar',
            ])
            ->assertSessionHasErrors('acao');

        $this->assertEquals(StatusReserva::Confirmada, $confirmada->fresh()->status);
        $this->assertEquals(StatusReserva::PreReserva, $concorrente->fresh()->status);
    }

    public function test_recusa_exige_motivo_obrigatorio(): void
    {
        Mail::fake();
        $reserva = $this->criarReservaComHorario();

        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'recusar',
            ])
            ->assertSessionHasErrors('motivo_recusa');

        $this->actingAs($this->equipe)
            ->patch(route('equipe.reservas.triagem', $reserva), [
                'acao' => 'recusar',
                'motivo_recusa' => 'Manutenção programada do sistema de som.',
            ])
            ->assertRedirect(route('reservas.show', $reserva));

        $this->assertEquals(StatusReserva::Recusada, $reserva->fresh()->status);
        Mail::assertSent(ReservaStatusAtualizado::class);
    }
}
