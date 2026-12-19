@extends('laravel-usp-theme::master')

@section('title', 'Administração: Configurações — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <h1 class="h4 mb-3"><i class="fas fa-sliders-h text-primary"></i> Administração — Configurações do Sistema</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php($mapa = $configuracoes->keyBy('chave'))

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.configuracoes.update') }}">
                @csrf
                @method('PUT')

                <div class="form-row">
                    <div class="form-group col-md-3">
                        <label for="antecedencia_minima_dias">Antecedência mínima interna (dias) *</label>
                        <input type="number" name="antecedencia_minima_dias" id="antecedencia_minima_dias" min="0" max="180"
                               class="form-control" value="{{ old('antecedencia_minima_dias', $mapa->get('antecedencia_minima_dias')?->valor ?? 8) }}" required>
                        <small class="form-text text-muted">Tolerância interna (o texto informativo para o solicitante exibe 10 dias).</small>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="antecedencia_maxima_dias">Antecedência máxima (dias) *</label>
                        <input type="number" name="antecedencia_maxima_dias" id="antecedencia_maxima_dias" min="30" max="730"
                               class="form-control" value="{{ old('antecedencia_maxima_dias', $mapa->get('antecedencia_maxima_dias')?->valor ?? 365) }}" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="hora_abertura">Horário regular — abertura *</label>
                        <input type="time" name="hora_abertura" id="hora_abertura"
                               class="form-control" value="{{ old('hora_abertura', $mapa->get('hora_abertura')?->valor ?? '08:00') }}" required>
                    </div>
                    <div class="form-group col-md-3">
                        <label for="hora_fechamento">Horário regular — fechamento *</label>
                        <input type="time" name="hora_fechamento" id="hora_fechamento"
                               class="form-control" value="{{ old('hora_fechamento', $mapa->get('hora_fechamento')?->valor ?? '18:00') }}" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="email_equipe">E-mail da equipe (recebe notificações e cópias) *</label>
                        <input type="email" name="email_equipe" id="email_equipe" class="form-control"
                               value="{{ old('email_equipe', $mapa->get('email_equipe')?->valor ?? 'audiovisual.ip@usp.br') }}" required>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="email_duvidas">E-mail de resposta (Reply-To / dúvidas) *</label>
                        <input type="email" name="email_duvidas" id="email_duvidas" class="form-control"
                               value="{{ old('email_duvidas', $mapa->get('email_duvidas')?->valor ?? 'coordep@usp.br') }}" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Configurações
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
