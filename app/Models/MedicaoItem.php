<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicaoItem extends Model
{
    use SoftDeletes;

    protected $table = 'medicao_itens';

    protected $fillable = [
        'medicao_id',
        'codigo',
        'descricao',
        'unidade',
        'quantidade',
        'valor_unitario',
        'valor_total',
        'origem', // manual|upload
    ];

    protected $casts = [
        'quantidade'     => 'decimal:4',
        'valor_unitario' => 'decimal:4',
        'valor_total'    => 'decimal:2',
    ];

    public function medicao()
    {
        return $this->belongsTo(\App\Models\Medicao::class, 'medicao_id');
    }
}
