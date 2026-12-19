<?php

namespace Tests\Feature;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\Configuracao;
use App\Models\Feriado;
use App\Models\Reserva;
use App\Models\ReservaHorario;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class Fase2Test extends TestCase
{
    use RefreshDatabase;

    private User $solicitante;
    private User $equipe;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->solicitante = User::factory()->create(['codpes' => '4000001']);
        $this->solicitante->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));

        $this->equipe = User::factory()->create(['codpes' => '4000002']);
        $this->equipe->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $this->equipe->assignRole('equipe-auditorio');

        $this->admin = User::factory()->create(['codpes' => '4000003']);
        $this->admin->givePermissionTo(Permission::findByName('admin', User::$hierarquiaNs));
        $this->admin->assignRole(['admin', 'equipe-auditorio']);
    }

    public function test_agenda_publica_json_e_ical_nao_vazam_dados_pessoais(): void
    {
        $response = $this->get('/agenda/eventos?start=2027-01-01&end=2027-12-31');
        $response->assertOk();
        $response->assertHeader('Access-Control-Allow-Origin', '*');

        $json = $response->getContent();
        $this->assertStringContainsString('Psicanálise, Política e Sociedade', $json);
        // Zero dados pessoais (PII) na agenda pública
        $this->assertStringNotContainsString('asmartins@usp.br', $json);
        $this->assertStringNotContainsString('930074003', $json);
        $this->assertStringNotContainsString('7910471', $json);

        // Filtro por auditório (Aurora Furtado tem 1 evento em 2027)
        $auroraResp = $this->get('/agenda/eventos?start=2027-01-01&end=2027-12-31&auditorio=aurora-furtado');
        $auroraResp->assertOk();
        $this->assertCount(1, $auroraResp->json());

        // Feed iCal
        $ics = $this->get('/agenda/carolina-bori.ics');
        $ics->assertOk();
        $ics->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics->getContent());
        $this->assertStringContainsString('BEGIN:VEVENT', $ics->getContent());
        $this->assertStringNotContainsString('asmartins@usp.br', $ics->getContent());
    }

    public function test_ficha_da_reserva_respeita_policy_e_botao_divulga_aparece_apenas_quando_confirmada(): void
    {
        $carolina = Auditorio::where('slug', 'carolina-bori')->firstOrFail();

        $reserva = Reserva::factory()->create([
            'user_id' => $this->solicitante->id,
            'auditorio_id' => $carolina->id,
            'status' => StatusReserva::PreReserva,
            'deseja_divulgacao' => true,
            'links_transmissao' => 'https://youtube.com/live/teste999',
        ]);
        ReservaHorario::create([
            'reserva_id' => $reserva->id,
            'data' => '2027-08-10',
            'hora_inicio' => '09:00:00',
            'hora_fim' => '11:00:00',
        ]);

        // Enquanto pré-reserva: não exibe link do Divulga ainda
        $this->actingAs($this->solicitante)
            ->get(route('reservas.show', $reserva))
            ->assertOk()
            ->assertDontSee('Continuar no Divulga IPComunica');

        // Ficha acessível pelo dono e pela equipe, bloqueada para outro solicitante
        $outro = User::factory()->create(['codpes' => '4000099']);
        $outro->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $this->actingAs($this->solicitante)->get(route('reservas.ficha', $reserva))->assertOk();
        $this->actingAs($this->equipe)->get(route('reservas.ficha', $reserva))->assertOk();
        $this->actingAs($outro)->get(route('reservas.ficha', $reserva))->assertForbidden();

        // Após confirmação: libera botão pré-preenchido com link do YouTube
        $reserva->update(['status' => StatusReserva::Confirmada]);
        $this->actingAs($this->solicitante)
            ->get(route('reservas.show', $reserva))
            ->assertOk()
            ->assertSee('Continuar no Divulga IPComunica')
            ->assertSee('divulga.ipcomunica.ip.usp.br/divulgacao/nova')
            ->assertSee('youtube.com');
    }

    public function test_exportacao_csv_e_filtro_divulgacao_na_triagem(): void
    {
        $this->actingAs($this->solicitante)
            ->get(route('equipe.reservas.exportar'))
            ->assertForbidden();

        $resp = $this->actingAs($this->equipe)
            ->get(route('equipe.reservas.exportar', ['deseja_divulgacao' => '1']));

        $resp->assertOk();
        $conteudo = $resp->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo);
        $this->assertStringContainsString('Protocolo;Status;', $conteudo);
        $this->assertStringContainsString('AUD-2027-IMP-01', $conteudo);
        // AUD-2027-IMP-06 tem deseja_divulgacao = false, não deve sair no filtro
        $this->assertStringNotContainsString('AUD-2027-IMP-06', $conteudo);
    }

    public function test_rotas_admin_isoladas_para_admin_e_funcionais(): void
    {
        // Solicitante e Equipe (sem papel admin) recebem 403
        $this->actingAs($this->solicitante)->get(route('admin.auditorios.index'))->assertForbidden();
        $this->actingAs($this->equipe)->get(route('admin.auditorios.index'))->assertForbidden();
        $this->actingAs($this->equipe)->get(route('admin.feriados.index'))->assertForbidden();
        $this->actingAs($this->equipe)->get(route('admin.configuracoes.index'))->assertForbidden();

        // Admin acessa e gerencia todas as telas
        $this->actingAs($this->admin)->get(route('admin.auditorios.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.feriados.index'))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.configuracoes.index'))->assertOk();

        // Criar feriado
        $this->actingAs($this->admin)
            ->post(route('admin.feriados.store'), [
                'data' => '2027-12-24',
                'descricao' => 'Véspera de Natal',
            ])
            ->assertRedirect(route('admin.feriados.index'));
        $this->assertNotNull(Feriado::whereDate('data', '2027-12-24')->first());

        // Atualizar configurações
        $this->actingAs($this->admin)
            ->put(route('admin.configuracoes.update'), [
                'antecedencia_minima_dias' => 7,
                'antecedencia_maxima_dias' => 365,
                'hora_abertura' => '08:00',
                'hora_fechamento' => '18:00',
                'email_equipe' => 'audiovisual.ip@usp.br',
                'email_duvidas' => 'coordep@usp.br',
            ])
            ->assertRedirect(route('admin.configuracoes.index'));
        $this->assertSame(7, Configuracao::inteiro('antecedencia_minima_dias'));
    }
}
