<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracaoController extends Controller
{
    public function index(): View
    {
        $configuracoes = Configuracao::orderBy('chave')->get();

        return view('admin.configuracoes.index', compact('configuracoes'));
    }

    public function update(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'antecedencia_minima_dias' => ['required', 'integer', 'min:0', 'max:180'],
            'antecedencia_maxima_dias' => ['required', 'integer', 'min:30', 'max:730'],
            'hora_abertura' => ['required', 'date_format:H:i'],
            'hora_fechamento' => ['required', 'date_format:H:i', 'after:hora_abertura'],
            'email_equipe' => ['required', 'email', 'max:180'],
            'email_duvidas' => ['required', 'email', 'max:180'],
        ]);

        foreach ($dados as $chave => $valor) {
            Configuracao::updateOrCreate(
                ['chave' => $chave],
                ['valor' => (string) $valor]
            );
        }

        return redirect()->route('admin.configuracoes.index')
            ->with('alert-success', 'Configurações atualizadas com sucesso.');
    }
}
