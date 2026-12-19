@extends('laravel-usp-theme::master')

@section('title', 'Administração: Feriados e Recessos — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <h1 class="h4 mb-3"><i class="fas fa-calendar-times text-primary"></i> Administração — Feriados, Pontes e Recessos</h1>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-light font-weight-bold small">Adicionar / Atualizar Feriado ou Recesso</div>
        <div class="card-body py-2">
            <form method="POST" action="{{ route('admin.feriados.store') }}" class="form-row align-items-end">
                @csrf
                <div class="col-md-3 mb-2 mb-md-0">
                    <label for="data" class="small mb-0">Data *</label>
                    <input type="date" name="data" id="data" class="form-control form-control-sm" value="{{ old('data') }}" required>
                </div>
                <div class="col-md-7 mb-2 mb-md-0">
                    <label for="descricao" class="small mb-0">Descrição *</label>
                    <input type="text" name="descricao" id="descricao" class="form-control form-control-sm"
                           value="{{ old('descricao') }}" placeholder="Ex.: Recesso de fim de ano / Ponte de feriado" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                        <i class="fas fa-plus"></i> Salvar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Data</th>
                        <th>Descrição</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($feriados as $feriado)
                        <tr>
                            <td class="text-nowrap font-weight-bold">{{ $feriado->data->format('d/m/Y') }}</td>
                            <td>{{ $feriado->descricao }}</td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('admin.feriados.destroy', $feriado) }}" class="d-inline"
                                      onsubmit="return confirm('Remover este feriado/recesso?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">Nenhum feriado cadastrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $feriados->links() }}</div>
</div>
@endsection
