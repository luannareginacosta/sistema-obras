<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContratoAditivoItem extends Model
{
    protected $table = 'contrato_aditivo_itens';

    protected $fillable = [
        'aditivo_id',
        'obra_id',
        'valor_aditivado',
        'tipo'
    ];

    public function aditivo()
    {
        return $this->belongsTo(ContratoAditivo::class, 'aditivo_id');
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'obra_id');
    }
}
