@extends('laravel-usp-theme::master')

@section('title', 'Login de Desenvolvimento â€” ' . config('app.name'))

@section('content')
<div class="container py-4" style="max-width: 560px;">
    <div class="card shadow-sm border-warning">
        <div class="card-header bg-warning text-dark font-weight-bold">
            <i class="fas fa-flask"></i> Login Local de Desenvolvimento (desativado em produÃ§Ã£o)
        </div>
        <div class="card-body">
            <p class="text-muted small">
                Escolha um perfil fictÃ­cio para testar o sistema antes da ativaÃ§Ã£o da Senha Ãšnica USP em produÃ§Ã£o.
            </p>

            <form method="POST" action="{{ route('dev.login.submit') }}" class="mb-2">
                @csrf
                <input type="hidden" name="perfil" value="solicitante">
                <button type="submit" class="btn btn-outline-primary btn-block text-left">
                    <i class="fas fa-user"></i> <strong>Solicitante</strong> â€” usuÃ¡rio comum USP
                </button>
            </form>

            <form method="POST" action="{{ route('dev.login.submit') }}" class="mb-2">
                @csrf
                <input type="hidden" name="perfil" value="equipe">
                <button type="submit" class="btn btn-outline-info btn-block text-left">
                    <i class="fas fa-video"></i> <strong>Equipe Audiovisual</strong> â€” papel <code>equipe-auditorio</code>
                </button>
            </form>

            <form method="POST" action="{{ route('dev.login.submit') }}">
                @csrf
                <input type="hidden" name="perfil" value="admin">
                <button type="submit" class="btn btn-outline-dark btn-block text-left">
                    <i class="fas fa-user-shield"></i> <strong>Administrador</strong> â€” papÃ©is <code>admin</code> + <code>equipe-auditorio</code>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
