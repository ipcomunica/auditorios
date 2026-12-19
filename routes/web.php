<?php

use App\Http\Controllers\Admin\AuditorioController as AdminAuditorioController;
use App\Http\Controllers\Admin\ConfiguracaoController as AdminConfiguracaoController;
use App\Http\Controllers\Admin\FeriadoController as AdminFeriadoController;
use App\Http\Controllers\AgendaPublicaController;
use App\Http\Controllers\ArquivoReservaController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\TriagemReservaController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

Route::get('/up', function () {
    return response('ok', 200);
})->name('health');

// Agenda pública (FullCalendar + JSON para agenda conjunta + feeds .ics sem dados pessoais)
Route::get('/', [AgendaPublicaController::class, 'index'])->name('home');
Route::get('/agenda/eventos', [AgendaPublicaController::class, 'eventos'])->name('agenda.eventos');
Route::get('/agenda/{slug}.ics', [AgendaPublicaController::class, 'ical'])
    ->where('slug', '[a-z0-9-]+')
    ->name('agenda.ical');

Route::middleware('auth')->group(function () {
    Route::resource('reservas', ReservaController::class)
        ->only(['index', 'create', 'store', 'show']);

    Route::post('/reservas/{reserva}/cancelar', [ReservaController::class, 'cancelar'])
        ->name('reservas.cancelar');

    Route::get('/reservas/{reserva}/termo-responsabilidade', [ReservaController::class, 'termoResponsabilidade'])
        ->name('reservas.termo-responsabilidade');

    Route::get('/reservas/{reserva}/ficha', [ReservaController::class, 'ficha'])
        ->name('reservas.ficha');

    Route::get('/reservas/{reserva}/arquivo/{campo}', [ArquivoReservaController::class, 'download'])
        ->whereIn('campo', ['programacao', 'thumbnail'])
        ->name('reservas.arquivo');

    Route::prefix('equipe')->name('equipe.')->group(function () {
        Route::get('/reservas', [TriagemReservaController::class, 'index'])
            ->name('reservas.index');
        Route::get('/reservas/exportar', [TriagemReservaController::class, 'exportarCsv'])
            ->name('reservas.exportar');
        Route::patch('/reservas/{reserva}/triagem', [TriagemReservaController::class, 'atualizar'])
            ->name('reservas.triagem');
    });

    Route::middleware('can:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('auditorios', AdminAuditorioController::class)
            ->only(['index', 'create', 'store', 'edit', 'update']);

        Route::get('/feriados', [AdminFeriadoController::class, 'index'])->name('feriados.index');
        Route::post('/feriados', [AdminFeriadoController::class, 'store'])->name('feriados.store');
        Route::delete('/feriados/{feriado}', [AdminFeriadoController::class, 'destroy'])->name('feriados.destroy');

        Route::get('/configuracoes', [AdminConfiguracaoController::class, 'index'])->name('configuracoes.index');
        Route::put('/configuracoes', [AdminConfiguracaoController::class, 'update'])->name('configuracoes.update');
    });
});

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
