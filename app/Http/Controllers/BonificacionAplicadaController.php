<?php

namespace App\Http\Controllers;

use App\Models\BonificacionAplicada;
use App\Models\PedidoDetalle;
use App\Services\BonificacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BonificacionAplicadaController extends Controller
{
    protected $bonificacionService;

    public function __construct(BonificacionService $bonificacionService)
    {
        $this->bonificacionService = $bonificacionService;
    }

    /**
     * Listar todas las bonificaciones aplicadas
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:50',
                'idPedido' => 'sometimes|integer|exists:pedidos,id',
                'idProducto' => 'sometimes|integer|exists:products,idProducto',
                'tipo_bonificacion' => 'sometimes|string|in:cantidad_escalonada,paquetes_escalonado,proporcional,precio_descuento',
                'aplicada' => 'sometimes|boolean',
                'fecha_inicio' => 'sometimes|date',
                'fecha_fin' => 'sometimes|date|after_or_equal:fecha_inicio',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $limit = min($request->input('limit', 15), 50);
            $query = BonificacionAplicada::with([
                'detallePedido',
                'pedido',
                'producto',
                'regla'
            ]);

            // Filtros
            if ($request->has('idPedido')) {
                $query->where('idPedido', $request->input('idPedido'));
            }

            if ($request->has('idProducto')) {
                $query->where('idProducto', $request->input('idProducto'));
            }

            if ($request->has('tipo_bonificacion')) {
                $query->where('tipo_bonificacion', $request->input('tipo_bonificacion'));
            }

            if ($request->has('aplicada')) {
                $query->where('aplicada', $request->boolean('aplicada'));
            }

            if ($request->has('fecha_inicio')) {
                $query->whereDate('created_at', '>=', $request->input('fecha_inicio'));
            }

            if ($request->has('fecha_fin')) {
                $query->whereDate('created_at', '<=', $request->input('fecha_fin'));
            }

            $bonificaciones = $query->orderBy('created_at', 'desc')->paginate($limit);

            return response()->json([
                'success' => true,
                'message' => 'Bonificaciones aplicadas listadas correctamente',
                'data' => $bonificaciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al listar bonificaciones aplicadas: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al listar bonificaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener una bonificación aplicada específica
     */
    public function show($id)
    {
        try {
            $bonificacion = BonificacionAplicada::with([
                'detallePedido',
                'pedido',
                'producto',
                'regla'
            ])->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Bonificación obtenida correctamente',
                'data' => $bonificacion
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bonificación no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al obtener bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener bonificación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear una bonificación aplicada manualmente
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'idDetallePedido' => 'required|integer|exists:pedido_detalles,id',
                'idPedido' => 'required|integer|exists:pedidos,id',
                'idProducto' => 'required|integer|exists:products,idProducto',
                'cantidad_comprada' => 'required|integer|min:1',
                'cantidad_bonificada' => 'required|integer|min:0',
                'tipo_bonificacion' => 'required|string|in:cantidad_escalonada,paquetes_escalonado,proporcional,precio_descuento',
                'precio_acordado' => 'sometimes|numeric|min:0',
                'monto_bonificacion' => 'sometimes|numeric|min:0',
                'observaciones' => 'sometimes|string|max:500',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bonificacion = BonificacionAplicada::create([
                'idDetallePedido' => $request->input('idDetallePedido'),
                'idPedido' => $request->input('idPedido'),
                'idProducto' => $request->input('idProducto'),
                'cantidad_comprada' => $request->input('cantidad_comprada'),
                'cantidad_bonificada' => $request->input('cantidad_bonificada'),
                'tipo_bonificacion' => $request->input('tipo_bonificacion'),
                'precio_acordado' => $request->input('precio_acordado'),
                'monto_bonificacion' => $request->input('monto_bonificacion'),
                'aplicada' => true,
                'observaciones' => $request->input('observaciones'),
                'calculado_por' => auth()->user()->email ?? 'manual',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bonificación creada correctamente',
                'data' => $bonificacion
            ], 201);
        } catch (\Exception $e) {
            Log::error("Error al crear bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear bonificación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar una bonificación aplicada
     */
    public function update(Request $request, $id)
    {
        try {
            $bonificacion = BonificacionAplicada::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'cantidad_bonificada' => 'sometimes|integer|min:0',
                'monto_bonificacion' => 'sometimes|numeric|min:0',
                'aplicada' => 'sometimes|boolean',
                'observaciones' => 'sometimes|string|max:500',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bonificacion->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Bonificación actualizada correctamente',
                'data' => $bonificacion
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bonificación no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al actualizar bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar bonificación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar una bonificación aplicada
     */
    public function destroy($id)
    {
        try {
            $bonificacion = BonificacionAplicada::findOrFail($id);
            $bonificacion->delete();

            return response()->json([
                'success' => true,
                'message' => 'Bonificación eliminada correctamente'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bonificación no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al eliminar bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar bonificación',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener bonificaciones por pedido
     */
    public function obtenerPorPedido($idPedido)
    {
        try {
            $validator = Validator::make(['idPedido' => $idPedido], [
                'idPedido' => 'required|integer|exists:pedidos,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pedido no existe',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bonificaciones = $this->bonificacionService->obtenerBonificacionesPedido($idPedido);

            return response()->json([
                'success' => true,
                'message' => 'Bonificaciones del pedido obtenidas correctamente',
                'data' => $bonificaciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener bonificaciones por pedido: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener bonificaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener resumen de bonificaciones por vendedor
     */
    public function resumenPorVendedor(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'idVendedor' => 'required|integer|exists:users,id',
                'fecha_inicio' => 'sometimes|date',
                'fecha_fin' => 'sometimes|date|after_or_equal:fecha_inicio',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $resumen = $this->bonificacionService->resumenBonificacionesPorVendedor(
                $request->input('idVendedor'),
                $request->input('fecha_inicio'),
                $request->input('fecha_fin')
            );

            return response()->json([
                'success' => true,
                'message' => 'Resumen obtenido correctamente',
                'data' => $resumen
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener resumen: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener resumen',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restaurar una bonificación eliminada (soft delete)
     */
    public function restore($id)
    {
        try {
            $bonificacion = BonificacionAplicada::onlyTrashed()->findOrFail($id);
            $bonificacion->restore();

            return response()->json([
                'success' => true,
                'message' => 'Bonificación restaurada correctamente',
                'data' => $bonificacion
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Bonificación no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al restaurar bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al restaurar bonificación',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
