<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;
    use MultiTenant; // Adicione esta linha

    protected $fillable = [
        'name',
        'email',
        'password',
        'photo',
        'VTipoUser',       // S=Servidor, E=Empresa
        'cpf',
        'cargo',
        'data_nascimento',
        'setor_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'data_nascimento' => 'date',
        ];
    }

    /** * RELACIONAMENTO MUITOS-PARA-MUITOS
     * Permite que o usuário acesse vários cliente (Mombaça, Pacatuba, etc)
     */
    public function clientes()
    {
        return $this->belongsToMany(Cliente::class, 'cliente_user')
            ->withPivot('permissao') // Traz a permissão específica de cada cidade
            ->withTimestamps();
    }

    /**
     * PEGA O CLIENTE QUE ESTÁ ATIVO NA SESSÃO
     */
    public function clienteAtivo()
    {
        return $this->clientes()->where('cliente_id', session('cliente_id'))->first();
    }

    /**
     * HELPER DE PERMISSÃO DINÂMICO
     * Verifica a permissão baseada no município selecionado no momento
     */
    public function hasPermissao($nivel)
    {
        $cliente = $this->clienteAtivo();
        return $cliente && $cliente->pivot->permissao === $nivel;
    }

    public function isAdmin()
    {
        return $this->hasPermissao('admin');
    }

    public function setor()
    {
        return $this->belongsTo(Setor::class, 'setor_id');
    }
}
