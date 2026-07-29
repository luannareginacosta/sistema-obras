<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{    use MultiTenant; // Adicione esta linha

    protected $table = 'checklist_itens';
    protected $fillable = ['checklist_id','titulo','feito','ordem'];
    protected $casts = ['feito' => 'boolean'];

    public function checklist() {
        return $this->belongsTo(Checklist::class);
    }
}
