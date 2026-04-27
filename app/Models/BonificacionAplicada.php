<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BonificacionAplicada extends Model
{
    use SoftDeletes;
    
    protected $table = 'bonificaciones_aplicadas';
    protected $primaryKey = 'idBonificacionAplicada';
    public $timestamps = true;
    
    protected $fillable = [
        'idDetallePedido',
        'idPedido',
        'idRegla',
        'idProducto',
        'cantidad_comprada',
        'cantidad_bonificada',
        'tipo_bonificacion',
        'precio_acordado',
        'monto_bonificacion',
        'aplicada',
        'observaciones',
        'calculado_por',
    ];
    
    protected $casts = [
        'cantidad_comprada' => 'integer',
        'cantidad_bonificada' => 'integer',
        'precio_acordado' => 'decimal:2',
        'monto_bonificacion' => 'decimal:2',
        'aplicada' => 'boolean',
    ];
    
    // Relaciones
    public function detallePedido()
    {
        return $this->belongsTo(PedidoDetalle::class, 'idDetallePedido', 'id');
    }
    
    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'idPedido', 'id');
    }
    
    public function regla()
    {
        return $this->belongsTo(ReglaBonificacion::class, 'idRegla', 'idRegla');
    }
    
    public function producto()
    {
        return $this->belongsTo(Product::class, 'idProducto', 'idProducto');
    }
}
