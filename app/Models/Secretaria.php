<?php
namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class Secretaria extends Model
{
    protected $fillable = ['nome','sigla'];
    use MultiTenant; // Adicione esta linha


    public function setores(){
        return $this->hasMany(Setor::class);
    }
}
