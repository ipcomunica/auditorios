@extends('laravel-usp-theme::master')

@section('title', "Reserva {$reserva->protocolo} — " . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-1">
                {{ $reserva->protocolo }} — {{ $reserva->titulo }}
            </h1>
            <span class="badge {{ $reserva->status->badgeClass() }} p-2">{{ $reserva->status->label() }}</span>
            <span class="badge text-white p-2 ml-1" style="background-color: {{ $reserva->auditorio->cor_hex }};">
                {{ $reserva->auditorio->nome }} ({{ $reserva->auditorio->bloco }})
            </span>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('reservas.ficha', $reserva) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                <i class="fas fa-clipboard-list"></i> Ficha da Reserva (PDF)
            </a>
            <a href="{{ route('reservas.termo-responsabilidade', $reserva) }}" target="_blank" class="btn btn-sm btn-outline-primary ml-1">
                <i class="fas fa-print"></i> Termo de Responsabilidade (PDF)
            </a>
            <a href="{{ url('/documentos/termo-cessao-imagem-ipusp.docx') }}" class="btn btn-sm btn-outline-secondary ml-1">
                <i class="fas fa-file-word"></i> Termo de Imagem (.docx)
            </a>
        </div>
    </div>

    {{-- Card de Integração Desacoplada com Divulga IPComunica (Caminho B) --}}
    @if ($urlDivulgacao)
        <div class="alert alert-primary border-primary shadow-sm d-flex flex-wrap justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <strong><i class="fas fa-bullhorn"></i> Divulgação no IPComunica liberada!</strong>
                <div class="small">
                    Como sua reserva está confirmada, clique ao lado para continuar o pedido no Sistema de Divulgação já pré-preenchido com os dados do evento
                    @if (!empty($reserva->todosLinksYoutube()))
                        (incluindo o link do YouTube).
                    @else
                        (título, auditório, datas e contato).
                    @endif
                </div>
            </div>
            <a href="{{ $urlDivulgacao }}" target="_blank" rel="noopener" class="btn btn-primary font-weight-bold">
                <i class="fas fa-external-link-alt"></i> Continuar no Divulga IPComunica
            </a>
        </div>
    @elseif ($reserva->deseja_divulgacao && $reserva->status->estaEmAnalise())
        <div class="alert alert-light border small">
            <i class="fas fa-bullhorn text-primary"></i>
            Você marcou <strong>Quero divulgar no IPComunica</strong>. Assim que a reserva for <strong>Confirmada</strong>, o botão para continuar o pedido no Sistema de Divulgação já pré-preenchido (com o link do YouTube, se aplicável) será liberado aqui e no e-mail de confirmação.
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Não foi possível concluir a ação:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (!empty($reserva->alertas_regra))
        <div class="alert alert-dark">
            <strong><i class="fas fa-exclamation-circle"></i> Violações de norma registradas no envio:</strong>
            <ul class="mb-1 mt-1">
                @foreach ($reserva->alertas_regra as $alerta)
                    <li>{{ $alerta }}</li>
                @endforeach
            </ul>
            @if (filled($reserva->justificativa_excecao))
                <div class="small mt-1"><strong>Justificativa do solicitante:</strong> {{ $reserva->justificativa_excecao }}</div>
            @endif
        </div>
    @endif

    @if ($conflitosConfirmados->isNotEmpty())
        <div class="alert alert-danger">
            <strong><i class="fas fa-ban"></i> Conflito com reserva CONFIRMADA:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($conflitosConfirmados as $c)
                    <li>
                        {{ $c->resumoFormatado() }} —
                        <strong>{{ $c->reserva->protocolo }}</strong> ({{ $c->reserva->titulo }})
                        @can('equipe-auditorio')
                            — <a href="{{ route('reservas.show', $c->reserva) }}">abrir</a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($conflitosPreReservas->isNotEmpty())
        <div class="alert alert-warning">
            <strong><i class="fas fa-exclamation-triangle"></i> Conflito com outra pré-reserva em análise:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($conflitosPreReservas as $c)
                    <li>
                        {{ $c->resumoFormatado() }} —
                        <strong>{{ $c->reserva->protocolo }}</strong>
                        @can('equipe-auditorio')
                            ({{ $c->reserva->titulo }} — {{ $c->reserva->responsavel_nome }})
                            — <a href="{{ route('reservas.show', $c->reserva) }}">ver concorrente</a>
                        @endcan
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-lg-7">
            {{-- Datas e Horários --}}
            <div class="card shadow-sm mb-3">
                <div class="card-header font-weight-bold bg-light">Datas, Horários e Links de Transmissão</div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Horário</th>
                                <th>Link YouTube</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($reserva->horarios as $h)
                                <tr>
                                    <td class="text-nowrap">{{ $h->data->format('d/m/Y') }}</td>
                                    <td class="text-nowrap">{{ $h->horaInicioCurta() }} – {{ $h->horaFimCurta() }}</td>
                                    <td>
                                        @if (filled($h->link_transmissao))
                                            <a href="{{ $h->link_transmissao }}" target="_blank" rel="noopener">{{ $h->link_transmissao }}</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (filled($reserva->links_transmissao))
                    <div class="card-footer small">
                        <strong>Links gerais / Playlist:</strong>
                        <div style="white-space: pre-line;">{{ $reserva->links_transmissao }}</div>
                    </div>
                @elseif ($reserva->transmissao_link_excecao)
                    <div class="card-footer small text-info">
                        <strong>Exceção de link de transmissão:</strong> {{ $reserva->transmissao_excecao_motivo }}
                    </div>
                @endif
            </div>

            {{-- Dados completos --}}
            <div class="card shadow-sm mb-3">
                <div class="card-header font-weight-bold bg-light">Detalhes da Solicitação</div>
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Responsável</dt>
                        <dd class="col-sm-8">{{ $reserva->responsavel_nome }} (NUSP {{ $reserva->responsavel_nusp }})</dd>

                        <dt class="col-sm-4">Departamento / Setor</dt>
                        <dd class="col-sm-8">{{ $reserva->departamentoExibicao() }}</dd>

                        <dt class="col-sm-4">Contato</dt>
                        <dd class="col-sm-8">{{ $reserva->email_contato }} · {{ $reserva->telefone }}</dd>

                        <dt class="col-sm-4">Finalidade</dt>
                        <dd class="col-sm-8">{{ $reserva->finalidadeExibicao() }}</dd>

                        @if ($reserva->outra_instituicao)
                            <dt class="col-sm-4">Instituição parceira</dt>
                            <dd class="col-sm-8">{{ $reserva->outra_instituicao_nome }}</dd>
                        @endif

                        <dt class="col-sm-4">Inscrições</dt>
                        <dd class="col-sm-8">
                            {{ $reserva->inscricaoExibicao() }}
                            @if (filled($reserva->pago_detalhes))
                                <div class="text-muted">{{ $reserva->pago_detalhes }}</div>
                            @endif
                        </dd>

                        <dt class="col-sm-4">Público estimado</dt>
                        <dd class="col-sm-8">{{ $reserva->publico_estimado }} pessoas</dd>

                        <dt class="col-sm-4">Espaços / Apoio</dt>
                        <dd class="col-sm-8">
                            @if ($reserva->auditorio->tem_vao_livre)
                                Vão Livre: <strong>{{ $reserva->uso_vao_livre ? 'Sim' : 'Não' }}</strong> ·
                            @endif
                            @if ($reserva->auditorio->tem_copa)
                                Coffee-break: <strong>{{ $reserva->coffee_break ? 'Sim' : 'Não' }}</strong> ·
                            @endif
                            Divulgação IPComunica: <strong>{{ $reserva->deseja_divulgacao ? 'Sim' : 'Não' }}</strong>
                        </dd>

                        <dt class="col-sm-4">Recursos</dt>
                        <dd class="col-sm-8">
                            {{ !empty($reserva->recursos) ? implode(', ', $reserva->recursos) : 'Nenhum selecionado' }}
                            @if (filled($reserva->recursos_outros))
                                <div class="text-muted">Outros: {{ $reserva->recursos_outros }}</div>
                            @endif
                        </dd>

                        @if (filled($reserva->observacoes_horario))
                            <dt class="col-sm-4">Obs. de horário</dt>
                            <dd class="col-sm-8">{{ $reserva->observacoes_horario }}</dd>
                        @endif

                        <dt class="col-sm-4">Audiovisual (YouTube)</dt>
                        <dd class="col-sm-8">{{ $reserva->tipoAudiovisualExibicao() }}</dd>

                        @if ($reserva->possui_audiovisual)
                            @if (filled($reserva->justificativa_transmissao))
                                <dt class="col-sm-4">Justificativa AV</dt>
                                <dd class="col-sm-8">{{ $reserva->justificativa_transmissao }}</dd>
                            @endif
                            @if (filled($reserva->descricao_youtube))
                                <dt class="col-sm-4">Descrição YouTube</dt>
                                <dd class="col-sm-8" style="white-space: pre-line;">{{ $reserva->descricao_youtube }}</dd>
                            @endif
                            @if (filled($reserva->outras_infos_youtube))
                                <dt class="col-sm-4">Outras infos YT</dt>
                                <dd class="col-sm-8">{{ $reserva->outras_infos_youtube }}</dd>
                            @endif
                        @endif

                        @if (filled($reserva->programacao_path) || filled($reserva->thumbnail_path))
                            <dt class="col-sm-4">Anexos privados</dt>
                            <dd class="col-sm-8">
                                @if (filled($reserva->programacao_path))
                                    <a href="{{ route('reservas.arquivo', [$reserva, 'programacao']) }}" class="btn btn-xs btn-outline-secondary mr-1">
                                        <i class="fas fa-download"></i> Programação
                                    </a>
                                @endif
                                @if (filled($reserva->thumbnail_path))
                                    <a href="{{ route('reservas.arquivo', [$reserva, 'thumbnail']) }}" class="btn btn-xs btn-outline-secondary">
                                        <i class="fas fa-image"></i> Thumbnail YouTube
                                    </a>
                                @endif
                            </dd>
                        @endif

                        @if (filled($reserva->motivo_recusa))
                            <dt class="col-sm-4 text-danger">Motivo da recusa</dt>
                            <dd class="col-sm-8 text-danger">{{ $reserva->motivo_recusa }}</dd>
                        @endif

                        @if (filled($reserva->observacao_equipe))
                            <dt class="col-sm-4">Observação da equipe</dt>
                            <dd class="col-sm-8">{{ $reserva->observacao_equipe }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            @can('triar', $reserva)
                <div class="card shadow-sm border-primary mb-3">
                    <div class="card-header bg-primary text-white font-weight-bold">
                        <i class="fas fa-tasks"></i> Triagem da Equipe
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('equipe.reservas.triagem', $reserva) }}">
                            @csrf
                            @method('PATCH')

                            @if ($reserva->exigeLinkYoutube())
                                <div class="alert alert-info small py-2">
                                    <i class="fas fa-video"></i>
                                    <strong>Transmissão ao vivo solicitada:</strong> para <strong>Confirmar</strong>, informe pelo menos um link do YouTube abaixo (ou marque a exceção justificada).
                                </div>

                                <div class="form-group">
                                    <label for="links_transmissao" class="small font-weight-bold">Link(s) do YouTube (geral ou playlist)</label>
                                    <textarea name="links_transmissao" id="links_transmissao" rows="2" class="form-control form-control-sm"
                                              placeholder="https://youtube.com/live/...">{{ old('links_transmissao', $reserva->links_transmissao) }}</textarea>
                                </div>

                                @foreach ($reserva->horarios as $h)
                                    <div class="form-group">
                                        <label class="small mb-0">Link específico para {{ $h->resumoFormatado() }} (opcional)</label>
                                        <input type="url" name="horarios_links[{{ $h->id }}]" class="form-control form-control-sm"
                                               value="{{ old('horarios_links.' . $h->id, $h->link_transmissao) }}"
                                               placeholder="https://youtube.com/live/...">
                                    </div>
                                @endforeach

                                <div class="custom-control custom-checkbox mb-2">
                                    <input type="checkbox" class="custom-control-input" id="transmissao_link_excecao"
                                           name="transmissao_link_excecao" value="1"
                                           @checked(old('transmissao_link_excecao', $reserva->transmissao_link_excecao))>
                                    <label class="custom-control-label small" for="transmissao_link_excecao">
                                        Exceção: transmissão em canal externo ou link gerado no dia
                                    </label>
                                </div>

                                <div class="form-group">
                                    <input type="text" name="transmissao_excecao_motivo" class="form-control form-control-sm"
                                           value="{{ old('transmissao_excecao_motivo', $reserva->transmissao_excecao_motivo) }}"
                                           placeholder="Motivo da exceção (obrigatório se marcado acima)">
                                </div>
                            @endif

                            <div class="form-group">
                                <label for="observacao_equipe" class="small font-weight-bold">Observação da equipe (vai no e-mail)</label>
                                <textarea name="observacao_equipe" id="observacao_equipe" rows="2" class="form-control form-control-sm">{{ old('observacao_equipe', $reserva->observacao_equipe) }}</textarea>
                            </div>

                            <div class="form-group">
                                <label for="motivo_recusa" class="small font-weight-bold">Motivo da recusa (obrigatório ao recusar)</label>
                                <textarea name="motivo_recusa" id="motivo_recusa" rows="2" class="form-control form-control-sm">{{ old('motivo_recusa', $reserva->motivo_recusa) }}</textarea>
                            </div>

                            <div class="d-flex flex-wrap">
                                <button type="submit" name="acao" value="confirmar" class="btn btn-success btn-sm mr-1 mb-1">
                                    <i class="fas fa-check"></i> Confirmar
                                </button>
                                <button type="submit" name="acao" value="pendente" class="btn btn-info btn-sm mr-1 mb-1">
                                    <i class="fas fa-clock"></i> Pendente
                                </button>
                                <button type="submit" name="acao" value="recusar" class="btn btn-danger btn-sm mr-1 mb-1">
                                    <i class="fas fa-times"></i> Recusar
                                </button>
                                <button type="submit" name="acao" value="cancelar" class="btn btn-secondary btn-sm mb-1"
                                        onclick="return confirm('Confirma o cancelamento desta reserva?');">
                                    <i class="fas fa-ban"></i> Cancelar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            @endcan

            @if ($reserva->status->podeSerCanceladaPeloSolicitante())
                @can('cancel', $reserva)
                    <div class="card shadow-sm mb-3">
                        <div class="card-header bg-light font-weight-bold small">Cancelar Solicitação</div>
                        <div class="card-body">
                            <p class="small text-muted mb-2">
                                Lembrete: cancelamentos devem ser comunicados com pelo menos 24 horas de antecedência.
                            </p>
                            <form method="POST" action="{{ route('reservas.cancelar', $reserva) }}"
                                  onsubmit="return confirm('Tem certeza que deseja cancelar esta reserva?');">
                                @csrf
                                <div class="form-group mb-2">
                                    <input type="text" name="motivo_cancelamento" class="form-control form-control-sm"
                                           placeholder="Motivo do cancelamento (opcional)">
                                </div>
                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                    <i class="fas fa-ban"></i> Cancelar minha reserva
                                </button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif

            <div class="card shadow-sm">
                <div class="card-header bg-light font-weight-bold small">Histórico de Movimentações</div>
                <ul class="list-group list-group-flush small">
                    @forelse ($reserva->historicos as $hist)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <strong>{{ $hist->status_novo }}</strong>
                                <span class="text-muted">{{ $hist->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="text-muted">
                                {{ $hist->usuario?->name ?? 'Sistema / Importação' }}
                            </div>
                            @if (filled($hist->observacao))
                                <div class="mt-1">{{ $hist->observacao }}</div>
                            @endif
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Sem registros de histórico.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
