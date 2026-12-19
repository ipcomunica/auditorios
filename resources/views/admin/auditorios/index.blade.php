@extends('laravel-usp-theme::master')

@section('title', 'Administração: Auditórios — ' . config('app.name'))

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h4 mb-0"><i class="fas fa-building text-primary"></i> Administração — Auditórios</h1>
        <a href="{{ route('admin.auditorios.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Novo Auditório
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Cor</th>
                        <th>Nome</th>
                        <th>Localização</th>
                        <th>Lotação</th>
                        <th>Vão Livre / Copa</th>
                        <th>Reservas</th>
                        <th>Status</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auditorios as $auditorio)
                        <tr>
                            <td>
                                <span style="display:inline-block;width:18px;height:18px;border-radius:4px;background:{{ $auditorio->cor_hex }};"></span>
                            </td>
                            <td class="font-weight-bold">{{ $auditorio->nome }} <small class="text-muted">({{ $auditorio->slug }})</small></td>
                            <td>{{ $auditorio->bloco }}</td>
                            <td>{{ $auditorio->capacidade }} lugares</td>
                            <td>
                                {{ $auditorio->tem_vao_livre ? 'Vão Livre' : '—' }} /
                                {{ $auditorio->tem_copa ? 'Copa' : '—' }}
                            </td>
                            <td>{{ $auditorio->reservas_count }}</td>
                            <td>
                                <span class="badge {{ $auditorio->ativo ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $auditorio->ativo ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.auditorios.edit', $auditorio) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
