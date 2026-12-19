<?php

namespace App\Http\Controllers;

use App\Enums\StatusReserva;
use App\Http\Requests\TriagemReservaRequest;
use App\Mail\ReservaStatusAtualizado;
use App\Models\Auditorio;
use App\Models\Configuracao;
use App\Models\Reserva;
use App\Models\ReservaHistorico;
use App\Services\ValidacaoReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TriagemReservaController extends Controller
{
    public function __construct(
        private ValidacaoReservaService $validacao
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('triar', Reserva::class);

        $query = Reserva::query()
            ->with(['auditorio', 'horarios'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('auditorio_id')) {
            $query->where('auditorio_id', $request->integer('auditorio_id'));
        }

        if ($request->filled('busca')) {
            $termo = '%' . $request->string('busca')->trim()->toString() . '%';
            $query->where(function ($q) use ($termo) {
                $q->where('protocolo', 'like', $termo)
                    ->orWhere('titulo', 'like', $termo)
                    ->orWhere('responsavel_nome', 'like', $termo)
                    ->orWhere('email_contato', 'like', $termo);
            });
        }

        $reservas = $query->paginate(25)->withQueryString();

        // Marca quais reservas da página atual têm pré-reservas concorrentes
        $idsComConflito = [];
        foreach ($reservas as $reserva) {
            if (!$reserva->status->estaEmAnalise()) {
                continue;
            }
            $slots = $reserva->horarios->map(fn ($h) => [
                'data' => $h->data->toDateString(),
                'hora_inicio' => $h->hora_inicio,
                'hora_fim' => $h->hora_fim,
            ])->all();

            if ($this->validacao->conflitosPreReservas($reserva->auditorio_id, $slots, $reserva->id)->isNotEmpty()) {
                $idsComConflito[$reserva->id] = true;
            }
        }

        $contadores = Reserva::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('equipe.reservas.index', [
            'reservas' => $reservas,
            'auditorios' => Auditorio::orderBy('nome')->get(),
            'statusOpcoes' => StatusReserva::opcoes(),
            'idsComConflito' => $idsComConflito,
            'contadores' => $contadores,
        ]);
    }

    public function atualizar(TriagemReservaRequest $request, Reserva $reserva): RedirectResponse
    {
        $acao = $request->string('acao')->toString();
        $novoStatus = match ($acao) {
            'confirmar' => StatusReserva::Confirmada,
            'pendente' => StatusReserva::Pendente,
            'recusar' => StatusReserva::Recusada,
            'cancelar' => StatusReserva::Cancelada,
        };

        $reserva->loadMissing('horarios');

        DB::transaction(function () use ($request, $reserva, $novoStatus): void {
            // Revalidação atômica sob lockForUpdate para impedir dupla confirmação simultânea
            if ($novoStatus === StatusReserva::Confirmada) {
                $slots = $reserva->horarios->map(fn ($h) => [
                    'data' => $h->data->toDateString(),
                    'hora_inicio' => $h->hora_inicio,
                    'hora_fim' => $h->hora_fim,
                ])->all();

                $conflitos = $this->validacao->conflitosConfirmados(
                    $reserva->auditorio_id,
                    $slots,
                    $reserva->id,
                    bloquearParaUpdate: true
                );

                if ($conflitos->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'acao' => 'Conflito detectado: outra reserva foi confirmada neste mesmo horário.',
                    ]);
                }
            }

            $statusAnterior = $reserva->status->value;

            $reserva->update([
                'status' => $novoStatus,
                'observacao_equipe' => $request->filled('observacao_equipe')
                    ? $request->string('observacao_equipe')->trim()->toString()
                    : $reserva->observacao_equipe,
                'motivo_recusa' => $novoStatus === StatusReserva::Recusada
                    ? $request->string('motivo_recusa')->trim()->toString()
                    : ($novoStatus === StatusReserva::Confirmada ? null : $reserva->motivo_recusa),
                'links_transmissao' => $request->has('links_transmissao')
                    ? ($request->filled('links_transmissao') ? $request->string('links_transmissao')->trim()->toString() : null)
                    : $reserva->links_transmissao,
                'transmissao_link_excecao' => $request->boolean('transmissao_link_excecao'),
                'transmissao_excecao_motivo' => $request->boolean('transmissao_link_excecao')
                    ? $request->string('transmissao_excecao_motivo')->trim()->toString()
                    : null,
                'decidido_por' => $request->user()->id,
                'decidido_em' => now(),
            ]);

            $linksHorarios = $request->input('horarios_links', []);
            if (is_array($linksHorarios)) {
                foreach ($reserva->horarios as $horario) {
                    if (array_key_exists($horario->id, $linksHorarios)) {
                        $val = trim((string) ($linksHorarios[$horario->id] ?? ''));
                        $horario->update(['link_transmissao' => $val !== '' ? $val : null]);
                    }
                }
            }

            $nota = $request->string('observacao_equipe')->trim()->toString();
            if ($novoStatus === StatusReserva::Recusada && $request->filled('motivo_recusa')) {
                $nota = 'Recusa: ' . $request->string('motivo_recusa')->trim()->toString();
            } elseif ($novoStatus === StatusReserva::Confirmada && $statusAnterior === StatusReserva::RecusadaAutomaticamente->value) {
                $nota = trim('Exceção autorizada pela equipe. ' . $nota);
            }

            ReservaHistorico::create([
                'reserva_id' => $reserva->id,
                'user_id' => $request->user()->id,
                'status_anterior' => $statusAnterior,
                'status_novo' => $novoStatus->value,
                'observacao' => $nota !== '' ? $nota : "Status alterado para {$novoStatus->label()}.",
                'created_at' => now(),
            ]);
        });

        $reservaAtualizada = $reserva->fresh(['auditorio', 'horarios']);
        $emailEquipe = Configuracao::valor('email_equipe', 'audiovisual.ip@usp.br');

        $mail = Mail::to($reservaAtualizada->email_contato);
        if (filled($emailEquipe)) {
            $mail->bcc($emailEquipe);
        }
        $mail->send(new ReservaStatusAtualizado($reservaAtualizada));

        return redirect()
            ->route('reservas.show', $reservaAtualizada)
            ->with('alert-success', "Reserva {$reservaAtualizada->protocolo} atualizada para {$reservaAtualizada->status->label()}.");
    }
}
