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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TriagemReservaController extends Controller
{
    public function __construct(
        private ValidacaoReservaService $validacao
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('triar', Reserva::class);

        $reservas = $this->queryFiltrada($request)->paginate(25)->withQueryString();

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

    public function exportarCsv(Request $request): StreamedResponse
    {
        $this->authorize('triar', Reserva::class);

        $reservas = $this->queryFiltrada($request)->get();
        $nomeArquivo = 'reservas-auditorios-' . now()->format('Y-m-d_Hi') . '.csv';

        return response()->streamDownload(function () use ($reservas): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM para abrir acentos corretamente no Excel (Windows)
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Protocolo',
                'Status',
                'Auditório',
                'Datas e Horários',
                'Evento',
                'Responsável',
                'NUSP',
                'Departamento',
                'E-mail',
                'Telefone',
                'Público Estimado',
                'Audiovisual',
                'Links YouTube',
                'Quero Divulgar IPComunica',
                'Criado em',
            ], ';');

            foreach ($reservas as $r) {
                $datas = $r->horarios->map(fn ($h) => $h->resumoFormatado())->implode(' | ');
                $links = implode(' | ', $r->todosLinksYoutube());

                fputcsv($out, [
                    $r->protocolo,
                    $r->status->label(),
                    $r->auditorio->nome,
                    $datas,
                    $r->titulo,
                    $r->responsavel_nome,
                    $r->responsavel_nusp,
                    $r->departamentoExibicao(),
                    $r->email_contato,
                    $r->telefone,
                    $r->publico_estimado,
                    $r->tipoAudiovisualExibicao(),
                    $links,
                    $r->deseja_divulgacao ? 'Sim' : 'Não',
                    $r->created_at?->format('d/m/Y H:i') ?? '',
                ], ';');
            }

            fclose($out);
        }, $nomeArquivo, [
            'Content-Type' => 'text/csv; charset=UTF-8',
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

    /**
     * @return Builder<Reserva>
     */
    private function queryFiltrada(Request $request): Builder
    {
        $query = Reserva::query()
            ->with(['auditorio', 'horarios'])
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('auditorio_id')) {
            $query->where('auditorio_id', $request->integer('auditorio_id'));
        }

        if ($request->boolean('deseja_divulgacao')) {
            $query->where('deseja_divulgacao', true);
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

        return $query;
    }
}
