<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

trait MultiTenant
{
    protected static function bootMultiTenant()
    {
        static::addGlobalScope('cliente', function (Builder $builder) {
            if (session()->has('cliente_id')) {
                // Pega o nome da tabela do Model atual
                $table = $builder->getModel()->getTable();

                if (Schema::hasColumn($table, 'cliente_id')) {
                    // Especifica a tabela (ex: obras.cliente_id) para evitar ambiguidade
                    $builder->where($table . '.cliente_id', session('cliente_id'));
                }
            }
        });

        static::creating(function ($model) {
            if (session()->has('cliente_id')) {
                $table = $model->getTable();
                if (Schema::hasColumn($table, 'cliente_id')) {
                    $model->cliente_id = session('cliente_id');
                }
            }
        });
    }
}
