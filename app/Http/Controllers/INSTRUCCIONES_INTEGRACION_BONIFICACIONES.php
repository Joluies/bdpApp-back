<?php

/**
 * INSTRUCCIONES DE INTEGRACIÓN PARA EL CONTROLADOR DE PEDIDOS
 * 
 * Este archivo muestra cómo integrar las bonificaciones en el controlador de pedidos
 * para que se calculen automáticamente cuando se crea un pedido.
 */

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\Services\BonificacionService;
use Illuminate\Http\Request;

/**
 * MÉTODO 1: Integración en store() del PedidoController
 * 
 * Cuando se crea un nuevo pedido, automáticamente se calculan las bonificaciones
 */
class PedidoControllerIntegracion
{
    protected $bonificacionService;

    public function __construct(BonificacionService $bonificacionService)
    {
        $this->bonificacionService = $bonificacionService;
    }

    /**
     * Crear pedido con cálculo automático de bonificaciones
     */
    public function store(Request $request)
    {
        // Validar datos del pedido...

        // Crear pedido
        $pedido = Pedido::create([
            'idCliente' => $request->input('idCliente'),
            'idVendedor' => auth()->id(),
            'numero_pedido' => 'PED-' . time(),
            'fecha_pedido' => now(),
            'estado' => 'pendiente',
            'monto_total' => 0,
        ]);

        $montoTotal = 0;

        // Crear detalles del pedido
        foreach ($request->input('detalles', []) as $detalle) {
            $pedidoDetalle = PedidoDetalle::create([
                'idPedido' => $pedido->id,
                'idProducto' => $detalle['idProducto'],
                'cantidad' => $detalle['cantidad'],
                'precio_unitario' => $detalle['precio_unitario'],
                'subtotal' => $detalle['cantidad'] * $detalle['precio_unitario'],
            ]);

            $montoTotal += $pedidoDetalle->subtotal;

            // ⭐ CALCULAR BONIFICACIÓN AUTOMÁTICAMENTE
            $bonificacion = $this->bonificacionService->calcularBonificacion($pedidoDetalle);

            if ($bonificacion) {
                // Registrada automáticamente en BonificacionAplicada
                // Se puede hacer algo más si es necesario
                \Log::info("Bonificación aplicada: " . $bonificacion->idBonificacionAplicada);
            }
        }

        // Actualizar monto total
        $pedido->update(['monto_total' => $montoTotal]);

        return response()->json([
            'success' => true,
            'message' => 'Pedido creado correctamente',
            'data' => $pedido->load('detalles'),
        ], 201);
    }

    /**
     * Obtener pedido con sus bonificaciones
     */
    public function show($id)
    {
        $pedido = Pedido::with('detalles')->findOrFail($id);

        // Obtener bonificaciones del pedido
        $bonificaciones = $this->bonificacionService->obtenerBonificacionesPedido($id);

        return response()->json([
            'success' => true,
            'message' => 'Pedido obtenido correctamente',
            'data' => [
                'pedido' => $pedido,
                'bonificaciones' => $bonificaciones,
                'resumen' => [
                    'total_productos_bonificados' => $bonificaciones->count(),
                    'total_cantidad_bonificada' => $bonificaciones->sum('cantidad_bonificada'),
                    'total_monto_bonificacion' => $bonificaciones->sum('monto_bonificacion'),
                ]
            ]
        ], 200);
    }
}

/**
 * MÉTODO 2: Integración Manual - Si prefieres más control
 */
class PedidoControllerManual
{
    /**
     * Calcular bonificaciones manualmente después de crear el pedido
     */
    public function calcularBonificacionesPedido($idPedido)
    {
        $bonificacionService = app(BonificacionService::class);
        
        // Validar si hay bonificaciones aplicables
        $aplicables = $bonificacionService->validarBonificacionesAplicables($idPedido);

        if (empty($aplicables)) {
            return response()->json([
                'success' => true,
                'message' => 'No hay bonificaciones aplicables para este pedido',
                'data' => []
            ], 200);
        }

        // Crear bonificaciones
        foreach ($aplicables as $bonif) {
            PedidoDetalle::find($bonif['idDetallePedido'])
                ->first()
                ->bonificacionesAplicadas()
                ->create([...]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Bonificaciones calculadas correctamente',
            'data' => $aplicables
        ], 200);
    }
}

/**
 * MÉTODO 3: Usar Eventos de Eloquent
 * 
 * Esto es más automático y elegante. Agregar al Model PedidoDetalle:
 */
class PedidoDetalleEventoModel
{
    protected static function booted()
    {
        static::created(function ($pedidoDetalle) {
            // Cuando se crea un detalle, calcular bonificación automáticamente
            $bonificacionService = app(BonificacionService::class);
            $bonificacionService->calcularBonificacion($pedidoDetalle);
        });
    }
}

/**
 * CONFIGURACIÓN RECOMENDADA EN routes/api.php
 * 
 * // Si quieres un endpoint para recalcular bonificaciones
 * Route::post('/pedidos/{id}/recalcular-bonificaciones', [PedidoController::class, 'recalcularBonificaciones']);
 */

?>
