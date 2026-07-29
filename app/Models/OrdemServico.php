<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrdemServico extends Model
{
    use HasFactory;

    // Garanta que este nome seja exatamente o que está no seu banco (com ou sem 's')
    protected $table = 'ordens_servico';

    protected $fillable = [
        'obra_id',
        'contrato_id',
        'descricao',
        'valor_estimado',
        'valor_contratado',
        'status'
    ];

    protected $casts = [
        'valor_estimado' => 'decimal:2',
        'valor_contratado' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    // Inclui o saldo calculado ao converter o modelo para Array/JSON
    protected $appends = ['saldo_disponivel'];

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    public function contrato()
    {
        return $this->belongsTo(Contrato::class);
    }

    public function medicoes()
    {
        return $this->hasMany(Medicao::class, 'ordem_servico_id');
    }

    public function getSaldoDisponivelAttribute()
    {
        $teto = $this->valor_contratado > 0 ? (float)$this->valor_contratado : (float)$this->valor_estimado;
        $jaMedido = (float)$this->medicoes()->sum('valor_medicao');
        return $teto - $jaMedido;
    }

    // Accessor auxiliar para o total já medido
    public function getTotalJaMedidoAttribute()
    {
        return (float)$this->medicoes()->sum('valor_medicao');
    }
}
