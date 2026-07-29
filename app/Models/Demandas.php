<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;

class Demanda extends Model
{
    use HasFactory;

    protected $table = 'demandas';

    protected $fillable = [
        'projeto_id',
        'data_cadastro',
        'objeto',
        'id_responsavel',
        'status',
        'data_inicio',
        'data_fim',
        'sistematico',
    ];

    protected $casts = [
        'data_cadastro' => 'date',
        'data_inicio'   => 'date',
        'data_fim'      => 'date',
        'sistematico'   => 'integer',
    ];

    /** Relacionamentos básicos */
    public function projeto()
    {
        return $this->belongsTo(Projeto::class, 'projeto_id');
    }

    public function responsavel()
    {
        return $this->belongsTo(Agente::class, 'id_responsavel');
    }

    /** Acessores úteis (não salvam no BD) */
    public function getDataPrevistaFimAttribute(): ?Carbon
    {
        if (!$this->data_inicio || !$this->sistematico) return null;
        return $this->data_inicio->copy()->addDays($this->sistematico);
    }

    public function getDiasAtrasoAttribute(): int
    {
        if ($this->status === 'concluido') return 0;
        $prev = $this->data_prevista_fim;
        if (!$prev) return 0;
        return max(0, $prev->diffInDays(now(), false));
    }

    public function scopeDoProjeto($query, $projetoId)
    {
        return $query->where('projeto_id', $projetoId);
    }

    public function scopeAtrasadas($query)
    {
        return $query->where('status', 'iniciado')
            ->whereNotNull('data_inicio')
            ->whereNotNull('sistematico')
            ->whereRaw('DATE_ADD(data_inicio, INTERVAL sistematico DAY) < CURDATE()');
    }
}
