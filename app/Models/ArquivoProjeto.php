<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class ArquivoProjeto extends Model
{
       protected $table = 'arquivos_projetos';
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'vinculo_id',
        'nome',
        'descricao',
        'tag',
        'mime',
        'caminho',
        'tamanho',
        'vcapa'
    ];

    protected $casts = [
        'meta' => 'array',
    ];


    // Helper opcional: URL pública
    public function getUrlAttribute(): string
    {
        return asset('storage/'.$this->caminho);
    }

    // App/Models/ArquivoProjeto.php

    public function obra() {
        return $this->belongsTo(Obra::class, 'vinculo_id');
    }

    public function contrato() {
        return $this->belongsTo(Contrato::class, 'vinculo_id');
    }
    public function convenio() {
        return $this->belongsTo(Convenio::class, 'vinculo_id');
    }

    public function licitacao() {
        return $this->belongsTo(Licitacao::class, 'vinculo_id');
    }

    public function medicao() {
        return $this->belongsTo(Medicao::class, 'vinculo_id');
    }

}
