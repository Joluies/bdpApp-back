<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Observers\ProductObserver;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';
    protected $primaryKey = 'idProducto';
    protected $fillable = [
        'codProduct',
        'nombre',
        'descripcion',
        'presentacion',
        'precioUnitario',
        'precioMayorista',
        'urlImage'
    ];

    protected $casts = [
        'precioUnitario' => 'float',
        'precioMayorista' => 'float'
    ];

    /**
     * Atributos que se añaden automáticamente al JSON
     */
    protected $appends = ['current_stock'];

    /**
     * Registra el observador para el modelo
     */
    protected static function booted(): void
    {
        static::observe(ProductObserver::class);
    }

    // Relaciones
    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'product_id', 'idProducto');
    }

    public function inventory()
    {
        return $this->hasOne(Inventory::class, 'product_id', 'idProducto');
    }

    /**
     * Obtener el stock actual desde la tabla inventory
     */
    public function getCurrentStockAttribute()
    {
        return $this->inventory?->current_stock ?? 0;
    }

    public function dailyClosings()
    {
        return $this->hasMany(DailyClosing::class, 'product_id', 'idProducto');
    }
}
