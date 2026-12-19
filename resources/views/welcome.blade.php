@extends('laravel-usp-theme::master')

@section('title', config('app.name'))

@section('content')
<div class="container py-3">
    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-1">
                    <i class="fas fa-university text-primary"></i>
                    Sistema de Reserva de Auditórios — IPUSP
                </h1>
                <p class="text-muted mb-0">
                    Solicitação, acompanhamento e agenda dos auditórios Carolina Bori e Aurora Furtado.
                </p>
            </div>
            <div class="mt-2 mt-md-0">
                @auth
                    <a href="{{ route('reservas.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus-circle"></i> Nova Reserva
                    </a>
                    <a href="{{ route('reservas.index') }}" class="btn btn-outline-secondary ml-1">
                        <i class="fas fa-list-alt"></i> Minhas Reservas
                    </a>
                    @can('equipe-auditorio')
                        <a href="{{ route('equipe.reservas.index') }}" class="btn btn-outline-info ml-1">
                            <i class="fas fa-tasks"></i> Triagem (Equipe)
                        </a>
                    @endcan
                @else
                    @if(app()->environment('local'))
                        <a href="{{ route('dev.login') }}" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Entrar (Dev)
                        </a>
                    @else
                        <a href="{{ url('login') }}" class="btn btn-primary">
                            <i class="fas fa-sign-in-alt"></i> Entrar com Senha Única USP
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </div>

    <div class="row mb-4">
        @foreach ($auditorios as $auditorio)
            <div class="col-md-6 mb-3 mb-md-0">
                <div class="card h-100 border-left" style="border-left: 4px solid {{ $auditorio->cor_hex }} !important;">
                    <div class="card-body">
                        <h2 class="h5 mb-1">{{ $auditorio->nome }}</h2>
                        <p class="text-muted small mb-2">{{ $auditorio->bloco }}</p>
                        <div>
                            <span class="badge badge-light border">Lotação: {{ $auditorio->capacidade }} lugares</span>
                            @if ($auditorio->tem_vao_livre)
                                <span class="badge badge-light border">Vão Livre disponível</span>
                            @endif
                            @if ($auditorio->tem_copa)
                                <span class="badge badge-light border">Copa / Coffee-break</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong><i class="fas fa-calendar-check"></i> Próximos Eventos Agendados</strong>
            <span class="small text-muted">Agenda pública (sem dados pessoais)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Data</th>
                        <th>Horário</th>
                        <th>Auditório</th>
                        <th>Evento</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proximosHorarios as $horario)
                        <tr>
                            <td class="text-nowrap">{{ $horario->data->format('d/m/Y') }}</td>
                            <td class="text-nowrap">{{ $horario->horaInicioCurta() }} – {{ $horario->horaFimCurta() }}</td>
                            <td class="text-nowrap">
                                <span class="badge text-white" style="background-color: {{ $horario->reserva->auditorio->cor_hex }};">
                                    {{ $horario->reserva->auditorio->nome }}
                                </span>
                            </td>
                            <td>{{ $horario->reserva->titulo }}</td>
                            <td class="text-nowrap">
                                <span class="badge {{ $horario->reserva->status->badgeClass() }}">
                                    {{ $horario->reserva->status->label() }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">
                                Nenhum evento futuro cadastrado até o momento.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
