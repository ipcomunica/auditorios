@extends('laravel-usp-theme::master')

@section('title', 'Triagem de Reservas (Equipe) — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="fas fa-tasks text-primary"></i> Painel de Triagem — Equipe Audiovisual</h1>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0">
            @foreach ($statusOpcoes as $valor => $rotulo)
                @php($qtd = $contadores[$valor] ?? 0)
                <a href="{{ route('equipe.reservas.index', ['status' => $valor]) }}"
                   class="badge {{ \App\Enums\StatusReserva::from($valor)->badgeClass() }} p-2 mr-1 mb-1">
                    {{ $rotulo }}: {{ $qtd }}
                </a>
            @endforeach
            <a href="{{ route('equipe.reservas.exportar', request()->query()) }}" class="btn btn-sm btn-outline-success ml-2 mb-1">
                <i class="fas fa-file-csv"></i> Exportar CSV
            </a>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form method="GET" action="{{ route('equipe.reservas.index') }}" class="form-row align-items-end">
                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="small mb-0">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        @foreach ($statusOpcoes as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(request('status') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <label class="small mb-0">Auditório</label>
                    <select name="auditorio_id" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        @foreach ($auditorios as $aud)
                            <option value="{{ $aud->id }}" @selected((int) request('auditorio_id') === $aud->id)>{{ $aud->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-2 mb-md-0">
                    <label class="small mb-0">Busca (protocolo, evento, responsável ou e-mail)</label>
                    <input type="text" name="busca" class="form-control form-control-sm" value="{{ request('busca') }}">
                </div>
                <div class="col-md-2 mb-2 mb-md-0">
                    <div class="custom-control custom-checkbox pb-1">
                        <input type="checkbox" class="custom-control-input" id="filtro_divulgacao"
                               name="deseja_divulgacao" value="1" @checked(request()->boolean('deseja_divulgacao'))>
                        <label class="custom-control-label small" for="filtro_divulgacao">
                            Quer divulgação
                        </label>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrar</button>
                    <a href="{{ route('equipe.reservas.index') }}" class="btn btn-outline-secondary btn-sm">Limpar</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Protocolo</th>
                        <th>Auditório</th>
                        <th>Datas / Horários</th>
                        <th>Evento / Responsável</th>
                        <th>AV / Divulgação</th>
                        <th>Status</th>
                        <th class="text-right">Triagem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservas as $reserva)
                        <tr @class(['table-warning' => isset($idsComConflito[$reserva->id])])>
                            <td class="text-nowrap font-weight-bold">
                                {{ $reserva->protocolo }}
                                @if (isset($idsComConflito[$reserva->id]))
                                    <div><span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> Conflito pré-reserva</span></div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge text-white" style="background-color: {{ $reserva->auditorio->cor_hex }};">
                                    {{ $reserva->auditorio->nome }}
                                </span>
                            </td>
                            <td class="small text-nowrap">
                                @foreach ($reserva->horarios->take(3) as $h)
                                    <div>{{ $h->resumoFormatado() }}</div>
                                @endforeach
                                @if ($reserva->horarios->count() > 3)
                                    <span class="text-muted">+ {{ $reserva->horarios->count() - 3 }} data(s)</span>
                                @endif
                            </td>
                            <td>
                                <div class="font-weight-bold">{{ $reserva->titulo }}</div>
                                <div class="small text-muted">
                                    {{ $reserva->responsavel_nome }} ({{ $reserva->departamentoExibicao() }}) · {{ $reserva->email_contato }}
                                </div>
                            </td>
                            <td class="small text-nowrap">
                                @if ($reserva->exigeLinkYoutube())
                                    @if (!empty($reserva->todosLinksYoutube()))
                                        <span class="badge badge-success"><i class="fas fa-video"></i> Link YT OK</span>
                                    @elseif ($reserva->transmissao_link_excecao)
                                        <span class="badge badge-info">Exceção YT</span>
                                    @else
                                        <span class="badge badge-warning"><i class="fas fa-video"></i> Falta link YT</span>
                                    @endif
                                @elseif ($reserva->possui_audiovisual)
                                    <span class="badge badge-light border">Gravação</span>
                                @endif
                                @if ($reserva->deseja_divulgacao)
                                    <div><span class="badge badge-primary mt-1"><i class="fas fa-bullhorn"></i> Divulgação</span></div>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge {{ $reserva->status->badgeClass() }}">{{ $reserva->status->label() }}</span>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-sm btn-primary">
                                    Analisar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Nenhuma reserva encontrada para os filtros informados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $reservas->links() }}
    </div>
</div>
@endsection
