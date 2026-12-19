<?php

namespace Tests\Feature;

use App\Models\Auditorio;
use App\Models\Reserva;
use App\Models\User;
use Database\Seeders\AuditorioSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AutorizacaoIsolamentoTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;
    private User $userB;
    private User $equipe;
    private Reserva $reservaA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesSeeder::class, AuditorioSeeder::class]);

        $this->userA = User::factory()->create(['codpes' => '3000001']);
        $this->userA->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));

        $this->userB = User::factory()->create(['codpes' => '3000002']);
        $this->userB->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));

        $this->equipe = User::factory()->create(['codpes' => '3000003']);
        $this->equipe->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $this->equipe->assignRole('equipe-auditorio');

        Storage::fake('local');
        Storage::disk('local')->put('reservas/AUD-TEST/prog.pdf', 'conteudo pdf');

        $aud = Auditorio::firstOrFail();
        $this->reservaA = Reserva::factory()->create([
            'user_id' => $this->userA->id,
            'auditorio_id' => $aud->id,
            'programacao_path' => 'reservas/AUD-TEST/prog.pdf',
        ]);
    }

    public function test_solicitante_b_recebe_403_em_reserva_e_anexo_de_solicitante_a(): void
    {
        $this->actingAs($this->userB)->get(route('reservas.show', $this->reservaA))->assertForbidden();
        $this->actingAs($this->userB)->get(route('reservas.termo-responsabilidade', $this->reservaA))->assertForbidden();
        $this->actingAs($this->userB)->get(route('reservas.arquivo', [$this->reservaA, 'programacao']))->assertForbidden();
        $this->actingAs($this->userB)->post(route('reservas.cancelar', $this->reservaA))->assertForbidden();
    }

    public function test_solicitante_comum_recebe_403_no_painel_da_equipe(): void
    {
        $this->actingAs($this->userA)->get(route('equipe.reservas.index'))->assertForbidden();
        $this->actingAs($this->userA)
            ->patch(route('equipe.reservas.triagem', $this->reservaA), ['acao' => 'confirmar'])
            ->assertForbidden();
    }

    public function test_dono_e_equipe_acessam_detalhes_termo_e_anexo(): void
    {
        $this->actingAs($this->userA)->get(route('reservas.show', $this->reservaA))->assertOk();
        $this->actingAs($this->userA)->get(route('reservas.termo-responsabilidade', $this->reservaA))->assertOk();
        $this->actingAs($this->userA)->get(route('reservas.arquivo', [$this->reservaA, 'programacao']))->assertOk();

        $this->actingAs($this->equipe)->get(route('equipe.reservas.index'))->assertOk();
        $this->actingAs($this->equipe)->get(route('reservas.show', $this->reservaA))->assertOk();
        $this->actingAs($this->equipe)->get(route('reservas.arquivo', [$this->reservaA, 'programacao']))->assertOk();
    }
}
