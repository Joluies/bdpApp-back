<?php

namespace App\Http\Controllers;

use App\Models\ReglaBonificacion;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ReglaBonificacionController extends Controller
{
    /**
     * Listar todas las reglas de bonificación
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:50',
                'idProducto' => 'sometimes|integer|exists:products,idProducto',
                'tipo_regla' => 'sometimes|string|in:cantidad_escalonada,paquetes_escalonado,proporcional,precio_descuento',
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
            $query = ReglaBonificacion::with('producto');

            // Filtros
            if ($request->has('idProducto')) {
                $query->where('idProducto', $request->input('idProducto'));
            }

            if ($request->has('tipo_regla')) {
                $query->where('tipo_regla', $request->input('tipo_regla'));
            }

            if ($request->has('activo')) {
                $query->where('activo', $request->boolean('activo'));
            }

            $reglas = $query->orderBy('idProducto', 'asc')
                           ->orderBy('valor_minimo', 'asc')
                           ->paginate($limit);

            return response()->json([
                'success' => true,
                'message' => 'Reglas de bonificación listadas correctamente',
                'data' => $reglas
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al listar reglas de bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al listar reglas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener una regla específica
     */
    public function show($id)
    {
        try {
            $regla = ReglaBonificacion::with('producto')->findOrFail($id, ['idRegla']);

            return response()->json([
                'success' => true,
                'message' => 'Regla obtenida correctamente',
                'data' => $regla
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Regla no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al obtener regla: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener regla',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear una nueva regla de bonificación
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'idProducto' => 'required|integer|exists:products,idProducto',
                'tipo_regla' => 'required|string|in:cantidad_escalonada,paquetes_escalonado,proporcional,precio_descuento',
                'valor_minimo' => 'required|integer|min:0',
                'valor_maximo' => 'sometimes|nullable|integer|min:0',
                'bonificacion' => 'required|integer|min:0',
                'unidad' => 'required|string|in:unidades,paquetes,botellas,S/',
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

            $regla = ReglaBonificacion::create([
                'idProducto' => $request->input('idProducto'),
                'tipo_regla' => $request->input('tipo_regla'),
                'valor_minimo' => $request->input('valor_minimo'),
                'valor_maximo' => $request->input('valor_maximo'),
                'bonificacion' => $request->input('bonificacion'),
                'unidad' => $request->input('unidad'),
                'fecha_inicio' => $request->input('fecha_inicio'),
                'fecha_fin' => $request->input('fecha_fin'),
                'activo' => $request->input('activo', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Regla de bonificación creada correctamente',
                'data' => $regla
            ], 201);
        } catch (\Exception $e) {
            Log::error("Error al crear regla de bonificación: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al crear regla',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar una regla de bonificación
     */
    public function update(Request $request, $id)
    {
        try {
            $regla = ReglaBonificacion::findOrFail($id, ['idRegla']);

            $validator = Validator::make($request->all(), [
                'idProducto' => 'sometimes|integer|exists:products,idProducto',
                'tipo_regla' => 'sometimes|string|in:cantidad_escalonada,paquetes_escalonado,proporcional,precio_descuento',
                'valor_minimo' => 'sometimes|integer|min:0',
                'valor_maximo' => 'sometimes|nullable|integer|min:0',
                'bonificacion' => 'sometimes|integer|min:0',
                'unidad' => 'sometimes|string|in:unidades,paquetes,botellas,S/',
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

            $regla->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Regla actualizada correctamente',
                'data' => $regla
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Regla no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al actualizar regla: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar regla',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar una regla
     */
    public function destroy($id)
    {
        try {
            $regla = ReglaBonificacion::findOrFail($id, ['idRegla']);
            $regla->delete();

            return response()->json([
                'success' => true,
                'message' => 'Regla eliminada correctamente'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Regla no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al eliminar regla: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar regla',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener tabla escalonada de un producto
     * Útil para mostrar en el frontend
     */
    public function obtenerTablaProducto($idProducto)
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

            $producto = Product::find($idProducto);

            $reglas = ReglaBonificacion::where('idProducto', $idProducto)
                ->where('activo', true)
                ->where('fecha_inicio', '<=', now())
                ->where(function ($query) {
                    $query->whereNull('fecha_fin')
                          ->orWhere('fecha_fin', '>=', now());
                })
                ->orderBy('valor_minimo', 'asc')
                ->get([
                    'valor_minimo',
                    'valor_maximo',
                    'bonificacion',
                    'tipo_regla',
                    'unidad'
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Tabla escalonada obtenida correctamente',
                'data' => [
                    'producto' => $producto,
                    'reglas' => $reglas
                ]
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener tabla escalonada: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener tabla',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener resumen de todas las reglas agrupadas por producto
     */
    public function resumenPorProducto()
    {
        try {
            $resumen = ReglaBonificacion::where('activo', true)
                ->select('idProducto', 'tipo_regla')
                ->distinct()
                ->with('producto')
                ->get()
                ->groupBy('idProducto');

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
     * Restaurar una regla eliminada (soft delete)
     */
    public function restore($id)
    {
        try {
            $regla = ReglaBonificacion::onlyTrashed()->findOrFail($id);
            $regla->restore();

            return response()->json([
                'success' => true,
                'message' => 'Regla restaurada correctamente',
                'data' => $regla
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Regla no encontrada'
            ], 404);
        } catch (\Exception $e) {
            Log::error("Error al restaurar regla: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al restaurar regla',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
