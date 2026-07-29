<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Convenio extends Model
{

    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'numero','objeto_resumido',
        'valor_global','valor_repasse','contrapartida',
        'vigencia_inicio','vigencia_fim','situacao',
        'documento_pdf','observacoes', 'concedente_id'
    ];

    protected $casts = [
        'vigencia_inicio' => 'date',
        'vigencia_fim'    => 'date',
        'valor_global'    => 'decimal:2',
        'valor_repasse'   => 'decimal:2',
        'contrapartida'   => 'decimal:2',
    ];

    /**
     * RELAÇÃO COM OBRAS
     * Um convênio pode ter várias obras.
     */
    public function obras()
    {
        return $this->hasMany(Obra::class, 'convenio_id');
    }

    // --- Relacionamentos básicos ---
    public function concedente()
    {
        return $this->belongsTo(Concedente::class);
    }
    public function contas()
    {
        // Verifique se o nome do seu model de conta é ContaBancaria
        return $this->hasMany(ContaBancaria::class, 'convenio_id');
    }
    /**
     * Relacionamento com as Demandas do Convênio
     */
    public function financeiro()
    {
        return $this->hasMany(ConvenioFinanceiro::class, 'convenio_id');
    }
    public function demandas()
    {
        return $this->hasMany(\App\Models\Demanda::class, 'vinculo_id')
            ->where('vinculo_tipo', 'convenio');
    }
    public function numeracoes()
    {
        return $this->hasMany(ConvenioNumeracao::class);
    }

    public function aditivos()
    {
        return $this->hasMany(ConvenioAditivo::class)->orderBy('data_assinatura');
    }

    // --- Atributos de Aditivos (Mantidos conforme seu original) ---
    public function getValorGlobalEfetivoAttribute(): float
    {
        $base = (float) $this->valor_global;
        $add  = (float) $this->aditivos()->where('status', 'VIGENTE')->sum('acrescimo_global');
        return $base + $add;
    }

// No Model Convenio.php
    public function links()
    {
        // Mude de 'licitacao_id' para 'convenio_id'
        return $this->hasMany(LicitacaoLink::class, 'convenio_id')->orderBy('ordem');
    }

    public function financeiros() {
        return $this->hasMany(ConvenioFinanceiro::class);
    }

    public function cronogramas() {
        return $this->hasMany(ConvenioCronograma::class);
    }
}
