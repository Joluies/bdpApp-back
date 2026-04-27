<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ReglaBonificacion extends Model
{
    use SoftDeletes;
    
    protected $table = 'reglas_bonificacion';
    protected $primaryKey = 'idRegla';
    public $timestamps = true;
    
    protected $fillable = [
        'idProducto',
        'tipo_regla',
        'valor_minimo',
        'valor_maximo',
        'bonificacion',
        'unidad',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];
    
    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'activo' => 'boolean',
    ];
    
    // Relaciones
    public function producto()
    {
        return $this->belongsTo(Product::class, 'idProducto', 'idProducto');
    }
    
    public function bonificacionesAplicadas()
    {
        return $this->hasMany(BonificacionAplicada::class, 'idRegla', 'idRegla');
    }
}
