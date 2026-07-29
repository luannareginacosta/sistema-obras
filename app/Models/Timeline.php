<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Timeline extends Model
{
    // Nome da tabela (mude para 'timelines' se quiser o padrão Laravel)
    protected $table = 'timeline';

    protected $fillable = [
        'vinculo_tipo',
        'vinculo_id',
        'usuario_id',   // deixa assim se o banco já estiver criado dessa forma
        'acao',
        'descricao',
    ];

    /**
     * Vinculo polimórfico (obra, demanda, contrato, etc.)
     */
    public function vinculo(): MorphTo
    {
        return $this->morphTo(null, 'vinculo_tipo', 'vinculo_id');
    }

    /**
     * Usuário responsável pela ação
     */
    public function usuario()
    {
        return $this->belongsTo(\App\Models\User::class, 'usuario_id');
    }
}
