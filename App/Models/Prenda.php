<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prenda extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'marca',
        'tipo',
        'precio',
    ];

    protected function casts(): array
    {
        return[
            'precio'=> 'decimal:2',
        ];
    }
    
    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class, 'prenda');
    }

}
