<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class AditivoSubtipo extends Model
{
    protected $table = 'aditivo_subtipos';
    use MultiTenant; // Adicione esta linha
    protected $fillable = [
        'tipo',            // VALOR | PRORROGACAO | REMANEJAMENTO | OUTRO
        'codigo',          // ACRESCIMO_25, REEQUILIBRIO etc (string)
        'label',
        'regime',
        'altera',
        'lim_a',           // decimal/float (pode ser null)
        'lim_s',           // decimal/float (pode ser null)
        'ordem',           // opcional para ordenar
        'influencia_pct',  // tinyint(1) opcional (1/0)
        'ativo',           // tinyint(1) opcional
    ];

    protected $casts = [
        'lim_a' => 'float',
        'lim_s' => 'float',
        'influencia_pct' => 'boolean',
        'ativo' => 'boolean',
    ];
}
