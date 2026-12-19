<?php

namespace App\Http\Controllers;

use App\Enums\StatusReserva;
use App\Models\Auditorio;
use App\Models\ReservaHorario;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AgendaPublicaController extends Controller
{
    public function index(): View
    {
        $auditorios = Auditorio::ativos()->orderBy('nome')->get();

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
            ->limit(15)
            ->get();

        return view('welcome', compact('auditorios', 'proximosHorarios'));
    }

    /**
     * Endpoint JSON público para FullCalendar e futura Agenda Conjunta (com uspdev/salas).
     * Retorna apenas informações públicas — ZERO dados pessoais (LGPD).
     */
    public function eventos(Request $request): JsonResponse
    {
        $query = ReservaHorario::query()
            ->with(['reserva.auditorio'])
            ->whereHas('reserva', function ($q) use ($request) {
                $statuses = [
                    StatusReserva::Confirmada->value,
                    StatusReserva::PreReserva->value,
                    StatusReserva::Pendente->value,
                ];

                if ($request->filled('status')) {
                    $filtroStatus = $request->string('status')->toString();
                    if ($filtroStatus === 'confirmada') {
                        $statuses = [StatusReserva::Confirmada->value];
                    } elseif ($filtroStatus === 'pre_reserva') {
                        $statuses = [StatusReserva::PreReserva->value, StatusReserva::Pendente->value];
                    }
                }

                $q->whereIn('status', $statuses);

                if ($request->filled('auditorio')) {
                    $slugs = array_filter(explode(',', $request->string('auditorio')->toString()));
                    if (!empty($slugs)) {
                        $q->whereHas('auditorio', fn ($aq) => $aq->whereIn('slug', $slugs));
                    }
                }
            });

        if ($request->filled('start')) {
            try {
                $inicio = Carbon::parse($request->string('start')->toString())->toDateString();
                $query->whereDate('data', '>=', $inicio);
            } catch (\Throwable) {
                // ignora parâmetro malformado
            }
        }

        if ($request->filled('end')) {
            try {
                $fim = Carbon::parse($request->string('end')->toString())->toDateString();
                $query->whereDate('data', '<=', $fim);
            } catch (\Throwable) {
                // ignora parâmetro malformado
            }
        }

        $ehEquipe = $request->user()?->can('equipe-auditorio') ?? false;

        $eventos = $query->orderBy('data')->orderBy('hora_inicio')->get()->map(function (ReservaHorario $h) use ($ehEquipe): array {
            $reserva = $h->reserva;
            $auditorio = $reserva->auditorio;
            $confirmada = $reserva->status === StatusReserva::Confirmada;
            $corBase = $auditorio->cor_hex ?: '#1a73e8';

            $prefixo = $confirmada ? '' : '[Pré-Reserva] ';

            return [
                'id' => 'aud-' . $h->id,
                'title' => $prefixo . $reserva->titulo,
                'start' => $h->data->toDateString() . 'T' . $h->horaInicioCurta() . ':00',
                'end' => $h->data->toDateString() . 'T' . $h->horaFimCurta() . ':00',
                'backgroundColor' => $confirmada ? $corBase : '#ffffff',
                'borderColor' => $corBase,
                'textColor' => $confirmada ? '#ffffff' : $corBase,
                'extendedProps' => [
                    'origem' => 'auditorios',
                    'auditorio' => $auditorio->nome,
                    'auditorio_slug' => $auditorio->slug,
                    'bloco' => $auditorio->bloco,
                    'status' => $reserva->status->value,
                    'status_label' => $reserva->status->label(),
                    'horario_formatado' => $h->resumoFormatado(),
                    'deseja_divulgacao' => $ehEquipe ? $reserva->deseja_divulgacao : null,
                    'url_triagem' => $ehEquipe ? route('reservas.show', $reserva) : null,
                ],
            ];
        })->values();

        return response()
            ->json($eventos, 200, [], JSON_UNESCAPED_UNICODE)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS');
    }

    /**
     * Feed iCal (.ics) público por auditório (ou 'todos') — zero dados pessoais.
     */
    public function ical(string $slug): Response
    {
        $auditorio = null;
        if ($slug !== 'todos') {
            $auditorio = Auditorio::where('slug', $slug)->firstOrFail();
        }

        $horarios = ReservaHorario::query()
            ->with(['reserva.auditorio'])
            ->whereDate('data', '>=', now()->subDays(30)->toDateString())
            ->whereHas('reserva', function ($q) use ($auditorio) {
                $q->whereIn('status', [
                    StatusReserva::Confirmada->value,
                    StatusReserva::PreReserva->value,
                    StatusReserva::Pendente->value,
                ]);
                if ($auditorio) {
                    $q->where('auditorio_id', $auditorio->id);
                }
            })
            ->orderBy('data')
            ->orderBy('hora_inicio')
            ->get();

        $calNome = $auditorio
            ? "Auditório {$auditorio->nome} — IPUSP"
            : 'Reserva de Auditórios — IPUSP';

        $linhas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//IPUSP//Reserva de Auditorios//PT-BR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $this->escaparIcal($calNome),
            'X-WR-TIMEZONE:America/Sao_Paulo',
        ];

        $dtStamp = now('UTC')->format('Ymd\THis\Z');

        foreach ($horarios as $h) {
            $reserva = $h->reserva;
            $aud = $reserva->auditorio;
            $confirmada = $reserva->status === StatusReserva::Confirmada;
            $resumo = ($confirmada ? '' : '[Pré-Reserva] ') . $reserva->titulo;

            $inicio = Carbon::parse($h->data->toDateString() . ' ' . $h->horaInicioCurta(), 'America/Sao_Paulo');
            $fim = Carbon::parse($h->data->toDateString() . ' ' . $h->horaFimCurta(), 'America/Sao_Paulo');

            $linhas[] = 'BEGIN:VEVENT';
            $linhas[] = "UID:horario-{$h->id}@auditorios.sistemas.ip.usp.br";
            $linhas[] = "DTSTAMP:{$dtStamp}";
            $linhas[] = 'DTSTART;TZID=America/Sao_Paulo:' . $inicio->format('Ymd\THis');
            $linhas[] = 'DTEND;TZID=America/Sao_Paulo:' . $fim->format('Ymd\THis');
            $linhas[] = 'SUMMARY:' . $this->escaparIcal($resumo);
            $linhas[] = 'LOCATION:' . $this->escaparIcal("Auditório {$aud->nome} ({$aud->bloco}) — IPUSP");
            $linhas[] = 'STATUS:' . ($confirmada ? 'CONFIRMED' : 'TENTATIVE');
            $linhas[] = 'DESCRIPTION:' . $this->escaparIcal("Status: {$reserva->status->label()} | Auditório: {$aud->nome}");
            $linhas[] = 'END:VEVENT';
        }

        $linhas[] = 'END:VCALENDAR';

        return response(implode("\r\n", $linhas) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="agenda-' . $slug . '.ics"',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    private function escaparIcal(string $texto): string
    {
        $texto = str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $texto);

        return trim($texto);
    }
}
