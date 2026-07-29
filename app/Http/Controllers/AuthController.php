<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.index');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 1. Tenta logar o usuário
        if (Auth::attempt($credentials, $request->remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            // 2. Busca os municípios vinculados (Relacionamento N:N)
            $municipios = $user->clientes;

            if ($municipios->isEmpty()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Usuário sem municípios vinculados.']);
            }

            // 3. Se tiver só UM, já define a sessão e entra
            if ($municipios->count() === 1) {
                $m = $municipios->first();
                session(['cliente_id' => $m->id, 'cliente_nome' => $m->nome]);
                // Mude de '/home' para '/'
                return redirect()->intended('/');
            }

            // 4. Se tiver MAIS DE UM, manda escolher
            return redirect()->route('municipio.escolher');
        }

        return back()->withErrors(['email' => 'E-mail ou senha incorretos.']);
    }
    /**
     * Rota para o usuário selecionar qual município quer acessar agora
     */
    /**
     * Exibe a tela para o usuário escolher qual município acessar
     */
    public function showEscolherMunicipio()
    {
        $user = auth()->user();

        // Carrega os cliente vinculados ao usuário
        $municipios = $user->clientes;

        // Se por algum motivo não tiver municípios, desloga por segurança
        if ($municipios->isEmpty()) {
            auth()->logout();
            return redirect('/login')->withErrors(['email' => 'Nenhum município vinculado a esta conta.']);
        }

        return view('auth.escolher', compact('municipios'));
    }

    /**
     * Grava o município escolhido na sessão e redireciona para o sistema
     */
    public function selecionarMunicipio($id)
    {
        // Segurança: verifica se o usuário logado realmente tem acesso a este ID
        $municipio = auth()->user()->clientes()->findOrFail($id);

        // Grava os dados na sessão (a Trait usará o cliente_id para filtrar tudo)
        session([
            'cliente_id'   => $municipio->id,
            'cliente_nome' => $municipio->nome,
            'cliente_logo' => $municipio->logo ?? null // Opcional, se tiver logo da prefeitura
        ]);

        return redirect('/')->with('success', "Acessando: {$municipio->nome}");    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
