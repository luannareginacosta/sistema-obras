<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vinculo extends Model
{
    protected $table = 'vinculos';

    protected $fillable = [
        'obra_id',
        'vinculavel_type',
        'vinculavel_id',
        'tipo',
        'observacao',
        'ordem',
        'created_by',
    ];

    public function obra()
    {
        return $this->belongsTo(Obra::class);
    }

    public function vinculavel()
    {
        return $this->morphTo();
    }
}
