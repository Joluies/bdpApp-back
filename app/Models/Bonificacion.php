<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bonificacion extends Model
{
    use SoftDeletes;

    protected $table = 'bonificaciones';
    protected $primaryKey = 'idBonificacion';
    public $timestamps = true;

    protected $fillable = [
        'nombre',
        'descripcion',
        'tipo_bonificacion', // 'cantidad', 'producto', 'precio', 'periodo'
        'idProducto_requerido', // Producto que dispara la bonificación
        'cantidad_minima', // Cantidad mínima para activar
        'unidad_minima', // Unidad de cantidad mínima
        'precio_minimo', // Precio mínimo para activar
        'idProducto_bonificacion', // Producto que se regala/bonifica
        'cantidad_bonificacion', // Cantidad del producto bonificado
        'unidad', // Unidad de cantidad bonificación
        'escalas_cantidad', // JSON con escalas de cantidad
        'productosRequeridos', // JSON con array de productos requeridos
        'fecha_inicio',
        'fecha_fin',
        'activo',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'cantidad_minima' => 'integer',
        'cantidad_bonificacion' => 'integer',
        'precio_minimo' => 'decimal:2',
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'activo' => 'boolean',
        'escalas_cantidad' => 'json',
        'productosRequeridos' => 'json',
    ];

    /**
     * Relación con el producto requerido
     */
    public function productoRequerido()
    {
        return $this->belongsTo(Product::class, 'idProducto_requerido', 'idProducto');
    }

    /**
     * Relación con el producto de bonificación
     */
    public function productoBonificacion()
    {
        return $this->belongsTo(Product::class, 'idProducto_bonificacion', 'idProducto');
    }

    /**
     * Verificar si la bonificación está activa en la fecha actual
     */
    public function esValida()
    {
        $ahora = now();
        
        return $this->activo === true && 
               $ahora >= $this->fecha_inicio && 
               $ahora <= $this->fecha_fin;
    }

    /**
     * Obtener bonificaciones activas
     */
    public function scopeActivas($query)
    {
        return $query->where('activo', true)
                     ->where('fecha_inicio', '<=', now())
                     ->where('fecha_fin', '>=', now());
    }

    /**
     * Filtrar por tipo de bonificación
     */
    public function scopePorTipo($query, $tipo)
    {
        return $query->where('tipo_bonificacion', $tipo);
    }
}
