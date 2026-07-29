<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class Licitacao extends Model
{
    protected $table = 'licitacoes';
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'numero_processo',
        'modalidade',
        'objeto',
        'data_abertura',
        'data_homologacao',
        'valor_estimado',
        'valor_homologado',
        'status',
        'situacao',
        'tipo_licitacao',
        'forma_execucao',
        'observacao'
    ];

    protected $casts = [
        'data_abertura'     => 'date',
        'data_homologacao'  => 'date',
        'valor_estimado'    => 'decimal:2',
        'valor_homologado'  => 'decimal:2',
    ];

    /* ================= RELAÇÕES ================= */

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'licitacao_id');
    }

    public function participantes()
    {
        return $this->hasMany(LicitaParticipante::class, 'licitacao_id');
    }

    public function lances()
    {
        return $this->hasMany(LanceParticipante::class, 'licitacao_id');
    }

    public function obras()
    {
        // Uma licitação pode estar ligada a várias obras
        return $this->hasMany(Obra::class, 'licitacao_id');
    }

    public function links()
    {
        return $this->hasMany(LicitacaoLink::class, 'licitacao_id')->orderBy('ordem');
    }

    public function arquivos()
    {
        // Vincula usando o ID da licitação e a tag 'Licitacao' conforme definido no seu upload
        return $this->hasMany(ArquivoProjeto::class, 'vinculo_id', 'id')
            ->where('tag', 'Licitacao');
    }
}
