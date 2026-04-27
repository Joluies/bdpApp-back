<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'idCliente',
        'idVendedor',
        'numero_pedido',
        'fecha_pedido',
        'fecha_entrega',
        'estado',
        'monto_total',
        'observaciones',
    ];

    protected $dates = [
        'fecha_pedido',
        'fecha_entrega',
        'created_at',
        'updated_at',
    ];

    /**
     * Relación con cliente
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'idCliente');
    }

    /**
     * Relación con vendedor (usuario)
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'idVendedor');
    }

    /**
     * Relación con detalles de pedido
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(PedidoDetalle::class, 'idPedido');
    }

    /**
     * Scopes útiles
     */
    public function scopePendientes($query)
    {
        return $query->where('estado', 'pendiente');
    }

    public function scopeConfirmados($query)
    {
        return $query->where('estado', 'confirmado');
    }

    public function scopeEnviados($query)
    {
        return $query->where('estado', 'enviado');
    }

    public function scopeEntregados($query)
    {
        return $query->where('estado', 'entregado');
    }

    public function scopeCancelados($query)
    {
        return $query->where('estado', 'cancelado');
    }
}
