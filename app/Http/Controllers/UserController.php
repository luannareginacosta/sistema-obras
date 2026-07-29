<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cliente;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $clienteIdAtivo = session('cliente_id'); // Pega o ID da prefeitura selecionada

        $users = User::whereHas('clientes', function ($query) use ($clienteIdAtivo) {
            // Filtra apenas usuários que possuem vínculo com o cliente da sessão
            $query->where('clientes.id', $clienteIdAtivo);
        })
            ->with(['clientes', 'setor'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(fn($qq) =>
                $qq->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                );
            })
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users'));
    }
    public function create()
    {
        $clientes = Cliente::where('status', 'ativo')->orderBy('nome')->get();
        $setores  = Setor::orderBy('nome')->get();
        return view('users.create', compact('clientes', 'setores'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|unique:users,email',
            'password'        => 'required|string|min:6|confirmed',
            'clientes'        => 'required|array|min:1',
            'permissao'       => 'required|in:admin,usuario,leitor',
            'VTipoUser'       => 'required|in:S,E,A', // 'A' adicionado para Admin
            'photo'           => 'nullable|image|max:5120',
            'cpf'             => 'nullable|string|max:20',
            'cargo'           => 'nullable|string|max:100',
            'setor_id'        => 'nullable|exists:setores,id',
            'data_nascimento' => 'nullable|date',
        ]);

        $data['password'] = Hash::make($data['password']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        $user = User::create($data);

        $vinculos = [];
        foreach ($request->clientes as $clienteId) {
            $vinculos[$clienteId] = ['permissao' => $request->permissao];
        }
        $user->clientes()->sync($vinculos);

        return redirect()->route('users.index')->with('success', 'Usuário criado com sucesso.');
    }

    public function edit(User $user)
    {
        $clientes = Cliente::where('status', 'ativo')->orderBy('nome')->get();
        $setores  = Setor::orderBy('nome')->get();
        $user->load('clientes');

        return view('users.create', compact('user', 'clientes', 'setores'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password'        => 'nullable|string|min:6|confirmed',
            'clientes'        => 'required|array|min:1',
            'permissao'       => 'required|in:admin,usuario,leitor',
            'VTipoUser'       => 'required|in:S,E,A', // 'A' adicionado
            'photo'           => 'nullable|image|max:5120',
            'cpf'             => 'nullable|string|max:20',
            'cargo'           => 'nullable|string|max:100',
            'setor_id'        => 'nullable|exists:setores,id',
            'data_nascimento' => 'nullable|date',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        if ($request->hasFile('photo')) {
            if ($user->photo) Storage::disk('public')->delete($user->photo);
            $data['photo'] = $request->file('photo')->store('users', 'public');
        }

        $user->update($data);

        $vinculos = [];
        foreach ($request->clientes as $clienteId) {
            $vinculos[$clienteId] = ['permissao' => $request->permissao];
        }
        $user->clientes()->sync($vinculos);

        return redirect()->route('users.index')->with('success', 'Usuário atualizado com sucesso.');
    }

    public function destroy(User $user)
    {
        if ($user->photo) Storage::disk('public')->delete($user->photo);
        $user->delete();
        return back()->with('success', 'Usuário removido com sucesso.');
    }
}
