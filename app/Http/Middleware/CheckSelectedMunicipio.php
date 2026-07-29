<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSelectedMunicipio
{
    /**
     * Trata a requisição para garantir que um município está selecionado.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Se não estiver logado, o Middleware de Auth do Laravel já trata,
        // mas garantimos que o código abaixo só rode para usuários autenticados.
        if (Auth::check()) {

            // 2. Verifica se NÃO existe um cliente_id na sessão
            if (!$request->session()->has('cliente_id')) {

                $user = Auth::user();
                $municipios = $user->clientes; // Relacionamento N:N no Model User

                // 3. Se o usuário tiver apenas 1 município, seleciona automaticamente
                if ($municipios->count() === 1) {
                    $m = $municipios->first();
                    session([
                        'cliente_id'   => $m->id,
                        'cliente_nome' => $m->nome
                    ]);
                    return $next($request);
                }

                // 4. Se tiver mais de um e nenhum selecionado, manda para a tela de escolha
                // Evita loop infinito se a própria rota de escolher for protegida por este middleware
                if (!$request->routeIs('municipio.escolher') && !$request->routeIs('municipio.selecionar')) {
                    return redirect()->route('municipio.escolher')
                        ->with('info', 'Selecione uma prefeitura para continuar.');
                }
            }
        }

        return $next($request);
    }
}
