<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MedicaoPagamento extends Model
{
    use SoftDeletes;

    protected $table = 'medicao_pagamentos';
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'medicao_id',
        'data_pagamento',
        'valor_pago',
        'status_pagamento',
        'tipo_pagamento', // Novo campo
        'observacao',
    ];

    protected $casts = [
        'data_pagamento' => 'date',
        'valor_pago'     => 'decimal:2',
    ];

    public function medicao()
    {
        return $this->belongsTo(Medicao::class, 'medicao_id');
    }

    public function arquivos()
    {
        return $this->hasMany(MedicaoPagamentoArquivo::class, 'pagamento_id');
    }
}
