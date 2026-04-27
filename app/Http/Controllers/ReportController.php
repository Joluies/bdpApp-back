<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\DailyClosing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Generar reporte diario de stock en Excel
     * GET /api/reports/daily-stock
     * Query params: ?date=2026-01-21
     */
    public function exportDailyStock(Request $request)
    {
        try {
            $date = $request->date ? \Carbon\Carbon::parse($request->date)->toDateString() : today()->toDateString();
            
            // Obtener todos los productos
            $products = Product::with('stockMovements')->get();
            
            $reportData = [];
            
            foreach ($products as $product) {
                // Stock inicial del día = Stock final del día anterior
                $previousDayClosing = DailyClosing::where('product_id', $product->idProducto)
                    ->where('closing_date', '<', $date)
                    ->orderBy('closing_date', 'desc')
                    ->first();
                
                $openingStock = $previousDayClosing 
                    ? $previousDayClosing->closing_stock 
                    : $product->current_stock; // Si no hay cierre anterior, usar stock actual
                
                // Total vendido hoy
                $totalSold = StockMovement::where('product_id', $product->idProducto)
                    ->where('type', 'venta')
                    ->whereDate('created_at', $date)
                    ->sum('quantity');
                
                // Total recibido hoy
                $totalReceived = StockMovement::where('product_id', $product->idProducto)
                    ->where('type', 'entrada')
                    ->whereDate('created_at', $date)
                    ->sum('quantity');
                
                // Stock final = Stock inicial + Recibido - Vendido
                $closingStock = $openingStock + $totalReceived - $totalSold;
                
                // Valor vendido hoy
                $totalAmount = StockMovement::where('product_id', $product->idProducto)
                    ->where('type', 'venta')
                    ->whereDate('created_at', $date)
                    ->join('pedido_detalles', 'stock_movements.pedido_id', '=', 'pedido_detalles.idPedido')
                    ->sum(DB::raw('pedido_detalles.cantidad * pedido_detalles.precioUnitario'));
                
                $reportData[] = [
                    'codigo' => $product->codProduct,
                    'producto' => $product->nombre,
                    'presentacion' => $product->presentacion,
                    'stock_inicial' => $openingStock,
                    'recibido' => $totalReceived,
                    'vendido' => $totalSold,
                    'stock_final' => $closingStock,
                    'monto_vendido' => $totalAmount ?? 0,
                    'precio_unitario' => $product->precioUnitario,
                ];
            }
            
            // Generar archivo Excel
            return $this->generateExcelFile($reportData, $date);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generar reporte de movimientos de stock
     * GET /api/reports/stock-movements
     */
    public function exportStockMovements(Request $request)
    {
        try {
            $query = StockMovement::with(['product', 'user', 'pedido']);

            if ($request->has('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }

            if ($request->has('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            if ($request->has('product_id')) {
                $query->where('product_id', $request->product_id);
            }

            if ($request->has('type')) {
                $query->where('type', $request->type);
            }

            $movements = $query->orderBy('created_at', 'desc')->get();

            $reportData = $movements->map(function ($movement) {
                return [
                    'fecha' => $movement->created_at->format('Y-m-d H:i:s'),
                    'producto' => $movement->product->nombre,
                    'codigo' => $movement->product->codProduct,
                    'tipo' => ucfirst($movement->type),
                    'cantidad' => $movement->quantity,
                    'stock_anterior' => $movement->previous_stock,
                    'stock_nuevo' => $movement->new_stock,
                    'descripcion' => $movement->description,
                    'usuario' => $movement->user?->name ?? 'Sistema',
                    'pedido' => $movement->pedido_id ? "#{$movement->pedido_id}" : '-',
                ];
            })->toArray();

            return $this->generateExcelFile($reportData, 'movimientos-stock-' . now()->format('Y-m-d'));
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al generar reporte',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Reporte de cierre diario por producto
     * GET /api/reports/daily-closing
     */
    public function getDailyClosingReport(Request $request)
    {
        try {
            $date = $request->date ? \Carbon\Carbon::parse($request->date)->toDateString() : today()->toDateString();

            $closings = DailyClosing::where('closing_date', $date)
                ->with('product')
                ->get();

            $totalData = [
                'total_opening' => 0,
                'total_sold' => 0,
                'total_received' => 0,
                'total_closing' => 0,
                'total_amount' => 0,
            ];

            $reportData = $closings->map(function ($closing) use (&$totalData) {
                $totalData['total_opening'] += $closing->opening_stock;
                $totalData['total_sold'] += $closing->total_sold;
                $totalData['total_received'] += $closing->total_received;
                $totalData['total_closing'] += $closing->closing_stock;
                $totalData['total_amount'] += $closing->total_amount;

                return [
                    'producto' => $closing->product->nombre,
                    'codigo' => $closing->product->codProduct,
                    'stock_inicial' => $closing->opening_stock,
                    'recibido' => $closing->total_received,
                    'vendido' => $closing->total_sold,
                    'stock_final' => $closing->closing_stock,
                    'monto_vendido' => $closing->total_amount,
                ];
            })->toArray();

            return response()->json([
                'success' => true,
                'date' => $date,
                'data' => $reportData,
                'totales' => $totalData,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener cierre diario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Procesar cierre diario
     * POST /api/reports/process-daily-closing
     */
    public function processDailyClosing(Request $request)
    {
        try {
            $validated = $request->validate([
                'date' => 'required|date',
                'notes' => 'nullable|string',
            ]);

            $date = \Carbon\Carbon::parse($validated['date'])->toDateString();

            DB::transaction(function () use ($date, $validated) {
                $products = Product::all();

                foreach ($products as $product) {
                    // Stock inicial
                    $previousClosing = DailyClosing::where('product_id', $product->idProducto)
                        ->where('closing_date', '<', $date)
                        ->orderBy('closing_date', 'desc')
                        ->first();

                    $openingStock = $previousClosing 
                        ? $previousClosing->closing_stock 
                        : 0;

                    // Movimientos del día
                    $totalSold = StockMovement::where('product_id', $product->idProducto)
                        ->where('type', 'venta')
                        ->whereDate('created_at', $date)
                        ->sum('quantity');

                    $totalReceived = StockMovement::where('product_id', $product->idProducto)
                        ->where('type', 'entrada')
                        ->whereDate('created_at', $date)
                        ->sum('quantity');

                    $closingStock = $openingStock + $totalReceived - $totalSold;

                    // Valor vendido
                    $totalAmount = StockMovement::where('product_id', $product->idProducto)
                        ->where('type', 'venta')
                        ->whereDate('created_at', $date)
                        ->join('pedido_detalles', 'stock_movements.pedido_id', '=', 'pedido_detalles.idPedido')
                        ->sum(DB::raw('pedido_detalles.cantidad * pedido_detalles.precioUnitario'));

                    // Crear o actualizar cierre diario
                    DailyClosing::updateOrCreate(
                        [
                            'product_id' => $product->idProducto,
                            'closing_date' => $date,
                        ],
                        [
                            'opening_stock' => $openingStock,
                            'total_sold' => $totalSold,
                            'total_received' => $totalReceived,
                            'closing_stock' => $closingStock,
                            'total_amount' => $totalAmount ?? 0,
                            'notes' => $validated['notes'] ?? null,
                            'user_id' => auth()->id(),
                        ]
                    );
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Cierre diario procesado correctamente',
                'data' => [
                    'date' => $date,
                    'processed_at' => now(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar cierre diario',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper para generar archivo Excel
     */
    private function generateExcelFile($data, $filename)
    {
        // Si no hay datos, retornar error
        if (empty($data)) {
            return response()->json([
                'success' => false,
                'message' => 'No hay datos para generar el reporte',
            ], 400);
        }

        // Crear archivo CSV como alternativa si no está instalado maatwebsite/excel
        $output = fopen('php://output', 'w');
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

        // BOM para UTF-8
        fputs($output, "\xEF\xBB\xBF");

        // Encabezados
        if (!empty($data)) {
            fputcsv($output, array_keys($data[0]), ',');
        }

        // Datos
        foreach ($data as $row) {
            fputcsv($output, $row, ',');
        }

        fclose($output);
        exit;
    }
}
