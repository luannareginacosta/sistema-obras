<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LanceParticipante extends Model
{
    protected $table = 'lances_participantes';
    public $timestamps = false;

    protected $fillable = [
        'licitacao_id',
        'participante_id',
        'obra_id',
        'valor_proposto',
        'classificacao',
        'habilitada',
        'contrato_id' // <--- ADICIONE ISSO
    ];

    /**
     * Relacionamento DIRETO com o Contrato
     */
    public function contrato()
    {
        return $this->belongsTo(Contrato::class, 'contrato_id');
    }

    public function vinculoParticipante()
    {
        return $this->belongsTo(LicitaParticipante::class, 'participante_id');
    }

    public function obra()
    {
        return $this->belongsTo(Obra::class, 'obra_id');
    }

    public function licitacao()
    {
        return $this->belongsTo(Licitacao::class, 'licitacao_id');
    }
}
