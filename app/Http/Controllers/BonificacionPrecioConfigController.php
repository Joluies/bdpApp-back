<?php

namespace App\Http\Controllers;

use App\Models\BonificacionPrecioConfig;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BonificacionPrecioConfigController extends Controller
{
    /**
     * Listar todas las configuraciones de bonificación por precio
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:50',
                'idProducto' => 'sometimes|integer|exists:products,idProducto',
                'activo' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $limit = min($request->input('limit', 15), 50);
            $query = BonificacionPrecioConfig::with('producto');

            // Filtros
            if ($request->has('idProducto')) {
                $query->where('idProducto', $request->input('idProducto'));
            }

            if ($request->has('activo')) {
                $query->where('activo', $request->boolean('activo'));
            }

            $configuraciones = $query->orderBy('idProducto', 'asc')
                                    ->orderBy('precio_acordado', 'desc')
                                    ->paginate($limit);

            return response()->json([
                'success' => true,
                'message' => 'Configuraciones listadas correctamente',
                'data' => $configuraciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al listar configuraciones: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al listar configuraciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener una configuración específica
     */
    public function show($id)
    {
        try {
            $config = BonificacionPrecioConfig::with('producto')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Configuración obtenida correctamente',
                'data' => $config
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuración no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al obtener configuración: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuración',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear una nueva configuración de bonificación por precio
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'idProducto' => 'required|integer|exists:products,idProducto',
                'precio_base' => 'required|numeric|min:0',
                'precio_acordado' => 'required|numeric|min:0|lt:precio_base',
                'monto_bonificacion' => 'required|numeric|min:0',
                'paquetes_bonificacion' => 'required|integer|min:1',
                'cantidad_minima_paquetes' => 'sometimes|integer|min:1',
                'fecha_inicio' => 'required|date|before:fecha_fin',
                'fecha_fin' => 'sometimes|nullable|date|after:fecha_inicio',
                'activo' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $config = BonificacionPrecioConfig::create([
                'idProducto' => $request->input('idProducto'),
                'precio_base' => $request->input('precio_base'),
                'precio_acordado' => $request->input('precio_acordado'),
                'monto_bonificacion' => $request->input('monto_bonificacion'),
                'paquetes_bonificacion' => $request->input('paquetes_bonificacion'),
                'cantidad_minima_paquetes' => $request->input('cantidad_minima_paquetes', 100),
                'fecha_inicio' => $request->input('fecha_inicio'),
                'fecha_fin' => $request->input('fecha_fin'),
                'activo' => $request->input('activo', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Configuración creada correctamente',
                'data' => $config
            ], 201);
        } catch (\Exception $e) {
            Log::error("Error al crear configuración: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear configuración',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar una configuración de bonificación por precio
     */
    public function update(Request $request, $id)
    {
        try {
            $config = BonificacionPrecioConfig::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'idProducto' => 'sometimes|integer|exists:products,idProducto',
                'precio_base' => 'sometimes|numeric|min:0',
                'precio_acordado' => 'sometimes|numeric|min:0',
                'monto_bonificacion' => 'sometimes|numeric|min:0',
                'paquetes_bonificacion' => 'sometimes|integer|min:1',
                'cantidad_minima_paquetes' => 'sometimes|integer|min:1',
                'fecha_inicio' => 'sometimes|date',
                'fecha_fin' => 'sometimes|nullable|date',
                'activo' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $config->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Configuración actualizada correctamente',
                'data' => $config
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuración no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al actualizar configuración: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar configuración',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar una configuración
     */
    public function destroy($id)
    {
        try {
            $config = BonificacionPrecioConfig::findOrFail($id);
            $config->delete();

            return response()->json([
                'success' => true,
                'message' => 'Configuración eliminada correctamente'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuración no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al eliminar configuración: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar configuración',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener configuraciones activas por producto
     */
    public function obtenerActivasPorProducto($idProducto)
    {
        try {
            $validator = Validator::make(['idProducto' => $idProducto], [
                'idProducto' => 'required|integer|exists:products,idProducto',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Producto no existe',
                    'errors' => $validator->errors()
                ], 422);
            }

            $configuraciones = BonificacionPrecioConfig::where('idProducto', $idProducto)
                ->where('activo', true)
                ->where('fecha_inicio', '<=', now())
                ->where(function ($query) {
                    $query->whereNull('fecha_fin')
                          ->orWhere('fecha_fin', '>=', now());
                })
                ->orderBy('precio_acordado', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Configuraciones activas obtenidas correctamente',
                'data' => $configuraciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener configuraciones activas: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener configuraciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restaurar una configuración eliminada (soft delete)
     */
    public function restore($id)
    {
        try {
            $config = BonificacionPrecioConfig::onlyTrashed()->findOrFail($id);
            $config->restore();

            return response()->json([
                'success' => true,
                'message' => 'Configuración restaurada correctamente',
                'data' => $config
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuración no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al restaurar configuración: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al restaurar configuración',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
