<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class HomeAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_acessa_home_e_healthcheck(): void
    {
        $this->get('/up')->assertOk()->assertSee('ok');
        $this->get('/')->assertOk()->assertSee('Sistema de Reserva de Auditórios');
    }

    public function test_solicitante_autenticado_renderiza_home_sem_erro_de_guard(): void
    {
        $this->seed(RolesSeeder::class);

        $user = User::factory()->create(['codpes' => '1111111']);
        $user->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee($user->name);

        $this->assertTrue(Gate::forUser($user)->allows('user'));
        $this->assertFalse(Gate::forUser($user)->allows('equipe-auditorio'));
        $this->assertFalse(Gate::forUser($user)->allows('admin'));
    }

    public function test_equipe_e_admin_possuem_gates_corretos(): void
    {
        $this->seed(RolesSeeder::class);

        $equipe = User::factory()->create(['codpes' => '2222222']);
        $equipe->givePermissionTo(Permission::findByName('user', User::$hierarquiaNs));
        $equipe->assignRole('equipe-auditorio');

        $this->actingAs($equipe)->get('/')->assertOk();
        $this->assertTrue(Gate::forUser($equipe)->allows('equipe-auditorio'));
        $this->assertFalse(Gate::forUser($equipe)->allows('admin'));

        $admin = User::factory()->create(['codpes' => '3333333']);
        $admin->givePermissionTo(Permission::findByName('admin', User::$hierarquiaNs));
        $admin->assignRole(['admin', 'equipe-auditorio']);

        $this->actingAs($admin)->get('/')->assertOk();
        $this->assertTrue(Gate::forUser($admin)->allows('equipe-auditorio'));
        $this->assertTrue(Gate::forUser($admin)->allows('admin'));
    }
}
