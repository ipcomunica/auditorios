<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

Route::get('/up', function () {
    return response('ok', 200);
})->name('health');

Route::get('/', function () {
    return view('welcome');
})->name('home');

if (app()->environment('local')) {
    Route::get('/dev-login', function () {
        return view('dev-login');
    })->name('dev.login');

    Route::post('/dev-login', function (Request $request) {
        $perfil = $request->input('perfil', 'solicitante');

        $perfis = [
            'solicitante' => [
                'codpes' => '9000001',
                'name' => 'Solicitante Teste (Dev)',
                'email' => 'solicitante.dev@usp.br',
                'senhaunica_level' => 'user',
                'roles' => [],
            ],
            'equipe' => [
                'codpes' => '9000002',
                'name' => 'Equipe Audiovisual (Dev)',
                'email' => 'equipe.dev@usp.br',
                'senhaunica_level' => 'user',
                'roles' => ['equipe-auditorio'],
            ],
            'admin' => [
                'codpes' => '9000003',
                'name' => 'Administrador IPComunica (Dev)',
                'email' => 'admin.dev@usp.br',
                'senhaunica_level' => 'admin',
                'roles' => ['admin', 'equipe-auditorio'],
            ],
        ];

        $dados = $perfis[$perfil] ?? $perfis['solicitante'];

        $user = User::updateOrCreate(
            ['codpes' => $dados['codpes']],
            [
                'name' => $dados['name'],
                'email' => $dados['email'],
                'password' => bcrypt('dev-only-unused'),
            ]
        );

        // Garante permissões padrão do senhaunica-socialite e papéis da app
        $user->criarPermissoesPadrao();
        foreach ($dados['roles'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $levelPerm = Permission::findOrCreate($dados['senhaunica_level'], User::$hierarquiaNs);
        $user->syncPermissions([$levelPerm]);
        $user->syncRoles($dados['roles']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('alert-success', "Autenticado como {$user->name} (ambiente local).");
    })->name('dev.login.submit');

    Route::post('/dev-logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('dev.logout');
}

Route::fallback(function () {
    return response()->view('errors.404', [], 404);
});
