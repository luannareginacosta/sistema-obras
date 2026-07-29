<?php

namespace App\Http\Controllers;

use App\Models\Concedente;
use Illuminate\Http\Request;

class ConcedenteController extends Controller
{
    /**
     * Lista os concedentes com busca e paginação.
     */
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));

        $concedentes = Concedente::query()
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('descricao', 'like', "%{$q}%")
                        ->orWhere('sigla', 'like', "%{$q}%")
                        ->orWhere('esfera', 'like', "%{$q}%");
                });
            })
            ->withCount('convenios') // Traz a contagem de convênios vinculados
            ->orderBy('descricao')
            ->paginate(12)
            ->withQueryString();

        return view('concedentes.index', compact('concedentes'));
    }

    /**
     * Exibe o formulário de criação.
     */
    public function create()
    {
        // Enviamos um novo objeto vazio para que a View não dê erro de variável indefinida
        return view('concedentes.create', [
            'concedente' => new Concedente()
        ]);
    }

    /**
     * Salva um novo concedente no banco.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'descricao' => 'required|string|max:150',
            'sigla'     => 'nullable|string|max:20',
            'esfera'    => 'required|in:federal,estadual,municipal,privado',
        ]);

        Concedente::create($data);

        return redirect()->route('concedentes.index')
            ->with('ok', 'Concedente cadastrado com sucesso!');
    }

    /**
     * Exibe o formulário de edição.
     */
    public function edit(Concedente $concedente)
    {
        // Aqui o Laravel já faz o Route Model Binding e traz o objeto preenchido
        return view('concedentes.create', compact('concedente'));
    }

    /**
     * Atualiza os dados do concedente.
     */
    public function update(Request $request, Concedente $concedente)
    {
        $data = $request->validate([
            'descricao' => 'required|string|max:150',
            'sigla'     => 'nullable|string|max:20',
            'esfera'    => 'required|in:federal,estadual,municipal,privado',
        ]);

        $concedente->update($data);

        return redirect()->route('concedentes.index')
            ->with('ok', 'Concedente atualizado com sucesso!');
    }

    /**
     * Remove um concedente (se não houver convênios vinculados).
     */
    public function destroy(Concedente $concedente)
    {
        // Regra de integridade: Não deletar se houver convênios
        if ($concedente->convenios()->count() > 0) {
            return back()->with('error', 'Não é possível excluir: existem convênios vinculados a este órgão.');
        }

        $concedente->delete();

        return redirect()->route('concedentes.index')
            ->with('ok', 'Concedente removido com sucesso!');
    }
}
