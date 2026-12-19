@extends('laravel-usp-theme::master')

@section('title', config('app.name'))

@section('styles')
@parent
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
<style>
    #calendario-auditorios {
        min-height: 620px;
    }
    .fc-event {
        cursor: pointer;
        border-width: 2px !important;
        font-size: 0.85rem;
    }
    .legenda-swatch {
        display: inline-block;
        width: 14px;
        height: 14px;
        border-radius: 3px;
        vertical-align: middle;
        margin-right: 4px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-3">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h1 class="h3 mb-1">
                    <i class="fas fa-calendar-alt text-primary"></i>
                    Reserva de Auditórios
                </h1>
                <p class="text-muted small mb-0">
                    Consulte a disponibilidade dos auditórios Carolina Bori e Aurora Furtado antes de enviar sua solicitação.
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

    {{-- Filtros e Legenda --}}
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center">
            <div class="d-flex flex-wrap align-items-center">
                <span class="small font-weight-bold mr-3">Auditórios:</span>
                @foreach ($auditorios as $auditorio)
                    <div class="custom-control custom-checkbox custom-control-inline mr-3">
                        <input type="checkbox" class="custom-control-input filtro-auditorio"
                               id="aud_{{ $auditorio->slug }}" value="{{ $auditorio->slug }}" checked>
                        <label class="custom-control-label small" for="aud_{{ $auditorio->slug }}">
                            <span class="legenda-swatch" style="background-color: {{ $auditorio->cor_hex }};"></span>
                            <strong>{{ $auditorio->nome }}</strong>
                            <span class="text-muted">({{ $auditorio->capacidade }} lug.)</span>
                        </label>
                    </div>
                @endforeach
            </div>

            <div class="d-flex flex-wrap align-items-center mt-2 mt-lg-0">
                <label for="filtro-status" class="small font-weight-bold mr-2 mb-0">Exibir:</label>
                <select id="filtro-status" class="form-control form-control-sm mr-3" style="width: auto;">
                    <option value="">Confirmadas e Pré-Reservas</option>
                    <option value="confirmada">Apenas Confirmadas</option>
                    <option value="pre_reserva">Apenas Pré-Reservas</option>
                </select>

                <span class="small text-muted mr-3">
                    <span class="legenda-swatch" style="background: #1a73e8;"></span> Confirmada
                    &nbsp;
                    <span class="legenda-swatch" style="background: #fff; border: 2px solid #1a73e8;"></span> Pré-Reserva
                </span>

                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-toggle="dropdown">
                        <i class="fas fa-rss"></i> Assinar Agenda (.ics)
                    </button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="{{ route('agenda.ical', 'todos') }}">Todos os auditórios (.ics)</a>
                        <div class="dropdown-divider"></div>
                        @foreach ($auditorios as $auditorio)
                            <a class="dropdown-item" href="{{ route('agenda.ical', $auditorio->slug) }}">{{ $auditorio->nome }} (.ics)</a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Calendário FullCalendar --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div id="calendario-auditorios"></div>
        </div>
    </div>

    {{-- Lista rápida de próximos eventos (útil também se JS estiver offline) --}}
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong><i class="fas fa-list"></i> Próximos Eventos Agendados</strong>
            <span class="small text-muted">Dados públicos (sem informações pessoais)</span>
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

{{-- Modal de Resumo Público do Evento --}}
<div class="modal fade" id="modalEventoAgenda" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalEventoTitulo">Detalhes do Evento</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body small">
                <p class="mb-2"><strong>Auditório:</strong> <span id="modalEventoAuditorio"></span></p>
                <p class="mb-2"><strong>Localização:</strong> <span id="modalEventoBloco"></span></p>
                <p class="mb-2"><strong>Data e horário:</strong> <span id="modalEventoHorario"></span></p>
                <p class="mb-2"><strong>Status:</strong> <span id="modalEventoStatus" class="badge badge-secondary"></span></p>
                <p class="mb-0 d-none" id="modalEventoDivulgacao">
                    <span class="badge badge-info"><i class="fas fa-bullhorn"></i> Solicitante marcou interesse em divulgação no IPComunica</span>
                </p>
            </div>
            <div class="modal-footer">
                <a href="#" id="modalEventoTriagemBtn" class="btn btn-sm btn-primary d-none">
                    <i class="fas fa-tasks"></i> Abrir na Triagem
                </a>
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/pt-br.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calEl = document.getElementById('calendario-auditorios');
    if (!calEl || typeof FullCalendar === 'undefined') {
        return;
    }

    const endpoint = @json(route('agenda.eventos'));
    const filtroStatus = document.getElementById('filtro-status');
    const checkboxesAud = Array.from(document.querySelectorAll('.filtro-auditorio'));

    function auditoriosSelecionados() {
        return checkboxesAud.filter(c => c.checked).map(c => c.value);
    }

    const calendar = new FullCalendar.Calendar(calEl, {
        locale: 'pt-br',
        initialView: 'dayGridMonth',
        height: 'auto',
        navLinks: true,
        dayMaxEvents: true,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },
        buttonText: {
            today: 'Hoje',
            month: 'Mês',
            week: 'Semana',
            list: 'Lista'
        },
        events: function (info, successCallback, failureCallback) {
            const selecionados = auditoriosSelecionados();
            if (selecionados.length === 0) {
                successCallback([]);
                return;
            }
            const params = new URLSearchParams({
                start: info.startStr,
                end: info.endStr,
                auditorio: selecionados.join(',')
            });
            if (filtroStatus && filtroStatus.value) {
                params.set('status', filtroStatus.value);
            }
            fetch(endpoint + '?' + params.toString(), { credentials: 'same-origin' })
                .then(r => r.json())
                .then(data => successCallback(data))
                .catch(err => failureCallback(err));
        },
        eventClick: function (info) {
            const props = info.event.extendedProps || {};
            document.getElementById('modalEventoTitulo').textContent = info.event.title;
            document.getElementById('modalEventoAuditorio').textContent = props.auditorio || '';
            document.getElementById('modalEventoBloco').textContent = props.bloco || '';
            document.getElementById('modalEventoHorario').textContent = props.horario_formatado || '';

            const st = document.getElementById('modalEventoStatus');
            st.textContent = props.status_label || '';
            st.className = 'badge ' + (props.status === 'confirmada' ? 'badge-success' : 'badge-warning');

            const divEl = document.getElementById('modalEventoDivulgacao');
            divEl.classList.toggle('d-none', !props.deseja_divulgacao);

            const triagemBtn = document.getElementById('modalEventoTriagemBtn');
            if (props.url_triagem) {
                triagemBtn.href = props.url_triagem;
                triagemBtn.classList.remove('d-none');
            } else {
                triagemBtn.classList.add('d-none');
            }

            if (window.jQuery) {
                window.jQuery('#modalEventoAgenda').modal('show');
            }
        }
    });

    calendar.render();

    checkboxesAud.forEach(c => c.addEventListener('change', () => calendar.refetchEvents()));
    if (filtroStatus) {
        filtroStatus.addEventListener('change', () => calendar.refetchEvents());
    }
});
</script>
@endsection
