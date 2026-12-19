<?php

namespace Tests\Feature;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\Configuracao;
use App\Models\Feriado;
use App\Models\Reserva;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Reservas2027SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_eh_idempotente_e_carrega_exatamente_as_10_reservas_de_2027(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(2, Auditorio::count());
        $this->assertSame(6, Configuracao::count());
        $this->assertGreaterThanOrEqual(15, Feriado::count());

        $this->assertSame(10, Reserva::count());
        $this->assertSame(5, Reserva::where('status', StatusReserva::Confirmada->value)->count());
        $this->assertSame(5, Reserva::where('status', StatusReserva::PreReserva->value)->count());

        // Garante que nenhuma reserva anterior a 2027 foi importada
        $this->assertSame(0, Reserva::whereHas('horarios', fn ($q) => $q->whereYear('data', '<', 2027))->count());
    }
}
