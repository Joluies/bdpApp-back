<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesController extends Controller
{
    /**
     * Registrar una venta con validación y actualización de stock
     * POST /api/sales
     * 
     * Body esperado:
     * {
     *   "cliente_id": 1,
     *   "items": [
     *     {"product_id": 1, "quantity": 5, "precio_unitario": 10.50},
     *     {"product_id": 2, "quantity": 3, "precio_unitario": 20.00}
     *   ],
     *   "notes": "Venta desde App"
     * }
     */
    public function recordSale(Request $request)
    {
        try {
            $validated = $request->validate([
                'cliente_id' => 'required|integer',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|integer|exists:products,idProducto',
                'items.*.quantity' => 'required|integer|min:1',
                'items.*.precio_unitario' => 'required|numeric|min:0',
                'notes' => 'nullable|string|max:500',
            ]);

            // Usar transacción para garantizar atomicidad
            $result = DB::transaction(function () use ($validated) {
                // Paso 1: Validar stock de todos los productos ANTES de hacer cambios
                $productIds = collect($validated['items'])->pluck('product_id')->unique()->toArray();
                $products = Product::lockForUpdate()
                    ->with('inventory')
                    ->whereIn('idProducto', $productIds)
                    ->get()
                    ->keyBy('idProducto');

                // Verificar que hay suficiente stock
                foreach ($validated['items'] as $item) {
                    $product = $products[$item['product_id']];
                    if ($product->current_stock < $item['quantity']) {
                        throw new \Exception(
                            "Stock insuficiente para {$product->nombre}. " .
                            "Disponible: {$product->current_stock}, Solicitado: {$item['quantity']}"
                        );
                    }
                }

                // Paso 2: Crear pedido
                $pedido = Pedido::create([
                    'idCliente' => $validated['cliente_id'],
                    'fecha' => now(),
                    'total' => 0, // Se calculará después
                    'estado' => 'pendiente',
                    'notas' => $validated['notes'] ?? null,
                ]);

                $totalPedido = 0;
                $movimientos = [];

                // Paso 3: Procesar cada ítem y restar stock
                foreach ($validated['items'] as $item) {
                    $product = $products[$item['product_id']];
                    
                    // Calcular totales
                    $subtotal = $item['quantity'] * $item['precio_unitario'];
                    $totalPedido += $subtotal;

                    // Crear detalle del pedido
                    PedidoDetalle::create([
                        'idPedido' => $pedido->idPedido,
                        'idProducto' => $product->idProducto,
                        'cantidad' => $item['quantity'],
                        'precioUnitario' => $item['precio_unitario'],
                        'subtotal' => $subtotal,
                    ]);

                    // Actualizar stock en inventory
                    $previousStock = $product->current_stock;
                    $newStock = $previousStock - $item['quantity'];

                    $product->inventory()->updateOrCreate(
                        ['product_id' => $product->idProducto],
                        ['current_stock' => $newStock]
                    );

                    // Registrar movimiento en el kardex
                    $movimientos[] = StockMovement::create([
                        'product_id' => $product->idProducto,
                        'type' => 'venta',
                        'quantity' => $item['quantity'],
                        'previous_stock' => $previousStock,
                        'new_stock' => $newStock,
                        'description' => "Venta en pedido #{$pedido->idPedido}",
                        'pedido_id' => $pedido->idPedido,
                        'user_id' => auth()->id(),
                    ]);
                }

                // Actualizar total del pedido
                $pedido->update([
                    'total' => $totalPedido,
                ]);

                return [
                    'pedido' => $pedido->load(['detalles', 'cliente']),
                    'movimientos' => $movimientos,
                    'total_vendido' => $totalPedido,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Venta registrada correctamente',
                'data' => $result,
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar venta',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Procesar devolución de productos
     * POST /api/sales/return
     * 
     * EJECUTADO POR: REPARTIDOR
     * Caso de uso: Recibir devoluciones de clientes, productos dañados, no vendidos, etc.
     * 
     * Body esperado:
     * {
     *   "product_id": 1,
     *   "quantity": 2,
     *   "reason": "Producto dañado",  (opcional)
     *   "pedido_id": 100              (opcional, para relacionar con venta)
     * }
     */
    public function processReturn(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id' => 'required|integer|exists:products,idProducto',
                'quantity' => 'required|integer|min:1',
                'reason' => 'nullable|string|max:500',
                'pedido_id' => 'nullable|integer|exists:pedidos,idPedido',
            ]);

            $result = DB::transaction(function () use ($validated) {
                $product = Product::lockForUpdate()
                    ->with('inventory')
                    ->findOrFail($validated['product_id']);

                $previousStock = $product->current_stock;
                $newStock = $previousStock + $validated['quantity'];

                $product->inventory()->updateOrCreate(
                    ['product_id' => $product->idProducto],
                    ['current_stock' => $newStock]
                );

                $movement = StockMovement::create([
                    'product_id' => $product->idProducto,
                    'type' => 'devolucion',
                    'quantity' => $validated['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'description' => $validated['reason'] ?? 'Devolución',
                    'pedido_id' => $validated['pedido_id'] ?? null,
                    'user_id' => auth()->id(),
                ]);

                return [
                    'product' => $product,
                    'movement' => $movement,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Devolución procesada correctamente',
                'data' => $result,
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar devolución',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener resumen de ventas del día
     * GET /api/sales/summary/today
     */
    public function getTodaySummary()
    {
        try {
            $today = today();

            $totalSales = Pedido::whereDate('fecha', $today)->sum('total');
            $totalItemsSold = StockMovement::where('type', 'venta')
                ->whereDate('created_at', $today)
                ->sum('quantity');
            $pedidoCount = Pedido::whereDate('fecha', $today)->count();

            // Por producto
            $byProduct = StockMovement::where('type', 'venta')
                ->whereDate('created_at', $today)
                ->with('product')
                ->selectRaw('product_id, SUM(quantity) as total_quantity, COUNT(*) as total_sales')
                ->groupBy('product_id')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'date' => $today,
                    'total_sales' => $totalSales,
                    'total_items_sold' => $totalItemsSold,
                    'total_pedidos' => $pedidoCount,
                    'by_product' => $byProduct,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener resumen',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener historial de ventas con filtros
     * GET /api/sales/history
     * Query params: ?start_date=2026-01-01&end_date=2026-01-21&product_id=1
     */
    public function getSalesHistory(Request $request)
    {
        try {
            $query = StockMovement::where('type', 'venta')
                ->with(['product', 'pedido', 'user']);

            if ($request->has('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }

            if ($request->has('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            if ($request->has('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            $sales = $query->orderBy('created_at', 'desc')
                ->paginate(50);

            return response()->json([
                'success' => true,
                'data' => $sales,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener historial',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
