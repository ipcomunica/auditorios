<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feriado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeriadoController extends Controller
{
    public function index(): View
    {
        $feriados = Feriado::orderBy('data')->paginate(50);

        return view('admin.feriados.index', compact('feriados'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date'],
            'descricao' => ['required', 'string', 'max:180'],
        ]);

        $existente = Feriado::whereDate('data', $dados['data'])->first();
        if ($existente) {
            $existente->update(['descricao' => trim($dados['descricao'])]);
            $msg = 'Feriado/recesso atualizado com sucesso.';
        } else {
            Feriado::create([
                'data' => $dados['data'],
                'descricao' => trim($dados['descricao']),
            ]);
            $msg = 'Feriado/recesso cadastrado com sucesso.';
        }

        return redirect()->route('admin.feriados.index')->with('alert-success', $msg);
    }

    public function destroy(Feriado $feriado): RedirectResponse
    {
        $feriado->delete();

        return redirect()->route('admin.feriados.index')
            ->with('alert-info', 'Feriado/recesso removido.');
    }
}
