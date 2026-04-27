<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    /**
     * Agregar stock a un producto (entrada de mercadería)
     * POST /api/inventory/add
     */
    public function addStock(Request $request)
    {
        try {
            // Log para debugging
            \Log::info('addStock request:', $request->all());

            $validated = $request->validate([
                'product_id' => 'required|integer|exists:products,idProducto',
                'quantity' => 'required|integer|min:1',
                'description' => 'nullable|string|max:500',
            ]);

            // Usar transacción para garantizar consistencia
            $result = DB::transaction(function () use ($validated) {
                // Obtener producto con lock exclusivo
                $product = Product::lockForUpdate()
                    ->with('inventory')
                    ->findOrFail($validated['product_id']);

                $previousStock = $product->current_stock ?? 0;
                $newStock = $previousStock + $validated['quantity'];

                // Actualizar stock en la tabla inventory
                $product->inventory()->updateOrCreate(
                    ['product_id' => $product->idProducto],
                    ['current_stock' => $newStock]
                );

                // Registrar movimiento en el kardex
                $movement = StockMovement::create([
                    'product_id' => $product->idProducto,
                    'type' => 'entrada',
                    'quantity' => $validated['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'description' => $validated['description'] ?? 'Entrada de stock',
                    'user_id' => auth()->id() ?? null,
                ]);

                return [
                    'product' => $product,
                    'movement' => $movement,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Stock agregado correctamente',
                'data' => $result,
            ], 201);

        } catch (ValidationException $e) {
            \Log::error('Validation error:', $e->errors());
            return response()->json([
                'success' => false,
                'message' => 'Validación fallida',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error adding stock:', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al agregar stock',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener movimientos de stock de un producto
     * GET /api/inventory/movements/{product_id}
     */
    public function getMovements($productId)
    {
        try {
            $movements = StockMovement::where('product_id', $productId)
                ->with(['product', 'user', 'pedido'])
                ->orderBy('created_at', 'desc')
                ->paginate(50);

            return response()->json([
                'success' => true,
                'data' => $movements,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener movimientos',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener el stock actual de todos los productos
     * GET /api/inventory/current
     */
    public function getCurrentStock()
    {
        try {
            // Cargar productos con su inventario
            $products = Product::with('inventory')
                ->select([
                    'idProducto',
                    'codProduct',
                    'nombre',
                    'presentacion',
                    'precioUnitario',
                    'urlImage',
                    'created_at',
                    'updated_at',
                ])
                ->get();

            // El accessor current_stock se incluye automáticamente gracias a appends
            return response()->json([
                'success' => true,
                'data' => $products,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error al obtener stock actual:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener stock',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener stock específico de un producto
     * GET /api/inventory/{product_id}
     */
    public function getProductStock($productId)
    {
        try {
            $product = Product::findOrFail($productId);

            // Calcular total vendido hoy
            $todaySold = StockMovement::where('product_id', $productId)
                ->where('type', 'venta')
                ->whereDate('created_at', today())
                ->sum('quantity');

            // Calcular total recibido hoy
            $todayReceived = StockMovement::where('product_id', $productId)
                ->where('type', 'entrada')
                ->whereDate('created_at', today())
                ->sum('quantity');

            return response()->json([
                'success' => true,
                'data' => [
                    'product' => $product,
                    'current_stock' => $product->current_stock,
                    'today_sold' => $todaySold,
                    'today_received' => $todayReceived,
                    'net_today' => $todayReceived - $todaySold,
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Producto no encontrado',
                'error' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Ajuste manual de stock (para correcciones)
     * POST /api/inventory/adjust
     */
    public function adjustStock(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_id' => 'required|integer|exists:products,idProducto',
                'quantity' => 'required|integer',
                'description' => 'nullable|string|max:500',
            ]);

            $result = DB::transaction(function () use ($validated) {
                $product = Product::lockForUpdate()
                    ->with('inventory')
                    ->findOrFail($validated['product_id']);

                $previousStock = $product->current_stock;
                $newStock = $previousStock + $validated['quantity'];

                // Evitar stock negativo
                if ($newStock < 0) {
                    throw new \Exception('Ajuste resultaría en stock negativo');
                }

                // Actualizar stock en inventory
                $product->inventory()->updateOrCreate(
                    ['product_id' => $product->idProducto],
                    ['current_stock' => $newStock]
                );

                $movement = StockMovement::create([
                    'product_id' => $product->idProducto,
                    'type' => 'ajuste',
                    'quantity' => $validated['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'description' => $validated['description'] ?? 'Ajuste manual',
                    'user_id' => auth()->id(),
                ]);

                return [
                    'product' => $product,
                    'movement' => $movement,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Stock ajustado correctamente',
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
                'message' => 'Error al ajustar stock',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener estadísticas generales del inventario
     * GET /api/inventory/estadisticas
     */
    public function getEstadisticas()
    {
        try {
            // Total de productos
            $totalProductos = Product::count();

            // Productos con stock bajo (menor a 10)
            $productosStockBajo = Product::join('inventory', 'products.idProducto', '=', 'inventory.product_id')
                ->where('inventory.current_stock', '>', 0)
                ->where('inventory.current_stock', '<=', 10)
                ->count();

            // Productos agotados (stock = 0)
            $productosAgotados = Product::join('inventory', 'products.idProducto', '=', 'inventory.product_id')
                ->where('inventory.current_stock', 0)
                ->count();

            // Valor total del inventario (precioUnitario x paquetes)
            // precioUnitario = precio de un paquete completo
            // Calculamos paquetes según presentación: 2L = 6 unidades, otros = 15 unidades
            $valorTotalInventario = Product::join('inventory', 'products.idProducto', '=', 'inventory.product_id')
                ->selectRaw('
                    SUM(
                        FLOOR(
                            inventory.current_stock / 
                            CASE 
                                WHEN products.presentacion LIKE "%2L%" OR products.presentacion LIKE "%2 L%" 
                                    OR products.presentacion LIKE "%2litro%" OR products.presentacion LIKE "%2 litro%"
                                    OR products.presentacion LIKE "%2000ml%" 
                                THEN 6 
                                ELSE 15 
                            END
                        ) * products.precioUnitario
                    ) as total
                ')
                ->value('total') ?? 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'totalProductos' => $totalProductos,
                    'productosStockBajo' => $productosStockBajo,
                    'productosAgotados' => $productosAgotados,
                    'valorTotalInventario' => round($valorTotalInventario, 2),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener estadísticas',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener productos con stock bajo
     * GET /api/inventory/stock-bajo?threshold=10
     */
    public function getStockBajo(Request $request)
    {
        try {
            $threshold = $request->query('threshold', 10);

            $productos = Product::with('inventory')
                ->join('inventory', 'products.idProducto', '=', 'inventory.product_id')
                ->where('inventory.current_stock', '>', 0)
                ->where('inventory.current_stock', '<=', $threshold)
                ->select([
                    'products.idProducto',
                    'products.codProduct',
                    'products.nombre',
                    'products.presentacion',
                    'products.precioUnitario',
                    'products.urlImage',
                    'products.created_at',
                    'products.updated_at',
                ])
                ->orderBy('inventory.current_stock', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $productos,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener productos con stock bajo',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
