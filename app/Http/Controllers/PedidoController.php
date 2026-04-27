<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Models\Pedido;
use App\Models\User;
use App\Models\Cliente;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\BonificacionAplicada;

class PedidoController extends Controller
{
    /**
     * Obtener todos los pedidos con paginación
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $page = $request->get('page', 1);

            // Filtros opcionales
            $estado = $request->get('estado');
            $vendedorId = $request->get('vendedor_id');
            $clienteId = $request->get('cliente_id');
            $search = $request->get('search');

            $query = Pedido::with(['vendedor', 'cliente', 'detalles.producto']);

            // Aplicar filtros
            if ($estado) {
                $query->where('estado', $estado);
            }

            if ($vendedorId) {
                $query->where('idVendedor', $vendedorId);
            }

            if ($clienteId) {
                $query->where('idCliente', $clienteId);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('numero_pedido', 'like', "%$search%")
                        ->orWhere('observaciones', 'like', "%$search%");
                });
            }

            // Ordenar por fecha descendente
            $query->orderBy('fecha_pedido', 'desc');

            // Paginar
            $pedidos = $query->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'message' => 'Pedidos obtenidos correctamente',
                'data' => $pedidos->items(),
                'meta' => [
                    'current_page' => $pedidos->currentPage(),
                    'total' => $pedidos->total(),
                    'per_page' => $pedidos->perPage(),
                    'last_page' => $pedidos->lastPage(),
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener pedidos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear un nuevo pedido
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validar datos
            $validated = $request->validate([
                'idCliente' => 'required|exists:cliente,idCliente',
                'idVendedor' => 'required|exists:users,id',
                'numero_pedido' => 'required|unique:pedidos,numero_pedido',
                'fecha_entrega' => 'required|date',
                'observaciones' => 'nullable|string',
                'detalles' => 'required|array|min:1',
                'detalles.*.idProducto' => 'required|exists:products,idProducto',
                'detalles.*.cantidad' => 'required|integer|min:1',
                'detalles.*.precio_unitario' => 'required|numeric|min:0',
                'detalles.*.bonificaciones' => 'nullable|array',
                'detalles.*.bonificaciones.*.idProducto' => 'required|exists:products,idProducto',
                'detalles.*.bonificaciones.*.cantidad_bonificada' => 'required|integer|min:1',
                'detalles.*.bonificaciones.*.tipo_bonificacion' => 'required|in:cantidad,descuento,precio_especial',
                'detalles.*.bonificaciones.*.observaciones' => 'nullable|string',
            ]);

            // Usar transacción para garantizar consistencia
            $result = DB::transaction(function () use ($validated) {
                // Crear pedido (estado pendiente - SIN descontar stock aún)
                $pedido = Pedido::create([
                    'idCliente' => $validated['idCliente'],
                    'idVendedor' => $validated['idVendedor'],
                    'numero_pedido' => $validated['numero_pedido'],
                    'fecha_pedido' => now(),
                    'fecha_entrega' => $validated['fecha_entrega'],
                    'estado' => 'pendiente',
                    'observaciones' => $validated['observaciones'] ?? null,
                    'monto_total' => 0, // Se calculará
                ]);

                // Crear detalles del pedido (SIN descontar stock)
                $montoTotal = 0;
                foreach ($validated['detalles'] as $detalle) {
                    $subtotal = $detalle['cantidad'] * $detalle['precio_unitario'];
                    $montoTotal += $subtotal;

                    // Crear detalle del pedido y guardar su ID
                    $detallePedido = $pedido->detalles()->create([
                        'idProducto' => $detalle['idProducto'],
                        'cantidad' => $detalle['cantidad'],
                        'precio_unitario' => $detalle['precio_unitario'],
                        'subtotal' => $subtotal,
                    ]);

                    // Registrar bonificaciones asociadas a este detalle (SIN descontar stock todavía)
                    if (!empty($detalle['bonificaciones'])) {
                        foreach ($detalle['bonificaciones'] as $bonificacion) { // <--- Aquí se llama $bonificacion
                            BonificacionAplicada::create([
                                'idPedido' => $pedido->id,
                                'idDetallePedido' => $detallePedido->id, // ✅ Esto sí tiene el ID recién creado // ✅ Correcto: ID del detalle recién creado
                                'idProducto' => $bonificacion['idProducto'],

                                // 🔴 CORRECCIÓN AQUÍ: Usar $bonificacion, no $bono
                                'cantidad_comprada' => $bonificacion['cantidad_comprada'] ?? $detalle['cantidad'],

                                'cantidad_bonificada' => $bonificacion['cantidad_bonificada'],
                                'tipo_bonificacion' => $bonificacion['tipo_bonificacion'],
                                'aplicada' => false,
                                'observaciones' => $bonificacion['observaciones'] ?? null,
                            ]);
                        }
                    }
                }

                // Actualizar monto total
                $pedido->update(['monto_total' => $montoTotal]);

                return $pedido;
            });

            return response()->json([
                'success' => true,
                'message' => 'Pedido creado correctamente (pendiente de confirmación)',
                'data' => $result->load(['vendedor', 'cliente', 'detalles.producto'])
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error al crear pedido: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al crear pedido: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Método privado para descontar stock
     */
    private function descontarStock($productId, $cantidad, $pedidoId, $descripcion)
    {
        // Obtener producto con lock para evitar race conditions
        $product = Product::with('inventory')->lockForUpdate()->findOrFail($productId);

        // Obtener o crear registro de inventory
        $inventory = $product->inventory;
        
        if (!$inventory) {
            // Si no existe inventory, crear con stock 0
            $inventory = $product->inventory()->create([
                'product_id' => $product->idProducto,
                'current_stock' => 0
            ]);
        }
        
        $previousStock = $inventory->current_stock;

        // Validar que hay suficiente stock
        if ($previousStock < $cantidad) {
            throw new \Exception(
                "Stock insuficiente para el producto '{$product->nombre}'. " .
                    "Disponible: {$previousStock}, Solicitado: {$cantidad}"
            );
        }

        // Calcular nuevo stock
        $newStock = $previousStock - $cantidad;

        // Actualizar stock en la tabla inventory
        $inventory->update(['current_stock' => $newStock]);

        // Registrar movimiento en el kardex
        StockMovement::create([
            'product_id' => $product->idProducto,
            'type' => 'venta',
            'quantity' => $cantidad,
            'previous_stock' => $previousStock,
            'new_stock' => $newStock,
            'description' => $descripcion,
            'pedido_id' => $pedidoId,
            'user_id' => auth()->id() ?? null,
        ]);

        \Log::info("Stock descontado - Producto: {$product->nombre}, Cantidad: {$cantidad}, Nuevo stock: {$newStock}");
    }

