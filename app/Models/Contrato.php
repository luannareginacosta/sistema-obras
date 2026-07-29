<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class Contrato extends Model
{
    protected $table = 'contratos';
    use MultiTenant;

    // Adicione esta linha

    protected $fillable = [
        'licitacao_id',
        'obra_id',
        'numero',
        'tipo_info',
        'tipo_execucao',
        'valor_total',
        'valor_final',
        'valor_inicial',
        'data_inicio',
        'data_fim',
        'prazo_dias',
        'status',
        'vcontinuado',
        'empresa_id', // ✅ guarda licitacao_participantes.id
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'data_fim' => 'date',
        'valor_total' => 'decimal:2',
        'valor_inicial' => 'decimal:2',

    ];

    // ================= RELACIONAMENTOS =================

    public function licitacao()
    {
        return $this->belongsTo(\App\Models\Licitacao::class, 'licitacao_id');
    }

    public function obra()
    {
        return $this->belongsTo(\App\Models\Obra::class, 'obra_id');
    }

    public function obras()
    {
        // Como não há contrato_id na obra, buscamos pela licitacao_id do contrato
        return \App\Models\Obra::where('licitacao_id', $this->licitacao_id);
    }

    /**
     * ✅ empresa_id é o ID do participante da licitação (licitacao_participantes.id)
     */
    public function empresaParticipante()
    {
        return $this->belongsTo(\App\Models\LicitaParticipante::class, 'empresa_id');
    }

    public function empresa()
    {
        return $this->belongsTo(\App\Models\Agente::class, 'empresa_id');
    }

    /**
     * ✅ Empresa (Agente) acessada via participante
     * uso:
     *   $contrato->empresaParticipante?->agente
     */
    public function getEmpresaAttribute()
    {
        return $this->empresaParticipante?->agente;
    }

    public function aditivos()
    {
        return $this->hasMany(\App\Models\ContratoAditivo::class, 'contrato_id');
    }

    public function medicoes()
    {
        return $this->hasMany(\App\Models\Medicao::class, 'contrato_id');
    }

    // ================= ACESSORES E HELPERS =================

    public function getDuracaoDiasAttribute(): ?int
    {
        if ($this->data_inicio && $this->data_fim) {
            return $this->data_inicio->diffInDays($this->data_fim);
        }
        return $this->prazo_dias;
    }

    public function getSituacaoBadgeAttribute(): string
    {
        return match ($this->status) {
            'ativo' => '<span class="badge bg-success-subtle text-success border">Ativo</span>',
            'suspenso' => '<span class="badge bg-warning-subtle text-warning border">Suspenso</span>',
            'encerrado' => '<span class="badge bg-secondary-subtle text-secondary border">Encerrado</span>',
            'distratado' => '<span class="badge bg-danger-subtle text-danger border">Distratado</span>',
            default => '<span class="badge bg-light text-body border">—</span>',
        };
    }

    public function getTipoExecucaoLabelAttribute(): string
    {
        return $this->tipo_execucao === 'completa'
            ? 'Completa (com planilha e cronograma)'
            : 'Simplificada (por medição / % execução)';
    }

    public function getTipoInfoLabelAttribute(): string
    {
        return ucfirst($this->tipo_info ?? '');
    }

    // ================= SCOPES =================

    public function scopeAtivos($q)
    {
        return $q->where('status', 'ativo');
    }

    public function scopePorTipo($q, string $tipo)
    {
        return $q->where('tipo_info', $tipo);
    }

    public function scopePorExecucao($q, string $modo)
    {
        return $q->where('tipo_execucao', $modo);
    }

    /**
     * Relacionamento com as demandas vinculadas a este contrato
     */
    public function demandas()
    {
        // Como você usa vinculo_tipo e vinculo_id, definimos a relação com os filtros
        return $this->hasMany(\App\Models\Demanda::class, 'vinculo_id')
            ->where('vinculo_tipo', 'contrato');
    }
}
