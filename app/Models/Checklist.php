<?php

namespace App\Models;

use App\Traits\MultiTenant;
use Illuminate\Database\Eloquent\Model;

class Checklist extends Model
{
    protected $fillable = ['demanda_id','titulo','ordem'];
    use MultiTenant; // Adicione esta linha

    public function demanda() {
        return $this->belongsTo(Demanda::class);
    }
    public function itens() {
        return $this->hasMany(ChecklistItem::class)->orderBy('ordem')->orderBy('id');
    }
    // helpers
    public function getProgressoAttribute(): int {
        $total = $this->itens()->count();
        if (!$total) return 0;
        $done = $this->itens()->where('feito', true)->count();
        return (int) floor($done * 100 / $total);
    }
}
