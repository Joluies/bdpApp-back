<?php

namespace App\Http\Controllers;

use App\Models\Bonificacion;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class BonificacionController extends Controller
{
    /**
     * Listar todas las bonificaciones con paginación
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:15',
                'tipo' => 'sometimes|string|in:cantidad,producto,precio,periodo',
                'activo' => 'sometimes|boolean',
                'search' => 'sometimes|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $limit = min($request->input('limit', 10), 15);
            $query = Bonificacion::with([
                'productoRequerido:idProducto,nombre,precioUnitario',
                'productoBonificacion:idProducto,nombre,precioUnitario'
            ]);

            // Filtros
            if ($request->has('tipo')) {
                $query->porTipo($request->input('tipo'));
            }

            if ($request->has('activo')) {
                $query->where('activo', $request->boolean('activo'));
            }

            if ($request->has('search')) {
                $search = $request->input('search');
                $query->where('nombre', 'like', "%$search%")
                      ->orWhere('descripcion', 'like', "%$search%");
            }

            $bonificaciones = $query->paginate($limit);

            return response()->json([
                'success' => true,
                'message' => 'Bonificaciones listadas correctamente',
                'data' => $bonificaciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al listar bonificaciones: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al listar bonificaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener bonificaciones activas
     */
    public function activas(Request $request)
    {
        try {
            $bonificaciones = Bonificacion::activas()
                ->with([
                    'productoRequerido:idProducto,nombre,precioUnitario',
                    'productoBonificacion:idProducto,nombre,precioUnitario'
                ])
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Bonificaciones activas listadas correctamente',
                'data' => $bonificaciones
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener bonificaciones activas: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener bonificaciones activas',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener una bonificación por ID
     */
    public function show($id)
    {
        try {
            $bonificacion = Bonificacion::with([
                'productoRequerido:idProducto,nombre,descripcion,precioUnitario',
                'productoBonificacion:idProducto,nombre,descripcion,precioUnitario'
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
     * Crear una nueva bonificación
     */
    public function store(Request $request)
    {
        try {
            $tipo = $request->input('tipo_bonificacion');
            
            // Reglas condicionales según el tipo de bonificación
            $rules = [
                'nombre' => 'required|string|unique:bonificaciones,nombre|max:100',
                'descripcion' => 'sometimes|string|max:500',
                'tipo_bonificacion' => 'required|in:cantidad,producto,precio,periodo',
                'idProducto_bonificacion' => 'required|exists:products,idProducto',
                'cantidad_bonificacion' => 'required|integer|min:1',
                'fecha_inicio' => 'required|date_format:Y-m-d H:i:s|before:fecha_fin',
                'fecha_fin' => 'required|date_format:Y-m-d H:i:s|after:fecha_inicio',
                'activo' => 'sometimes|boolean',
            ];
            
            // Para tipos distintos de 'cantidad', requerir idProducto_requerido y ser diferente
            if ($tipo !== 'cantidad') {
                $rules['idProducto_requerido'] = 'required|exists:products,idProducto';
                $rules['idProducto_bonificacion'] = 'required|exists:products,idProducto|different:idProducto_requerido';
            } else {
                // Para 'cantidad', idProducto_requerido es opcional
                $rules['idProducto_requerido'] = 'sometimes|exists:products,idProducto';
            }
            
            // Validaciones adicionales por tipo
            if ($tipo === 'cantidad') {
                // Para 'cantidad', cantidad_minima es opcional (está en las escalas)
                $rules['cantidad_minima'] = 'sometimes|integer|min:1';
            } elseif ($tipo === 'precio') {
                $rules['precio_minimo'] = 'required|numeric|min:0';
            }
            
            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Validar escalas_cantidad si es tipo 'cantidad'
            if ($tipo === 'cantidad') {
                if (!$request->has('escalas_cantidad') || empty($request->input('escalas_cantidad'))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debe proporcionar al menos una escala de cantidad'
                    ], 422);
                }
            }

            $bonificacion = Bonificacion::create([
                'nombre' => $request->input('nombre'),
                'descripcion' => $request->input('descripcion'),
                'tipo_bonificacion' => $request->input('tipo_bonificacion'),
                'idProducto_requerido' => $request->input('idProducto_requerido'),
                'idProducto_bonificacion' => $request->input('idProducto_bonificacion'),
                'cantidad_minima' => $request->input('cantidad_minima'),
                'unidad_minima' => $request->input('unidad_minima'),
                'precio_minimo' => $request->input('precio_minimo'),
                'cantidad_bonificacion' => $request->input('cantidad_bonificacion'),
                'unidad' => $request->input('unidad'),
                'escalas_cantidad' => $request->input('escalas_cantidad'), // Guardar JSON directamente
                'productosRequeridos' => $request->input('productosRequeridos'), // Guardar array JSON
                'fecha_inicio' => $request->input('fecha_inicio'),
                'fecha_fin' => $request->input('fecha_fin'),
                'activo' => $request->input('activo', true),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bonificación creada exitosamente',
                'data' => $bonificacion->load('productoRequerido', 'productoBonificacion')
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
     * Actualizar una bonificación
     */
    public function update(Request $request, $id)
    {
        try {
            $bonificacion = Bonificacion::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'nombre' => 'sometimes|string|unique:bonificaciones,nombre,' . $id . ',idBonificacion|max:100',
                'descripcion' => 'sometimes|string|max:500',
                'tipo_bonificacion' => 'sometimes|in:cantidad,producto,precio,periodo',
                'idProducto_requerido' => 'sometimes|exists:products,idProducto',
                'idProducto_bonificacion' => 'sometimes|exists:products,idProducto',
                'cantidad_minima' => 'sometimes|integer|min:1|nullable',
                'precio_minimo' => 'sometimes|numeric|min:0|nullable',
                'cantidad_bonificacion' => 'sometimes|integer|min:1',
                'fecha_inicio' => 'sometimes|date_format:Y-m-d H:i:s',
                'fecha_fin' => 'sometimes|date_format:Y-m-d H:i:s',
                'activo' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $bonificacion->update($request->only([
                'nombre',
                'descripcion',
                'tipo_bonificacion',
                'idProducto_requerido',
                'idProducto_bonificacion',
                'cantidad_minima',
                'unidad_minima',
                'precio_minimo',
                'cantidad_bonificacion',
                'unidad',
                'escalas_cantidad',
                'productosRequeridos',
                'fecha_inicio',
                'fecha_fin',
                'activo',
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Bonificación actualizada exitosamente',
                'data' => $bonificacion->load('productoRequerido', 'productoBonificacion')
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
     * Eliminar una bonificación (soft delete)
     */
    public function destroy($id)
    {
        try {
            $bonificacion = Bonificacion::findOrFail($id);
            $bonificacion->delete();

            return response()->json([
                'success' => true,
                'message' => 'Bonificación eliminada exitosamente'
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
     * Restaurar una bonificación eliminada
     */
    public function restore($id)
    {
        try {
            $bonificacion = Bonificacion::withTrashed()->findOrFail($id);
            $bonificacion->restore();

            return response()->json([
                'success' => true,
                'message' => 'Bonificación restaurada exitosamente',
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

    /**
     * Obtener todos los productos para el selector
     */
    public function obtenerProductos()
    {
        try {
            $productos = Product::select('idProducto', 'nombre', 'precioUnitario', 'precioMayorista', 'descripcion')
                ->where('estado', 'activo')
                ->orderBy('nombre')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $productos
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al obtener productos: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener productos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Validar si aplica bonificación en un pedido (método auxiliar)
     */
    public function validarBonificacionesAplicables(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'idProducto' => 'required|exists:products,idProducto',
                'cantidad' => 'required|integer|min:1',
                'precio_total' => 'required|numeric|min:0',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $idProducto = $request->input('idProducto');
            $cantidad = $request->input('cantidad');
            $precioTotal = $request->input('precio_total');

            $bonificacionesAplicables = Bonificacion::activas()
                ->where('idProducto_requerido', $idProducto)
                ->get()
                ->filter(function ($bonificacion) use ($cantidad, $precioTotal) {
                    if ($bonificacion->tipo_bonificacion === 'cantidad' && $bonificacion->cantidad_minima) {
                        return $cantidad >= $bonificacion->cantidad_minima;
                    }
                    if ($bonificacion->tipo_bonificacion === 'precio' && $bonificacion->precio_minimo) {
                        return $precioTotal >= $bonificacion->precio_minimo;
                    }
                    return true;
                })
                ->values();

            return response()->json([
                'success' => true,
                'bonificaciones_aplicables' => $bonificacionesAplicables->load('productoBonificacion'),
                'cantidad_aplicable' => count($bonificacionesAplicables) > 0
            ], 200);
        } catch (\Exception $e) {
            Log::error("Error al validar bonificaciones: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al validar bonificaciones',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
