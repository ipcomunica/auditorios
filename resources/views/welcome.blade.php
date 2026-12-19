@extends('laravel-usp-theme::master')

@section('title', config('app.name'))

@section('content')
<div class="container py-4">
    <div class="card shadow-sm">
        <div class="card-body">
            <h1 class="h3 mb-3">
                <i class="fas fa-university text-primary"></i>
                Sistema de Reserva de Auditórios — IPUSP
            </h1>
            <p class="text-muted mb-3">
                Ambiente inicial configurado (Fase 0 — Laravel 13 / PHP 8.4 / padrão USPdev).
                Nas próximas etapas serão adicionados a Agenda Pública (FullCalendar), o formulário de reservas com múltiplos horários e o painel de triagem da equipe audiovisual.
            </p>

            @auth
                <div class="alert alert-success mb-0">
                    Logado como <strong>{{ Auth::user()->name }}</strong> ({{ Auth::user()->email }})
                    @if(Auth::user()->getRoleNames()->isNotEmpty())
                        — Papéis: <span class="badge badge-primary">{{ Auth::user()->getRoleNames()->implode(', ') }}</span>
                    @endif
                </div>
            @else
                <div class="alert alert-info mb-0">
                    Você ainda não está autenticado.
                    @if(app()->environment('local'))
                        <a href="{{ route('dev.login') }}" class="btn btn-sm btn-primary ml-2">
                            <i class="fas fa-sign-in-alt"></i> Entrar com perfil de teste (Dev)
                        </a>
                    @endif
                </div>
            @endauth
        </div>
    </div>
</div>
@endsection