    /**
     * Obtener un pedido específico
     */
    public function show($id): JsonResponse
    {
        try {
            $pedido = Pedido::with(['vendedor', 'cliente', 'detalles.producto'])->find($id);

            if (!$pedido) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pedido no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Pedido obtenido correctamente',
                'data' => $pedido
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener pedido: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar un pedido
     */
    public function update(Request $request, $id): JsonResponse
    {
        try {
            $pedido = Pedido::find($id);

            if (!$pedido) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pedido no encontrado'
                ], 404);
            }

            // Validar datos
            $validated = $request->validate([
                'estado' => 'nullable|in:pendiente,confirmado,enviado,entregado,cancelado',
                'fecha_entrega' => 'nullable|date',
                'observaciones' => 'nullable|string',
            ]);

            // Actualizar pedido
            $pedido->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Pedido actualizado correctamente',
                'data' => $pedido->load(['vendedor', 'cliente', 'detalles.producto'])
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar pedido: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar un pedido
     */
    public function destroy($id): JsonResponse
    {
        try {
            $pedido = Pedido::with(['detalles'])->find($id);

            if (!$pedido) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pedido no encontrado'
                ], 404);
            }

            // Solo se pueden eliminar pedidos pendientes
            if ($pedido->estado !== 'pendiente') {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se pueden eliminar pedidos pendientes'
                ], 400);
            }

            DB::transaction(function () use ($pedido) {
                // Si el pedido estaba confirmado, restaurar stock
                if (in_array($pedido->estado, ['confirmado', 'enviado', 'entregado'])) {
                    // Restaurar stock de productos
                    foreach ($pedido->detalles as $detalle) {
                        $this->restaurarStock(
                            $detalle->idProducto,
                            $detalle->cantidad,
                            $pedido->id,
                            "Eliminación de pedido confirmado #{$pedido->numero_pedido}"
                        );
                    }

                    // Restaurar stock de bonificaciones
                    $bonificaciones = BonificacionAplicada::where('idPedido', $pedido->id)->get();
                    foreach ($bonificaciones as $bonificacion) {
                        if ($bonificacion->aplicada) {
                            $this->restaurarStock(
                                $bonificacion->idProducto,
                                $bonificacion->cantidad_bonificada,
                                $pedido->id,
                                "Eliminación bonificación - Pedido #{$pedido->numero_pedido}"
                            );
                        }
                        $bonificacion->delete();
                    }
                } else {
                    // Si está pendiente, solo eliminar bonificaciones sin restaurar stock
                    BonificacionAplicada::where('idPedido', $pedido->id)->delete();
                }

                // Eliminar detalles y pedido
                $pedido->detalles()->delete();
                $pedido->delete();
            });

            return response()->json([
                'success' => true,
                'message' => 'Pedido eliminado correctamente y stock restaurado'
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Error al eliminar pedido: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar pedido: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Método privado para restaurar stock
     */
    private function restaurarStock($productId, $cantidad, $pedidoId, $descripcion)
    {
        // Obtener producto con lock
        $product = Product::with('inventory')->lockForUpdate()->findOrFail($productId);

        // Obtener o crear registro de inventory
        $inventory = $product->inventory;
        
        if (!$inventory) {
            // Si no existe inventory, crear con stock 0
            $inventory = $product->inventory()->create([
                'product_id' => $product->idProducto,
                'current_stock' => 0
            ]);
        }
        
        $previousStock = $inventory->current_stock;
        $newStock = $previousStock + $cantidad;

        // Actualizar stock
        $inventory->update(['current_stock' => $newStock]);

        // Registrar movimiento
        StockMovement::create([
            'product_id' => $product->idProducto,
            'type' => 'entrada',
            'quantity' => $cantidad,
            'previous_stock' => $previousStock,
            'new_stock' => $newStock,
            'description' => $descripcion,
            'pedido_id' => $pedidoId,
            'user_id' => auth()->id() ?? null,
        ]);

        \Log::info("Stock restaurado - Producto: {$product->nombre}, Cantidad: {$cantidad}, Nuevo stock: {$newStock}");
    }

    /**
     * Cambiar estado de un pedido
     * 🔥 DESCUENTA STOCK cuando se confirma el pedido
     * 🔥 RESTAURA STOCK cuando se cancela un pedido confirmado
     */
    public function cambiarEstado(Request $request, $id): JsonResponse
    {
        try {
            $pedido = Pedido::with(['detalles'])->find($id);

            if (!$pedido) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pedido no encontrado'
                ], 404);
            }

            $validated = $request->validate([
                'estado' => 'required|in:pendiente,confirmado,enviado,entregado,cancelado'
            ]);

            $estadoAnterior = $pedido->estado;
            $nuevoEstado = $validated['estado'];

            DB::transaction(function () use ($pedido, $estadoAnterior, $nuevoEstado) {
                // 🔥 CASO 1: CONFIRMAR PEDIDO (pendiente → confirmado)
                if ($estadoAnterior === 'pendiente' && $nuevoEstado === 'confirmado') {
                    // Descontar stock de productos
                    foreach ($pedido->detalles as $detalle) {
                        $this->descontarStock(
                            $detalle->idProducto,
                            $detalle->cantidad,
                            $pedido->id,
                            "Venta confirmada - Pedido #{$pedido->numero_pedido}"
                        );
                    }

                    // Descontar stock de bonificaciones
                    $bonificaciones = BonificacionAplicada::where('idPedido', $pedido->id)->get();
                    foreach ($bonificaciones as $bonificacion) {
                        $this->descontarStock(
                            $bonificacion->idProducto,
                            $bonificacion->cantidad_bonificada,
                            $pedido->id,
                            "Bonificación confirmada - Pedido #{$pedido->numero_pedido}"
                        );

                        // Marcar bonificación como aplicada
                        $bonificacion->update(['aplicada' => true]);
                    }

                    \Log::info("Pedido #{$pedido->numero_pedido} confirmado - Stock descontado");
                }

                // 🔥 CASO 2: CANCELAR PEDIDO CONFIRMADO
                if (in_array($estadoAnterior, ['confirmado', 'enviado']) && $nuevoEstado === 'cancelado') {
                    // Restaurar stock de productos
                    foreach ($pedido->detalles as $detalle) {
                        $this->restaurarStock(
                            $detalle->idProducto,
                            $detalle->cantidad,
                            $pedido->id,
                            "Cancelación de pedido #{$pedido->numero_pedido}"
                        );
                    }

                    // Restaurar stock de bonificaciones
                    $bonificaciones = BonificacionAplicada::where('idPedido', $pedido->id)->get();
                    foreach ($bonificaciones as $bonificacion) {
                        $this->restaurarStock(
                            $bonificacion->idProducto,
                            $bonificacion->cantidad_bonificada,
                            $pedido->id,
                            "Cancelación bonificación - Pedido #{$pedido->numero_pedido}"
                        );

                        // Marcar bonificación como no aplicada
                        $bonificacion->update(['aplicada' => false]);
                    }

                    \Log::info("Pedido #{$pedido->numero_pedido} cancelado - Stock restaurado");
                }

                // Actualizar estado del pedido
                $pedido->update(['estado' => $nuevoEstado]);
            });

            return response()->json([
                'success' => true,
                'message' => $this->getMensajeEstado($estadoAnterior, $nuevoEstado),
                'data' => $pedido->fresh()
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Error al cambiar estado: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar estado: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generar mensaje apropiado según el cambio de estado
     */
    private function getMensajeEstado($estadoAnterior, $nuevoEstado): string
    {
        if ($estadoAnterior === 'pendiente' && $nuevoEstado === 'confirmado') {
            return 'Pedido confirmado correctamente - Stock descontado';
        }
        if ($nuevoEstado === 'cancelado') {
            return 'Pedido cancelado correctamente - Stock restaurado';
        }
        return 'Estado actualizado correctamente';
    }

    /**
     * Obtener pedidos por vendedor
     */
    public function pedidosPorVendedor($vendedorId): JsonResponse
    {
        try {
            $pedidos = Pedido::where('idVendedor', $vendedorId)
                ->with(['cliente', 'detalles.producto'])
                ->orderBy('fecha_pedido', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Pedidos obtenidos correctamente',
                'data' => $pedidos
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener pedidos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener pedidos por cliente
     */
    public function pedidosPorCliente($clienteId): JsonResponse
    {
        try {
            $pedidos = Pedido::where('idCliente', $clienteId)
                ->with(['vendedor', 'detalles.producto'])
                ->orderBy('fecha_pedido', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Pedidos obtenidos correctamente',
                'data' => $pedidos
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener pedidos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener pedidos confirmados como ventas
     * GET /api/ventas
     */
    public function obtenerVentas(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 1000);
            $page = $request->get('page', 1);

            // Filtros opcionales
            $vendedorId = $request->get('vendedor_id');
            $clienteId = $request->get('cliente_id');
            $fechaInicio = $request->get('fecha_inicio');
            $fechaFin = $request->get('fecha_fin');

            // Obtener pedidos confirmados, enviados o entregados (ventas completadas)
            $query = Pedido::with(['vendedor', 'cliente', 'detalles.producto'])
                ->whereIn('estado', ['confirmado', 'enviado', 'entregado']);

            // Aplicar filtros
            if ($vendedorId) {
                $query->where('idVendedor', $vendedorId);
            }

            if ($clienteId) {
                $query->where('idCliente', $clienteId);
            }

            if ($fechaInicio) {
                $query->where('fecha_pedido', '>=', $fechaInicio);
            }

            if ($fechaFin) {
                $query->where('fecha_pedido', '<=', $fechaFin);
            }

            // Ordenar por fecha descendente
            $query->orderBy('fecha_pedido', 'desc');

            // Obtener pedidos
            $pedidos = $query->paginate($perPage, ['*'], 'page', $page);

            // Transformar pedidos a formato de venta con cálculo de totales
            $ventas = $pedidos->getCollection()->map(function ($pedido) {
                // Calcular subtotal, IGV y total desde los detalles
                $subtotal = 0;
                
                foreach ($pedido->detalles as $detalle) {
                    $subtotal += ($detalle->cantidad * $detalle->precio_unitario);
                }

                $igv = $subtotal * 0.18; // 18% de IGV en Perú
                $total = $subtotal + $igv;

                return [
                    'id' => $pedido->id,
                    'idPedido' => $pedido->id,
                    'numero_pedido' => $pedido->numero_pedido,
                    'fecha_pedido' => $pedido->fecha_pedido,
                    'fecha_entrega' => $pedido->fecha_entrega,
                    'estado' => $pedido->estado,
                    'cliente' => $pedido->cliente,
                    'vendedor' => $pedido->vendedor,
                    'detalles' => $pedido->detalles->map(function ($detalle) {
                        return [
                            'id' => $detalle->id,
                            'idProducto' => $detalle->idProducto,
                            'nombreProducto' => $detalle->producto->nombreProducto ?? 'Producto desconocido',
                            'presentacion' => $detalle->producto->presentacion ?? '',
                            'cantidad' => $detalle->cantidad,
                            'precio_unitario' => $detalle->precio_unitario,
                            'subtotal' => $detalle->cantidad * $detalle->precio_unitario,
                        ];
                    }),
                    'subtotal' => round($subtotal, 2),
                    'igv' => round($igv, 2),
                    'total' => round($total, 2),
                    'tipo_documento' => 'boleta', // Por defecto, podría venir de la BD
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Ventas obtenidas correctamente',
                'data' => $ventas,
                'meta' => [
                    'current_page' => $pedidos->currentPage(),
                    'total' => $pedidos->total(),
                    'per_page' => $pedidos->perPage(),
                    'last_page' => $pedidos->lastPage(),
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('Error al obtener ventas: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener ventas: ' . $e->getMessage()
            ], 500);
        }
    }
}
