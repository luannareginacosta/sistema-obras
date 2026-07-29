<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; // Ativa o deleted_at da imagem

class Medicao extends Model
{
    use SoftDeletes;
    use MultiTenant; // Adicione esta linha

    protected $table = 'medicoes'; // Nome da tabela na imagem 2

    protected $fillable = [
        'contrato_id',
        'obra_id',
        'numero',
        'competencia',
        'data_inicio',
        'data_fim',
        'status_medicao',
        'valor_medicao', // Nome da coluna na imagem 2
        'observacao',
        'vimpactoconvenio',
                'ordem_servico_id',

    ];

    protected $casts = [
        'data_inicio'   => 'date',
        'data_fim'      => 'date',
        'valor_medicao' => 'decimal:2',
    ];

    public function ordemServico()
    {
        return $this->belongsTo(OrdemServico::class);
    }


    public function contrato() {
        return $this->belongsTo(Contrato::class);
    }
    public function pagamentos()
    {
        return $this->hasMany(MedicaoPagamento::class, 'medicao_id');
    }

    public function obra() {
        return $this->belongsTo(Obra::class);
    }

    public function arquivos()
    {
        return $this->hasMany(\App\Models\ArquivoProjeto::class, 'vinculo_id')
            ->where('tag', 'Medicao');
    }
    public function itens()
    {
        // Uma medição possui muitos itens (MedicaoItem)
        return $this->hasMany(\App\Models\MedicaoItem::class, 'medicao_id');
    }


}
