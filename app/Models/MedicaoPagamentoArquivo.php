<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicaoPagamentoArquivo extends Model
{
    protected $table = 'medicao_pagamento_arquivos';

    protected $fillable = [
        'pagamento_id',
        'arquivo',
        'nome_arquivo',
        'mime_arquivo',
        'tamanho_arquivo',
    ];

    public function pagamento()
    {
        return $this->belongsTo(MedicaoPagamento::class, 'pagamento_id');
    }
}
