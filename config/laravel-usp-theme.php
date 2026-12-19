<?php

// Menu da Fase 1: apenas rotas ativas e testadas (itens de /admin entram na Fase 2).
$menu = [
    [
        'text' => '<i class="fas fa-home"></i> Início',
        'url' => '/',
    ],
    [
        'text' => '<i class="fas fa-plus-circle"></i> Nova Reserva',
        'url' => '/reservas/create',
        'can' => 'user',
    ],
    [
        'text' => '<i class="fas fa-list-alt"></i> Minhas Reservas',
        'url' => '/reservas',
        'can' => 'user',
    ],
    [
        'text' => '<i class="fas fa-tasks"></i> Triagem (Equipe)',
        'url' => '/equipe/reservas',
        'can' => 'equipe-auditorio',
    ],
];

$right_menu = [
    [
        'key' => 'senhaunica-socialite',
    ],
];

return [
    'title' => config('app.name'),
    'skin' => env('USP_THEME_SKIN', 'ip'),
    'session_key' => 'laravel-usp-theme-auditorios',
    'app_url' => config('app.url'),
    'logout_method' => 'POST',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'menu' => $menu,
    'right_menu' => $right_menu,
    'mensagensFlash' => true,
    'container' => 'container-fluid',
];
