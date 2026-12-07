<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // Registrando o novo Middleware de verificação de Município na Sessão
        $middleware->alias([
            'check.municipio' => \App\Http\Middleware\CheckSelectedMunicipio::class,
            'master' => \App\Http\Middleware\EnsureUserIsMaster::class,
            // Área administrativa: só com a senha do administrativo (bases, Central de Atualizações e Cobranças)
            'administrativo' => \App\Http\Middleware\LiberaAdministrativo::class,
        ]);

        // Se você não for mais usar a conexão dinâmica (múltiplos bancos),
        // pode remover o 'conexao.municipio' daqui.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
