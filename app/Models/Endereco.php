<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Endereco extends Model
{
    protected $table = 'enderecos';

    protected $fillable = [
        'obra_id',          // ✅ IMPORTANTE: permitir salvar o id da obra
        'descricao',
        'logradouro',
        'numero',
        'bairro',
        'cidade',
        'uf',
        'cep',
        'complemento',
        'latitude',
        'longitude',
        'sistema_coordenadas',
        'principal',
    ];

    public function obra()
    {
        return $this->belongsTo(\App\Models\Obra::class, 'obra_id');
    }

    public function projeto()
    {
        return $this->belongsTo(\App\Models\Projeto::class, 'projeto_id');
    }
}
