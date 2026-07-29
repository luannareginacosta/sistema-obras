<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Demanda extends Model
{
    use HasFactory;
    use MultiTenant; // Adicione esta linha

    protected $table = 'demandas';

    protected $fillable = [
        'vinculo_tipo',      // ex.: 'convenio', 'licitacao'
        'vinculo_id',        // id na tabela correspondente
        'data_cadastro',
        'objeto',
        'id_responsavel',
        'status',
        'data_inicio',
        'data_fim',
        'sistematico',
        'comentario',
        'vaceite',
        'data_conclusao'
    ];

    protected $casts = [
        'data_cadastro' => 'date',
        'data_inicio'   => 'date',
        'data_fim'      => 'date',
        'sistematico'   => 'integer',
    ];

    /** Relacionamentos básicos */

    public function responsavel()
    {
        return $this->belongsTo(\App\Models\Agente::class, 'id_responsavel');
    }

    // NÃO filtra por vinculo_tipo aqui. O filtro já está no controller.
    public function convenio()
    {
        return $this->belongsTo(\App\Models\Convenio::class, 'vinculo_id');
    }

    public function licitacao()
    {
        return $this->belongsTo(\App\Models\Licitacao::class, 'vinculo_id');
    }

    public function checklists()
    {
        return $this->hasMany(\App\Models\Checklist::class, 'demanda_id')
                    ->orderBy('ordem')
                    ->orderBy('id');
    }

    public function itens()
    {
        return $this->hasManyThrough(
            \App\Models\ChecklistItem::class,   // destino
            \App\Models\Checklist::class,       // intermediário
            'demanda_id',                       // FK em Checklist -> Demanda
            'checklist_id',                     // FK em ChecklistItem -> Checklist
            'id',                               // PK Demanda
            'id'                                // PK Checklist
        )->orderBy('ordem')->orderBy('id');
    }

    /** Escopos úteis */
    public function getDataInicioFmtAttribute()
    {
        return $this->data_inicio ? $this->data_inicio->format('d/m/Y') : '—';
    }

    public function getDataFimFmtAttribute()
    {
        return $this->data_fim ? $this->data_fim->format('d/m/Y') : '—';
    }
    public function scopeAtrasadas($query)
    {
        return $query->where('status', 'em_andamento')
            ->whereNotNull('data_inicio')
            ->whereNotNull('sistematico')
            ->whereRaw('DATE_ADD(data_inicio, INTERVAL sistematico DAY) < CURDATE()');
    }
}
