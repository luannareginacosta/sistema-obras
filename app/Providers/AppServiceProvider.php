<?php

namespace App\Providers;
use Illuminate\Pagination\Paginator;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

        Paginator::useBootstrapFive();
        /**
         * GERALZÃO: Bloqueia exclusão para quem não é Admin.
         * O '$ability' é o nome da ação (ex: 'delete')
         */
        Gate::before(function (User $user, string $ability) {
            // Se a intenção for deletar algo...
            if (in_array($ability, ['delete', 'forceDelete', 'restore'])) {
                // Retorna true se for admin (autoriza) ou false (bloqueia)
                return $user->isAdmin();
            }
        });
    }
}
