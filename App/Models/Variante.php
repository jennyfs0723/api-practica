<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Variante extends Model
{
    use HasFactory;

    protected $fillable = [
        'prenda',
        'talla',
        'color',
        'cantidad_disponible',
    ];

    protected function casts(): array
    {
        return[
            'cantidad_disponible'=> 'integer',
        ];
    }
    
    public function prenda(): BelongsTo
    {
        return $this->belongsTo(Prenda::class, 'prenda');
    }

}
