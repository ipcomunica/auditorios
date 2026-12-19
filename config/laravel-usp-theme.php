<?php

$menu = [
    [
        'text' => '<i class="fas fa-calendar-alt"></i> Agenda',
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
    [
        'text' => '<i class="fas fa-cogs"></i> AdministraÃ§Ã£o',
        'can' => 'admin',
        'submenu' => [
            [
                'text' => '<i class="fas fa-building"></i> AuditÃ³rios',
                'url' => '/admin/auditorios',
            ],
            [
                'text' => '<i class="fas fa-calendar-times"></i> Feriados e Recessos',
                'url' => '/admin/feriados',
            ],
            [
                'text' => '<i class="fas fa-sliders-h"></i> ConfiguraÃ§Ãµes',
                'url' => '/admin/configuracoes',
            ],
        ],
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
