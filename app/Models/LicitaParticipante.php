<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicitaParticipante extends Model
{
    // 1. Nome exato da tabela no seu banco de dados
    protected $table = 'licita_participantes';

    /**
     * 2. Desativa os timestamps automáticos do Eloquent.
     * Isso impede o erro "Column not found: 1054 Unknown column 'updated_at'"
     */
    public $timestamps = false;

    protected $fillable = [
        'licitacao_id',
        'agente_id',
        'created_at'
    ];

    /**
     * Relacionamento com a Empresa (Agente)
     */
    public function agente()
    {
        return $this->belongsTo(Agente::class, 'agente_id');
    }
    /**
     * Relacionamento com a Licitação Pai
     */
    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class, 'licitacao_id');
    }

    /**
     * 3. Relacionamento com os Lances desta empresa nesta licitação.
     * Como você tem uma tabela separada (lances_participantes),
     * este vínculo permite buscar os valores por obra.
     */
    public function lances()
    {
        return $this->hasMany(LanceParticipante::class, 'participante_id');
    }
}
