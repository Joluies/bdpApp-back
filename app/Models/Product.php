<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';
    protected $primaryKey = 'idProducto';
    protected $fillable = [
        'nombre',
        'descripcion',
        'presentacion',
        'precioUnitario',
        'precioMayorista',
        'stock',
        'urlImage'
    ];

    protected $casts = [
        'precioUnitario' => 'float',
        'precioMayorista' => 'float',
        'stock' => 'integer',
    ];
}
