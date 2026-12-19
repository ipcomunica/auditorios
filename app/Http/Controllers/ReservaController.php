<?php

namespace App\Http\Controllers;

use App\Enums\StatusReserva;
use App\Http\Requests\StoreReservaRequest;
use App\Mail\NovaReservaEquipe;
use App\Mail\ReservaRecebidaSolicitante;
use App\Mail\ReservaRecusaAutomatica;
use App\Mail\ReservaStatusAtualizado;
use App\Models\Auditorio;
use App\Models\Configuracao;
use App\Models\Reserva;
use App\Models\ReservaHistorico;
use App\Models\ReservaHorario;
use App\Services\IntegracaoDivulgaService;
use App\Services\ValidacaoReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public function __construct(
        private ValidacaoReservaService $validacao,
        private IntegracaoDivulgaService $integracaoDivulga
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Reserva::class);

        $query = Reserva::query()
            ->with(['auditorio', 'horarios'])
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $reservas = $query->paginate(25)->withQueryString();

        return view('reservas.index', [
            'reservas' => $reservas,
            'statusOpcoes' => StatusReserva::opcoes(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Reserva::class);

        return view('reservas.create', [
            'auditorios' => Auditorio::ativos()->orderBy('nome')->get(),
            'departamentos' => Reserva::DEPARTAMENTOS,
            'finalidades' => Reserva::FINALIDADES,
            'recursos' => Reserva::RECURSOS,
            'tiposAudiovisual' => Reserva::TIPOS_AUDIOVISUAL,
            'antecedenciaMinima' => Configuracao::inteiro('antecedencia_minima_dias', 8),
            'horaAbertura' => Configuracao::valor('hora_abertura', '08:00'),
            'horaFechamento' => Configuracao::valor('hora_fechamento', '18:00'),
        ]);
    }

    public function store(StoreReservaRequest $request): RedirectResponse
    {
        $this->authorize('create', Reserva::class);

        $auditorio = Auditorio::findOrFail($request->integer('auditorio_id'));
        $horarios = $this->validacao->normalizarHorarios($request->input('horarios', []));

        $alertas = $this->validacao->avaliarRegrasSuaves(
            $auditorio,
            $horarios,
            $request->integer('publico_estimado')
        );

        if (!empty($alertas) && !$request->boolean('confirmar_envio_com_recusa')) {
            return back()
                ->withInput($request->except(['programacao', 'thumbnail']))
                ->with('alertas_confirmacao', $alertas);
        }

        $conflitosPre = $this->validacao->conflitosPreReservas($auditorio->id, $horarios);
        $statusInicial = empty($alertas)
            ? StatusReserva::PreReserva
            : StatusReserva::RecusadaAutomaticamente;

        $reserva = DB::transaction(function () use ($request, $auditorio, $horarios, $alertas, $statusInicial): Reserva {
            $protocolo = Reserva::gerarProtocolo();

            $programacaoPath = $request->hasFile('programacao')
                ? $request->file('programacao')->store("reservas/{$protocolo}", 'local')
                : null;

            $thumbnailPath = $request->hasFile('thumbnail')
                ? $request->file('thumbnail')->store("reservas/{$protocolo}", 'local')
                : null;

            $possuiAudiovisual = $request->boolean('possui_audiovisual');

            $reserva = Reserva::create([
                'protocolo' => $protocolo,
                'user_id' => $request->user()->id,
                'auditorio_id' => $auditorio->id,
                'status' => $statusInicial,
                'responsavel_nome' => $request->string('responsavel_nome')->trim()->toString(),
                'responsavel_nusp' => $request->string('responsavel_nusp')->trim()->toString(),
                'departamento' => $request->string('departamento')->toString(),
                'departamento_outro' => $request->input('departamento') === 'Outro'
                    ? $request->string('departamento_outro')->trim()->toString()
                    : null,
                'telefone' => $request->string('telefone')->trim()->toString(),
                'email_contato' => $request->string('email_contato')->trim()->toString(),
                'titulo' => $request->string('titulo')->trim()->toString(),
                'finalidade' => $request->string('finalidade')->toString(),
                'finalidade_outro' => $request->input('finalidade') === 'Outro'
                    ? $request->string('finalidade_outro')->trim()->toString()
                    : null,
                'outra_instituicao' => $request->boolean('outra_instituicao'),
                'outra_instituicao_nome' => $request->boolean('outra_instituicao')
                    ? $request->string('outra_instituicao_nome')->trim()->toString()
                    : null,
                'inscricao_tipo' => $request->string('inscricao_tipo')->toString(),
                'pago_detalhes' => $request->input('inscricao_tipo') === 'paga'
                    ? $request->string('pago_detalhes')->trim()->toString()
                    : null,
                'publico_estimado' => $request->integer('publico_estimado'),
                'uso_vao_livre' => $auditorio->tem_vao_livre && $request->boolean('uso_vao_livre'),
                'coffee_break' => $auditorio->tem_copa && $request->boolean('coffee_break'),
                'recursos' => array_values($request->input('recursos', [])),
                'recursos_outros' => $request->filled('recursos_outros')
                    ? $request->string('recursos_outros')->trim()->toString()
                    : null,
                'observacoes_horario' => $request->filled('observacoes_horario')
                    ? $request->string('observacoes_horario')->trim()->toString()
                    : null,
                'programacao_path' => $programacaoPath,
                'deseja_divulgacao' => $request->boolean('deseja_divulgacao'),
                'possui_audiovisual' => $possuiAudiovisual,
                'tipo_audiovisual' => $possuiAudiovisual ? $request->string('tipo_audiovisual')->toString() : null,
                'justificativa_transmissao' => $possuiAudiovisual ? $request->string('justificativa_transmissao')->trim()->toString() : null,
                'descricao_youtube' => $possuiAudiovisual && $request->filled('descricao_youtube')
                    ? $request->string('descricao_youtube')->trim()->toString()
                    : null,
                'thumbnail_path' => $possuiAudiovisual ? $thumbnailPath : null,
                'outras_infos_youtube' => $possuiAudiovisual && $request->filled('outras_infos_youtube')
                    ? $request->string('outras_infos_youtube')->trim()->toString()
                    : null,
                'aceite_normas' => true,
                'aceite_termos_imagem' => $possuiAudiovisual && $request->boolean('aceite_termos_imagem'),
                'aceite_termos_em' => now(),
                'alertas_regra' => !empty($alertas) ? $alertas : null,
                'justificativa_excecao' => !empty($alertas) && $request->filled('justificativa_excecao')
                    ? $request->string('justificativa_excecao')->trim()->toString()
                    : null,
            ]);

            foreach ($horarios as $slot) {
                ReservaHorario::create([
                    'reserva_id' => $reserva->id,
                    'data' => $slot['data'],
                    'hora_inicio' => $slot['hora_inicio'],
                    'hora_fim' => $slot['hora_fim'],
                ]);
            }

            ReservaHistorico::create([
                'reserva_id' => $reserva->id,
                'user_id' => $request->user()->id,
                'status_anterior' => null,
                'status_novo' => $statusInicial->value,
                'observacao' => empty($alertas)
                    ? 'Solicitação enviada pelo solicitante.'
                    : 'Enviada com ciência de violação de norma (recusa automática): ' . implode(' | ', $alertas),
                'created_at' => now(),
            ]);

            return $reserva->load(['auditorio', 'horarios']);
        });

        $emailEquipe = Configuracao::valor('email_equipe', 'audiovisual.ip@usp.br');
        $temConflitoPre = $conflitosPre->isNotEmpty();

        if ($statusInicial === StatusReserva::RecusadaAutomaticamente) {
            Mail::to($reserva->email_contato)->send(new ReservaRecusaAutomatica($reserva));
        } else {
            Mail::to($reserva->email_contato)->send(new ReservaRecebidaSolicitante($reserva, $temConflitoPre));
        }

        if (filled($emailEquipe)) {
            Mail::to($emailEquipe)->send(new NovaReservaEquipe($reserva, $temConflitoPre));
        }

        $mensagem = $statusInicial === StatusReserva::RecusadaAutomaticamente
            ? "Solicitação {$reserva->protocolo} registrada como Recusada Automaticamente. Caso possua autorização excepcional, entre em contato com o setor informando o protocolo."
            : "Pré-reserva {$reserva->protocolo} enviada com sucesso! Aguarde a análise da equipe.";

        return redirect()
            ->route('reservas.show', $reserva)
            ->with($statusInicial === StatusReserva::RecusadaAutomaticamente ? 'alert-warning' : 'alert-success', $mensagem);
    }

    public function show(Reserva $reserva): View
    {
        $this->authorize('view', $reserva);

        $reserva->load(['auditorio', 'horarios', 'historicos.usuario', 'decisor']);

        $slots = $reserva->horarios->map(fn ($h) => [
            'data' => $h->data->toDateString(),
            'hora_inicio' => $h->hora_inicio,
            'hora_fim' => $h->hora_fim,
        ])->all();

        $conflitosPreReservas = $this->validacao->conflitosPreReservas($reserva->auditorio_id, $slots, $reserva->id);
        $conflitosConfirmados = $this->validacao->conflitosConfirmados($reserva->auditorio_id, $slots, $reserva->id);

        $urlDivulgacao = ($reserva->deseja_divulgacao && $reserva->status === StatusReserva::Confirmada)
            ? $this->integracaoDivulga->montarUrlDivulgacao($reserva)
            : null;

        return view('reservas.show', [
            'reserva' => $reserva,
            'conflitosPreReservas' => $conflitosPreReservas,
            'conflitosConfirmados' => $conflitosConfirmados,
            'urlDivulgacao' => $urlDivulgacao,
        ]);
    }

    public function cancelar(Request $request, Reserva $reserva): RedirectResponse
    {
        $this->authorize('cancel', $reserva);

        $request->validate([
            'motivo_cancelamento' => ['nullable', 'string', 'max:1000'],
        ]);

        $statusAnterior = $reserva->status->value;
        $motivo = $request->string('motivo_cancelamento')->trim()->toString();

        DB::transaction(function () use ($request, $reserva, $statusAnterior, $motivo): void {
            $reserva->update([
                'status' => StatusReserva::Cancelada,
            ]);

            ReservaHistorico::create([
                'reserva_id' => $reserva->id,
                'user_id' => $request->user()->id,
                'status_anterior' => $statusAnterior,
                'status_novo' => StatusReserva::Cancelada->value,
                'observacao' => $motivo !== '' ? "Cancelada: {$motivo}" : 'Cancelada pelo solicitante.',
                'created_at' => now(),
            ]);
        });

        $emailEquipe = Configuracao::valor('email_equipe', 'audiovisual.ip@usp.br');
        $mail = Mail::to($reserva->email_contato);
        if (filled($emailEquipe)) {
            $mail->bcc($emailEquipe);
        }
        $mail->send(new ReservaStatusAtualizado($reserva->fresh(['auditorio', 'horarios'])));

        return redirect()
            ->route('reservas.show', $reserva)
            ->with('alert-info', "Reserva {$reserva->protocolo} cancelada.");
    }

    public function termoResponsabilidade(Reserva $reserva): View
    {
        $this->authorize('view', $reserva);
        $reserva->load(['auditorio', 'horarios']);

        return view('reservas.termo-responsabilidade', compact('reserva'));
    }

    public function ficha(Reserva $reserva): View
    {
        $this->authorize('view', $reserva);
        $reserva->load(['auditorio', 'horarios', 'decisor']);

        return view('reservas.ficha', compact('reserva'));
    }
}
