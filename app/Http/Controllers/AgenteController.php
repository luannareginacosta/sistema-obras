<?php

namespace App\Http\Controllers;

use App\Models\Agente;
use App\Models\Ocupacao;
use Illuminate\Http\Request;

class AgenteController extends Controller
{


    public function storeAjax(Request $request)
    {
        $validated = $request->validate([
            'tipo'     => 'required|string', // vai vir "empresa"
            'nome'     => 'required|string|max:255',
            'cnpj'     => 'nullable|string|max:30',
            'email'    => 'nullable|email|max:255',
            'telefone' => 'nullable|string|max:50',
            'endereco' => 'nullable|string|max:255',
            'obs'      => 'nullable|string',
        ]);

        $agente = \App\Models\Agente::create([
            'tipo'     => 'empresa',
            'nome'     => $validated['nome'],
            'cnpj'     => $validated['cnpj'] ?? null,
            'email'    => $validated['email'] ?? null,
            'telefone' => $validated['telefone'] ?? null,
            'endereco' => $validated['endereco'] ?? null,
            'obs'      => $validated['obs'] ?? null,
            'status'   => 'ativo',
        ]);

        return response()->json([
            'id'   => $agente->id,
            'nome' => $agente->nome,
        ], 201);
    }
    public function index(Request $request)
{
    $q = trim($request->get('q', ''));
    $categoria = $request->get('categoria');

    $agentes = Agente::with('ocupacao')
        ->when($q, function($qry) use ($q) {
            $qry->where(function($w) use ($q) {
                $w->where('nome', 'like', "%{$q}%")
                  ->orWhere('email', 'like', "%{$q}%")
                  ->orWhere('telefone', 'like', "%{$q}%")
                  ->orWhere('cpf', 'like', "%{$q}%")
                  ->orWhere('cnpj', 'like', "%{$q}%")
                  ->orWhere('matricula', 'like', "%{$q}%");
            });
        })
        ->when($categoria, function($qry) use ($categoria) {
            $qry->where('categoria', $categoria);
        })
        ->orderBy('nome')
        ->paginate(10)
        ->withQueryString();

    return view('agentes.index', compact('agentes', 'q', 'categoria'));
}


    // ... topo do arquivo igual ...

    public function create(Request $request) // Adicione o Request aqui
    {
        $ocupacoes = Ocupacao::where('status', 'ativo')->orderBy('nome')->get();

        // Captura a categoria da URL (?categoria=juridica ou ?categoria=fisica)
        // Se não houver nada na URL, o padrão será 'fisica'
        $categoriaDefault = $request->query('categoria', 'fisica');

        return view('agentes.create', compact('ocupacoes', 'categoriaDefault'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo'       => ['required','in:servidor,contratado,empresa'],
            'categoria'  => ['required','in:fisica,juridica'],
            'nome'       => ['required','string','max:180'],
            // Validação condicional: CPF obrigatório se for física, CNPJ se for jurídica (opcional, mas recomendado)
            'cpf'        => ['nullable', 'digits:11'],
            'cnpj'       => ['nullable', 'digits:14'],
            'matricula'  => ['nullable','string','max:60'],
            'id_ocupacao'=> ['nullable','exists:ocupacoes,id'],
            'email'      => ['nullable','email','max:180'],
            'telefone'   => ['nullable','string','max:60'],
            'endereco'   => ['nullable','string'],
            'obs'        => ['nullable','string'],
            'data_inicio'=> ['nullable','date'],
            'data_fim'   => ['nullable','date'],
            'status'     => ['required','in:ativo,inativo'],
        ]);

        Agente::create($data);

        // Redireciona mantendo o contexto da categoria na index se desejar
        return redirect()->route('agentes.index', ['categoria' => $request->categoria])
            ->with('success', 'Agente criado com sucesso!');
    }

// ... restante do arquivo (edit, update, destroy) ...

    public function edit(Agente $agente)
    {
        $ocupacoes = Ocupacao::where('status', 'ativo')->orderBy('nome')->get();
        return view('agentes.create', compact('agente','ocupacoes'));
    }

    public function update(Request $request, Agente $agente)
    {
        $data = $request->validate([
            'tipo'       => ['required','in:servidor,contratado,empresa'],
            'categoria'  => ['required','in:fisica,juridica'],
            'nome'       => ['required','string','max:180'],
            'cpf'        => ['nullable','digits:11'],
            'cnpj'       => ['nullable','digits:14'],
            'matricula'  => ['nullable','string','max:60'],
            'id_ocupacao'=> ['nullable','exists:ocupacoes,id'],
            'email'      => ['nullable','email','max:180'],
            'telefone'   => ['nullable','string','max:60'],
            'endereco'   => ['nullable','string'],
            'obs'        => ['nullable','string'],
            'data_inicio'=> ['nullable','date'],
            'data_fim'   => ['nullable','date'],
            'status'     => ['required','in:ativo,inativo'],
        ]);

        $agente->update($data);
        return redirect()->route('agentes.index')->with('success', 'Agente atualizado!');
    }

    public function destroy(Agente $agente)
    {
        $agente->delete();
        return back()->with('success', 'Agente excluído!');
    }

    public function toggleStatus(Agente $agente)
    {
        $agente->update([
            'status' => $agente->status === 'ativo' ? 'inativo' : 'ativo',
        ]);
        return back()->with('success', 'Status atualizado!');
    }
}
