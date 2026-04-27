<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Inventory;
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
            \Log::info('addStock request:', $request->all());

            $validated = $request->validate([
                'product_id' => 'required|integer|exists:products,idProducto',
                'quantity' => 'required|integer|min:1',
                'description' => 'nullable|string|max:500',
            ]);

            $result = DB::transaction(function () use ($validated) {
                // Obtener o crear registro de inventario con lock exclusivo
                $inventory = Inventory::lockForUpdate()
                    ->firstOrCreate(
                        ['product_id' => $validated['product_id']],
                        ['current_stock' => 0]
                    );

                $previousStock = $inventory->current_stock;
                $newStock = $previousStock + $validated['quantity'];

                // Actualizar stock en inventory
                $inventory->update(['current_stock' => $newStock]);

                // Registrar movimiento en el kardex
                $movement = StockMovement::create([
                    'product_id' => $validated['product_id'],
                    'type' => 'entrada',
                    'quantity' => $validated['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'description' => $validated['description'] ?? 'Entrada de stock',
                    'user_id' => auth()->id() ?? null,
                ]);

                // Obtener producto para respuesta
                $product = Product::find($validated['product_id']);

                return [
                    'product' => $product,
                    'inventory' => $inventory,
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
            // Join entre products e inventory para obtener toda la información
            $products = Product::select([
                'products.idProducto',
                'products.codProduct',
                'products.nombre',
                'products.presentacion',
                'products.precioUnitario',
                'products.urlImage',
                'products.created_at',
                'products.updated_at',
                'inventory.current_stock',
            ])
            ->leftJoin('inventory', 'products.idProducto', '=', 'inventory.product_id')
            ->get()
            ->map(function ($product) {
                // Asegurar que current_stock nunca sea null
                $product->current_stock = $product->current_stock ?? 0;
                return $product;
            });

            return response()->json([
                'success' => true,
                'data' => $products,
            ]);

        } catch (\Exception $e) {
            \Log::error('Error getting current stock:', ['error' => $e->getMessage()]);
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
            $inventory = Inventory::where('product_id', $productId)->first();
            $currentStock = $inventory->current_stock ?? 0;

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
                    'current_stock' => $currentStock,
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
                // Obtener o crear inventario con lock
                $inventory = Inventory::lockForUpdate()
                    ->firstOrCreate(
                        ['product_id' => $validated['product_id']],
                        ['current_stock' => 0]
                    );

                $previousStock = $inventory->current_stock;
                $newStock = $previousStock + $validated['quantity'];

                // Evitar stock negativo
                if ($newStock < 0) {
                    throw new \Exception('Ajuste resultaría en stock negativo');
                }

                $inventory->update(['current_stock' => $newStock]);

                $movement = StockMovement::create([
                    'product_id' => $validated['product_id'],
                    'type' => 'ajuste',
                    'quantity' => $validated['quantity'],
                    'previous_stock' => $previousStock,
                    'new_stock' => $newStock,
                    'description' => $validated['description'] ?? 'Ajuste manual',
                    'user_id' => auth()->id(),
                ]);

                $product = Product::find($validated['product_id']);

                return [
                    'product' => $product,
                    'inventory' => $inventory,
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
            $productosStockBajo = Inventory::where('current_stock', '>', 0)
                ->where('current_stock', '<=', 10)
                ->count();

            // Productos agotados (stock = 0)
            $productosAgotados = Inventory::where('current_stock', 0)->count();

            // Valor total del inventario (precioUnitario x paquetes)
            // precioUnitario = precio de un paquete completo
            // Calculamos paquetes según presentación: 2L = 6 unidades, otros = 15 unidades
            $valorTotalInventario = DB::table('inventory')
                ->join('products', 'inventory.product_id', '=', 'products.idProducto')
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

            $productos = Product::select([
                'products.idProducto',
                'products.codProduct',
                'products.nombre',
                'products.presentacion',
                'products.precioUnitario',
                'products.urlImage',
                'inventory.current_stock',
            ])
            ->join('inventory', 'products.idProducto', '=', 'inventory.product_id')
            ->where('inventory.current_stock', '>', 0)
            ->where('inventory.current_stock', '<=', $threshold)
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
