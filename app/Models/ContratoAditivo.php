<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ContratoAditivo extends Model
{
    use HasFactory;

    protected $table = 'contrato_aditivos';
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'contrato_id',
        'tipo',
        'numero',

        // gerais (view)
        'data_assinatura',
        'status',
        'justificativa',
        'documento_pdf',

        // FK do subtipo (tabela aditivo_subtipos)
        'subtipos_id',

        // bloco VALOR
        'acrescimo_repasse',
        'acrescimo_contrapartida',
        'acrescimo_global',

        // bloco PRORROGAÇÃO
        'novo_vigencia_inicio',
        'novo_vigencia_fim',

        // campos antigos (se quiser manter compatibilidade)
        'data',
        'valor',
        'novo_prazo_dias',

        'obra_id', // <--- Adicione aqui

        'composicao_acrescimo',
        'composicao_supressao',
    ];

    protected $casts = [
        // datas novas
        'data_assinatura'      => 'date',
        'novo_vigencia_inicio' => 'date',
        'novo_vigencia_fim'    => 'date',

        // decimais
        'acrescimo_repasse'       => 'decimal:2',
        'acrescimo_contrapartida' => 'decimal:2',
        'acrescimo_global'        => 'decimal:2',

        // compatibilidade
        'data'            => 'date',
        'valor'           => 'decimal:2',
        'novo_prazo_dias' => 'integer',

        'subtipos_id'     => 'integer',

        'composicao_acrescimo' => 'array',
        'composicao_supressao' => 'array',
    ];

    // Relacionamento com contrato
    public function contrato()
    {
        return $this->belongsTo(Contrato::class, 'contrato_id');
    }

    // ✅ Relacionamento com subtipo (tabela aditivo_subtipos)
    public function subtipo()
    {
        return $this->belongsTo(\App\Models\AditivoSubtipo::class, 'subtipos_id');
    }

    /**
     * Acessor: valor "final" para exibir no index
     * - Se VALOR: usa acrescimo_global (ou calcula repasse - supressão)
     * - Caso contrário: usa valor antigo (se existir)
     */
    public function getValorExibicaoAttribute()
    {
        if (($this->tipo ?? null) === 'VALOR') {
            if (!is_null($this->acrescimo_global)) {
                return (float) $this->acrescimo_global;
            }

            $rep = (float) ($this->acrescimo_repasse ?? 0);
            $sup = (float) ($this->acrescimo_contrapartida ?? 0);

            return $rep - $sup;
        }

        return !is_null($this->valor) ? (float) $this->valor : null;
    }
    public function obra()
    {
        return $this->belongsTo(Obra::class, 'obra_id');
    }

    public function itens()
    {
        // Certifique-se de que o Model ContratoAditivoItem existe
        return $this->hasMany(ContratoAditivoItem::class, 'aditivo_id');
    }


}
