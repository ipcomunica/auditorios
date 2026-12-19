<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditorio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditorioController extends Controller
{
    public function index(): View
    {
        $auditorios = Auditorio::withCount('reservas')->orderBy('nome')->get();

        return view('admin.auditorios.index', compact('auditorios'));
    }

    public function create(): View
    {
        return view('admin.auditorios.form', ['auditorio' => new Auditorio(['cor_hex' => '#1a73e8', 'ativo' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);
        $dados['slug'] = Str::slug($dados['nome']);

        Auditorio::create($dados);

        return redirect()->route('admin.auditorios.index')
            ->with('alert-success', "Auditório {$dados['nome']} cadastrado com sucesso.");
    }

    public function edit(Auditorio $auditorio): View
    {
        return view('admin.auditorios.form', compact('auditorio'));
    }

    public function update(Request $request, Auditorio $auditorio): RedirectResponse
    {
        $dados = $this->validar($request, $auditorio->id);
        $auditorio->update($dados);

        return redirect()->route('admin.auditorios.index')
            ->with('alert-success', "Auditório {$auditorio->nome} atualizado com sucesso.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request, ?int $ignorarId = null): array
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120', Rule::unique('auditorios', 'nome')->ignore($ignorarId)],
            'bloco' => ['required', 'string', 'max:160'],
            'capacidade' => ['required', 'integer', 'min:1', 'max:2000'],
            'cor_hex' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $dados['tem_vao_livre'] = $request->boolean('tem_vao_livre');
        $dados['tem_copa'] = $request->boolean('tem_copa');
        $dados['ativo'] = $request->boolean('ativo');

        return $dados;
    }
}
