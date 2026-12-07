<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClienteController extends Controller
{
    /**
     * Listagem das Bases (Clientes)
     */
    public function index(Request $request)
    {
        $q = $request->get('q');

        $clientes = Cliente::withCount('usuarios')
            ->when($q, function ($query) use ($q) {
                $query->where('nome', 'like', "%{$q}%")
                    ->orWhere('rota', 'like', "%{$q}%");
            })
            ->orderBy('nome')
            ->paginate(15);

        return view('admin.clientes.index', compact('clientes', 'q'));
    }
    public function edit(Cliente $cliente)
    {
        // Carrega usuários já vinculados
        $cliente->load('usuarios');

        // Busca usuários que AINDA NÃO estão vinculados a esta base para o select de vínculo
        $usuariosDisponiveis = \App\Models\User::whereDoesntHave('clientes', function($q) use ($cliente) {
            $q->where('cliente_id', $cliente->id);
        })->orderBy('name')->get();

        return view('admin.clientes.create', compact('cliente', 'usuariosDisponiveis'));
    }

    /**
     * Método extra para vincular usuário existente via AJAX ou Post rápido
     */
    public function vincularUsuario(Request $request, Cliente $cliente)
    {
        $request->validate(['user_id' => 'required|exists:users,id', 'permissao' => 'required']);

        $cliente->usuarios()->attach($request->user_id, ['permissao' => $request->permissao]);

        return back()->with('success', 'Usuário vinculado com sucesso!');
    }
    /**
     * Tela de Nova Base
     */
    public function create()
    {
        $cliente = new Cliente();
        return view('admin.clientes.create', compact('cliente'));
    }
    public function updatePermissao(Request $request, Cliente $cliente, User $user)
    {
        $request->validate(['permissao' => 'required']);

        // O método updateExistingPivot atualiza os campos da tabela pivô (cliente_user)
        $cliente->usuarios()->updateExistingPivot($user->id, [
            'permissao' => $request->permissao
        ]);

        return back()->with('success', 'Permissão de ' . $user->name . ' atualizada!');
    }

    public function desvincularUsuario(Cliente $cliente, User $user)
    {
        // Remove o vínculo na tabela cliente_user
        $cliente->usuarios()->detach($user->id);

        return back()->with('success', 'Acesso de ' . $user->name . ' removido.');
    }
    /**
     * Salvar nova base e vincular o usuário mestre autenticado.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nome' => 'required|string|max:255',
            'rota' => 'required|string|max:100|unique:clientes,rota',
            'logo' => 'nullable|image|max:2048',
        ]);

        $user = $request->user();

        try {
            DB::transaction(function () use ($request, $user) {
                // 1. Criar o Município/Base
                $cliente = Cliente::create([
                    'nome'   => $request->nome,
                    'rota'   => Str::slug($request->rota),
                    'status' => 'ativo',
                ]);

                // 2. Upload da Logo
                if ($request->hasFile('logo')) {
                    $path = $request->file('logo')->store('logos', 'public');
                    $cliente->update(['logo' => $path]);
                }

                // 3. Vincula automaticamente o usuário mestre que criou a base.
                $user->clientes()->attach($cliente->id, [
                    'permissao'  => 'admin',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            });

            return redirect()->route('clientes.index')->with('success', 'Base criada e vinculada ao seu usuário com sucesso!');

        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['erro' => 'Falha ao processar: ' . $e->getMessage()]);
        }
    }
    /**
     * Editar Base
     */

    /**
     * Atualizar Base
     */
}
