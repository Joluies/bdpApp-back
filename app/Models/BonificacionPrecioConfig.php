<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonificacionPrecioConfig extends Model
{
    use SoftDeletes;
    
    protected $table = 'bonificacion_precio_config';
    protected $primaryKey = 'idConfigPrecio';
    public $timestamps = true;
    
    protected $fillable = [
        'idProducto',
        'precio_base',
        'precio_acordado',
        'monto_bonificacion',
        'paquetes_bonificacion',
        'cantidad_minima_paquetes',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];
    
    protected $casts = [
        'precio_base' => 'decimal:2',
        'precio_acordado' => 'decimal:2',
        'monto_bonificacion' => 'decimal:2',
        'paquetes_bonificacion' => 'integer',
        'cantidad_minima_paquetes' => 'integer',
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'activo' => 'boolean',
    ];
    
    // Relaciones
    public function producto()
    {
        return $this->belongsTo(Product::class, 'idProducto', 'idProducto');
    }
}
