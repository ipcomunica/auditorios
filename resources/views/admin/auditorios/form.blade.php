@extends('laravel-usp-theme::master')

@section('title', ($auditorio->exists ? 'Editar' : 'Novo') . ' Auditório — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0">
            <i class="fas fa-building text-primary"></i>
            {{ $auditorio->exists ? "Editar Auditório: {$auditorio->nome}" : 'Novo Auditório' }}
        </h1>
        <a href="{{ route('admin.auditorios.index') }}" class="btn btn-sm btn-outline-secondary">Voltar</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ $auditorio->exists ? route('admin.auditorios.update', $auditorio) : route('admin.auditorios.store') }}">
                @csrf
                @if ($auditorio->exists)
                    @method('PUT')
                @endif

                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label for="nome">Nome *</label>
                        <input type="text" name="nome" id="nome" class="form-control" value="{{ old('nome', $auditorio->nome) }}" required>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="bloco">Bloco / Localização *</label>
                        <input type="text" name="bloco" id="bloco" class="form-control" value="{{ old('bloco', $auditorio->bloco) }}" required>
                    </div>
                    <div class="form-group col-md-2">
                        <label for="capacidade">Lotação *</label>
                        <input type="number" name="capacidade" id="capacidade" min="1" max="2000" class="form-control" value="{{ old('capacidade', $auditorio->capacidade) }}" required>
                    </div>
                    <div class="form-group col-md-1">
                        <label for="cor_hex">Cor *</label>
                        <input type="color" name="cor_hex" id="cor_hex" class="form-control" value="{{ old('cor_hex', $auditorio->cor_hex ?: '#1a73e8') }}" required>
                    </div>
                </div>

                <div class="form-group">
                    <div class="custom-control custom-checkbox custom-control-inline">
                        <input type="checkbox" class="custom-control-input" id="tem_vao_livre" name="tem_vao_livre" value="1" @checked(old('tem_vao_livre', $auditorio->tem_vao_livre))>
                        <label class="custom-control-label" for="tem_vao_livre">Possui Vão Livre</label>
                    </div>
                    <div class="custom-control custom-checkbox custom-control-inline">
                        <input type="checkbox" class="custom-control-input" id="tem_copa" name="tem_copa" value="1" @checked(old('tem_copa', $auditorio->tem_copa))>
                        <label class="custom-control-label" for="tem_copa">Possui Copa / Coffee-break</label>
                    </div>
                    <div class="custom-control custom-checkbox custom-control-inline">
                        <input type="checkbox" class="custom-control-input" id="ativo" name="ativo" value="1" @checked(old('ativo', $auditorio->ativo))>
                        <label class="custom-control-label" for="ativo">Ativo para novas reservas</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
