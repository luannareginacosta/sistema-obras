<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use HasFactory;
    use MultiTenant; // Adicione esta linha

    protected $table = 'clientes';

    protected $fillable = [
        'nome',
        'rota',
        'status',
        'logo',
        'cor_principal',
        'cor_secundaria',
        'favicon'
    ];

    /**
     * Relacionamento: Um cliente tem muitos usuários através da tabela cliente_user
     */
    public function usuarios()
    {
        // Se você usa a tabela cliente_user como pivô:
        return $this->belongsToMany(User::class, 'cliente_user', 'cliente_id', 'user_id')
            ->withPivot('permissao')
            ->withTimestamps();
    }

    /**
     * Relacionamentos com os dados (Obras, Demandas, etc)
     * Baseado no MultiTenant que estamos usando por cliente_id
     */
    public function obras()
    {
        return $this->hasMany(Obra::class, 'cliente_id');
    }

    /**
     * Helpers para Identidade Visual
     */
    public function getLogoUrlAttribute()
    {
        return $this->logo ? asset('storage/' . $this->logo) : asset('images/logo-default.png');
    }

    /**
     * Helper para verificar bloqueio
     */
    public function isBloqueado()
    {
        return $this->status === 'bloqueado';
    }
}
