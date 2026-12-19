<?php

namespace App\Http\Controllers;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\ReservaHorario;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $auditorios = Auditorio::ativos()->orderBy('nome')->get();

        // Exibição pública apenas de dados não sensíveis (sem e-mail, telefone ou NUSP)
        $proximosHorarios = ReservaHorario::query()
            ->with(['reserva.auditorio'])
            ->whereDate('data', '>=', now()->toDateString())
            ->whereHas('reserva', function ($q) {
                $q->whereIn('status', [
                    StatusReserva::Confirmada->value,
                    StatusReserva::PreReserva->value,
                    StatusReserva::Pendente->value,
                ]);
            })
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->limit(20)
            ->get();

        return view('welcome', compact('auditorios', 'proximosHorarios'));
    }
}
