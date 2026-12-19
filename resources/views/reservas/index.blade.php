@extends('laravel-usp-theme::master')

@section('title', 'Minhas Reservas — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="fas fa-list-alt text-primary"></i> Minhas Reservas</h1>
        <a href="{{ route('reservas.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus-circle"></i> Nova Reserva
        </a>
    </div>

    <form method="GET" action="{{ route('reservas.index') }}" class="form-inline mb-3">
        <label for="status" class="mr-2 small font-weight-bold">Filtrar por status:</label>
        <select name="status" id="status" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
            <option value="">Todos</option>
            @foreach ($statusOpcoes as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(request('status') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @if (request()->filled('status'))
            <a href="{{ route('reservas.index') }}" class="btn btn-sm btn-outline-secondary">Limpar</a>
        @endif
    </form>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Protocolo</th>
                        <th>Auditório</th>
                        <th>Evento</th>
                        <th>Datas / Horários</th>
                        <th>Status</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reservas as $reserva)
                        <tr>
                            <td class="text-nowrap font-weight-bold">{{ $reserva->protocolo }}</td>
                            <td class="text-nowrap">{{ $reserva->auditorio->nome }}</td>
                            <td>
                                {{ $reserva->titulo }}
                                @if ($reserva->possui_audiovisual)
                                    <span class="badge badge-light border ml-1" title="{{ $reserva->tipoAudiovisualExibicao() }}">
                                        <i class="fas fa-video"></i> AV
                                    </span>
                                @endif
                            </td>
                            <td class="small">
                                @foreach ($reserva->horarios->take(3) as $h)
                                    <div>{{ $h->resumoFormatado() }}</div>
                                @endforeach
                                @if ($reserva->horarios->count() > 3)
                                    <span class="text-muted">+ {{ $reserva->horarios->count() - 3 }} data(s)</span>
                                @endif
                            </td>
                            <td class="text-nowrap">
                                <span class="badge {{ $reserva->status->badgeClass() }}">{{ $reserva->status->label() }}</span>
                            </td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('reservas.show', $reserva) }}" class="btn btn-sm btn-outline-primary">
                                    Detalhes
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Você ainda não possui solicitações de reserva.
                                <a href="{{ route('reservas.create') }}">Clique aqui para solicitar.</a>
                            </td>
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
