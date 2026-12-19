<?php

namespace Tests\Feature;

use App\Enums\StatusReserva;
use App\Mail\NovaReservaEquipe;
use App\Mail\ReservaRecebidaSolicitante;
use App\Mail\ReservaRecusaAutomatica;
use App\Models\Auditorio;
use App\Models\Feriado;
use App\Models\Reserva;
use App\Models\ReservaHorario;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AuditorioSeeder;
use Database\Seeders\ConfiguracaoSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ReservaFluxoTest extends TestCase
{
    use RefreshDatabase;

    private User $solicitante;
    private Auditorio $carolina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesSeeder::class, AuditorioSeeder::class, ConfiguracaoSeeder::class]);

        $this->solicitante = User::factory()->create(['codpes' => '1000001', 'email' => 'solicitante@usp.br']);
        $this->solicitante->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $this->carolina = Auditorio::where('slug', 'carolina-bori')->firstOrFail();
    }

    private function proximoDiaUtil(int $diasMinimos = 15): Carbon
    {
        $data = now()->addDays($diasMinimos)->startOfDay();
        while ($data->isWeekend()) {
            $data->addDay();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function payloadValido(array $override = []): array
    {
        $dia1 = $this->proximoDiaUtil(15);
        $dia2 = $this->proximoDiaUtil(22);

        return array_merge([
            'aceite_normas' => '1',
            'responsavel_nome' => 'Profa. Maria Silva',
            'responsavel_nusp' => '1234567',
            'departamento' => 'ATAD',
            'telefone' => '(11) 99999-1234',
            'email_contato' => 'maria.silva@usp.br',
            'auditorio_id' => $this->carolina->id,
            'horarios' => [
                ['data' => $dia1->toDateString(), 'hora_inicio' => '09:00', 'hora_fim' => '12:00'],
                ['data' => $dia2->toDateString(), 'hora_inicio' => '14:00', 'hora_fim' => '17:00'],
            ],
            'titulo' => 'Seminário de Pesquisa do IPUSP',
            'finalidade' => Reserva::FINALIDADES[0],
            'outra_instituicao' => '0',
            'inscricao_tipo' => 'gratuita',
            'publico_estimado' => 100,
            'recursos' => ['Microfones', 'Videoconferência / Participação remota (Meet/Zoom)'],
            'deseja_divulgacao' => '1',
            'possui_audiovisual' => '0',
        ], $override);
    }

    public function test_cria_pre_reserva_com_multiplos_dias_e_dispara_emails(): void
    {
        Mail::fake();
        Storage::fake('local');

        $payload = $this->payloadValido([
            'programacao' => UploadedFile::fake()->create('programacao.pdf', 120, 'application/pdf'),
        ]);

        $response = $this->actingAs($this->solicitante)->post(route('reservas.store'), $payload);

        $reserva = Reserva::with('horarios', 'historicos')->first();
        $this->assertNotNull($reserva);
        $response->assertRedirect(route('reservas.show', $reserva));

        $this->assertEquals(StatusReserva::PreReserva, $reserva->status);
        $this->assertCount(2, $reserva->horarios);
        $this->assertCount(1, $reserva->historicos);
        $this->assertNotNull($reserva->programacao_path);
        Storage::disk('local')->assertExists($reserva->programacao_path);

        Mail::assertSent(ReservaRecebidaSolicitante::class, fn ($m) => $m->hasTo('maria.silva@usp.br'));
        Mail::assertSent(NovaReservaEquipe::class, fn ($m) => $m->hasTo('audiovisual.ip@usp.br'));
    }

    public function test_bloqueia_horario_invalido_e_data_passada(): void
    {
        $payload = $this->payloadValido([
            'horarios' => [
                ['data' => now()->subDay()->toDateString(), 'hora_inicio' => '14:00', 'hora_fim' => '12:00'],
            ],
        ]);

        $this->actingAs($this->solicitante)
            ->post(route('reservas.store'), $payload)
            ->assertSessionHasErrors(['horarios.0.data', 'horarios.0.hora_fim']);

        $this->assertDatabaseCount('reservas', 0);
    }

    public function test_bloqueia_conflito_com_reserva_confirmada(): void
    {
        $dia = $this->proximoDiaUtil(20);
        $existente = Reserva::factory()->create([
            'auditorio_id' => $this->carolina->id,
            'status' => StatusReserva::Confirmada,
        ]);
        ReservaHorario::create([
            'reserva_id' => $existente->id,
            'data' => $dia->toDateString(),
            'hora_inicio' => '09:00:00',
            'hora_fim' => '12:00:00',
        ]);

        $payload = $this->payloadValido([
            'horarios' => [
                ['data' => $dia->toDateString(), 'hora_inicio' => '10:00', 'hora_fim' => '13:00'],
            ],
        ]);

        $this->actingAs($this->solicitante)
            ->post(route('reservas.store'), $payload)
            ->assertSessionHasErrors('horarios');

        $this->assertDatabaseCount('reservas', 1);
    }

    public function test_permite_conflito_com_outra_pre_reserva_e_sinaliza_alerta(): void
    {
        Mail::fake();
        $dia = $this->proximoDiaUtil(20);

        $existente = Reserva::factory()->create([
            'auditorio_id' => $this->carolina->id,
            'status' => StatusReserva::PreReserva,
        ]);
        ReservaHorario::create([
            'reserva_id' => $existente->id,
            'data' => $dia->toDateString(),
            'hora_inicio' => '09:00:00',
            'hora_fim' => '12:00:00',
        ]);

        $payload = $this->payloadValido([
            'horarios' => [
                ['data' => $dia->toDateString(), 'hora_inicio' => '10:00', 'hora_fim' => '13:00'],
            ],
        ]);

        $this->actingAs($this->solicitante)
            ->post(route('reservas.store'), $payload)
            ->assertRedirect();

        $this->assertDatabaseCount('reservas', 2);

        Mail::assertSent(ReservaRecebidaSolicitante::class, fn ($m) => $m->temConflitoPreReserva === true);
        Mail::assertSent(NovaReservaEquipe::class, fn ($m) => $m->temConflitoPreReserva === true);
    }

    public function test_validacao_suave_em_dois_passos_gera_recusa_automatica_quando_insistido(): void
    {
        Mail::fake();

        // Menos de 8 dias + fora do expediente (19:00) + acima da lotação (220 > 190) + feriado
        $diaProximo = now()->addDays(3)->startOfDay();
        Feriado::create(['data' => $diaProximo->toDateString(), 'descricao' => 'Feriado Teste']);

        $payload = $this->payloadValido([
            'publico_estimado' => 220,
            'horarios' => [
                ['data' => $diaProximo->toDateString(), 'hora_inicio' => '14:00', 'hora_fim' => '19:30'],
            ],
        ]);

        // Passo 1: sem confirmação consciente, volta com alertas e NÃO salva
        $this->actingAs($this->solicitante)
            ->from(route('reservas.create'))
            ->post(route('reservas.store'), $payload)
            ->assertRedirect(route('reservas.create'))
            ->assertSessionHas('alertas_confirmacao');

        $this->assertDatabaseCount('reservas', 0);

        // Passo 2: com confirmação consciente, salva como recusada_automaticamente
        $payload['confirmar_envio_com_recusa'] = '1';
        $payload['justificativa_excecao'] = 'Autorizado previamente pela Direção.';

        $this->actingAs($this->solicitante)
            ->post(route('reservas.store'), $payload)
            ->assertRedirect();

        $reserva = Reserva::firstOrFail();
        $this->assertEquals(StatusReserva::RecusadaAutomaticamente, $reserva->status);
        $this->assertNotEmpty($reserva->alertas_regra);
        $this->assertSame('Autorizado previamente pela Direção.', $reserva->justificativa_excecao);

        Mail::assertSent(ReservaRecusaAutomatica::class, fn ($m) => $m->hasTo('maria.silva@usp.br'));
        Mail::assertSent(NovaReservaEquipe::class);
    }
}
