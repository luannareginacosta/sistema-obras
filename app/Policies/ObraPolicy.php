<?php

namespace App\Policies;

use App\Models\Obra;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ObraPolicy
{
    /**
     * Qualquer usuário autenticado no sistema (Servidor ou Empresa)
     * pode visualizar a lista de obras.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Qualquer usuário autenticado pode ver os detalhes de uma obra específica.
     */
    public function view(User $user, Obra $obra): bool
    {
        return true;
    }

    /**
     * Define quem pode cadastrar novas obras.
     * (Ajuste para true se todos puderem, ou use isAdmin() se for restrito).
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Define quem pode editar os dados da obra.
     */
    public function update(User $user, Obra $obra): bool
    {
        return true;
    }

    /**
     * RESTRITO: Apenas Administradores podem excluir Registros de Obras.
     */
    public function delete(User $user, Obra $obra): bool
    {
        return $user->isAdmin();
    }

    /**
     * Apenas administradores podem restaurar registros deletados (se usar SoftDeletes).
     */
    public function restore(User $user, Obra $obra): bool
    {
        return $user->isAdmin();
    }

    /**
     * Apenas administradores podem apagar permanentemente do banco de dados.
     */
    public function forceDelete(User $user, Obra $obra): bool
    {
        return $user->isAdmin();
    }
}
