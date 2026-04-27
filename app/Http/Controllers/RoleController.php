<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Permiso;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Obtener todos los roles
     */
    public function index(): JsonResponse
    {
        try {
            $roles = Role::with('permisos')->get();
            return response()->json($roles, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener roles',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener un rol específico con sus permisos
     */
    public function show(int $id): JsonResponse
    {
        try {
            $role = Role::with('permisos')->findOrFail($id);
            return response()->json($role, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Rol no encontrado',
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Crear un nuevo rol
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nombre' => 'required|string|unique:roles',
                'descripcion' => 'nullable|string',
                'tipo_usuario' => 'required|in:administrativo,operativo',
                'permisos' => 'nullable|array',
                'permisos.*' => 'exists:permisos,id'
            ]);

            $role = Role::create($validated);

            if (!empty($validated['permisos'])) {
                $role->permisos()->sync($validated['permisos']);
            }

            $role->load('permisos');
            return response()->json($role, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validación fallida',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al crear rol',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar un rol
     */
    public function update(Request $request, int $id): JsonResponse
    {
        try {
            $role = Role::findOrFail($id);

            $validated = $request->validate([
                'nombre' => 'string|unique:roles,nombre,' . $id,
                'descripcion' => 'nullable|string',
                'tipo_usuario' => 'in:administrativo,operativo',
                'permisos' => 'nullable|array',
                'permisos.*' => 'exists:permisos,id'
            ]);

            $role->update($validated);

            if (isset($validated['permisos'])) {
                $role->permisos()->sync($validated['permisos']);
            }

            $role->load('permisos');
            return response()->json($role, 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validación fallida',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al actualizar rol',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar un rol
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $role = Role::findOrFail($id);
            $role->delete();

            return response()->json([
                'message' => 'Rol eliminado correctamente'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al eliminar rol',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener todos los permisos disponibles
     */
    public function obtenerPermisos(): JsonResponse
    {
        try {
            $permisos = Permiso::all();
            return response()->json($permisos, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al obtener permisos',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear un nuevo permiso
     */
    public function crearPermiso(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'nombre' => 'required|string|unique:permisos',
                'descripcion' => 'nullable|string'
            ]);

            $permiso = Permiso::create($validated);
            return response()->json($permiso, 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validación fallida',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al crear permiso',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Asignar rol a un usuario
     */
    public function asignarRolUsuario(Request $request, int $userId): JsonResponse
    {
        try {
            $validated = $request->validate([
                'role_id' => 'required|exists:roles,id'
            ]);

            $user = User::findOrFail($userId);
            $user->asignarRol($validated['role_id']);

            $user->load('roles.permisos');
            return response()->json([
                'message' => 'Rol asignado correctamente',
                'user' => $user
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validación fallida',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al asignar rol',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener roles de un usuario
     */
    public function rolesUsuario(int $userId): JsonResponse
    {
        try {
            $user = User::with('roles.permisos')->findOrFail($userId);
            return response()->json($user->roles, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Usuario no encontrado',
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Obtener permisos de un usuario
     */
    public function permisosUsuario(int $userId): JsonResponse
    {
        try {
            $user = User::findOrFail($userId);
            $permisos = $user->obtenerPermisos();

            return response()->json([
                'usuario_id' => $userId,
                'permisos' => $permisos
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Usuario no encontrado',
                'message' => $e->getMessage()
            ], 404);
        }
    }

    /**
     * Inicializar roles y permisos predeterminados
     * (Ejecutar una sola vez)
     */
    public function inicializarDatos(): JsonResponse
    {
        try {
            // Crear permisos
            $permisos = [
                ['nombre' => 'crear_usuarios', 'descripcion' => 'Crear nuevos usuarios'],
                ['nombre' => 'editar_usuarios', 'descripcion' => 'Editar usuarios existentes'],
                ['nombre' => 'eliminar_usuarios', 'descripcion' => 'Eliminar usuarios'],
                ['nombre' => 'ver_usuarios', 'descripcion' => 'Ver lista de usuarios'],
                ['nombre' => 'crear_roles', 'descripcion' => 'Crear nuevos roles'],
                ['nombre' => 'editar_roles', 'descripcion' => 'Editar roles'],
                ['nombre' => 'asignar_roles', 'descripcion' => 'Asignar roles a usuarios'],
                ['nombre' => 'ver_ventas', 'descripcion' => 'Ver datos de ventas'],
                ['nombre' => 'editar_ventas', 'descripcion' => 'Editar ventas'],
                ['nombre' => 'ver_pedidos', 'descripcion' => 'Ver pedidos'],
                ['nombre' => 'editar_pedidos', 'descripcion' => 'Editar pedidos'],
                ['nombre' => 'ver_reparto', 'descripcion' => 'Ver datos de reparto'],
                ['nombre' => 'editar_reparto', 'descripcion' => 'Editar reparto'],
                ['nombre' => 'ver_facturacion', 'descripcion' => 'Ver facturación'],
                ['nombre' => 'editar_facturacion', 'descripcion' => 'Editar facturación'],
            ];

            foreach ($permisos as $permiso) {
                Permiso::firstOrCreate($permiso);
            }

            // Crear roles con permisos
            $roles = [
                [
                    'nombre' => 'admin',
                    'descripcion' => 'Acceso total al sistema',
                    'tipo_usuario' => 'administrativo',
                    'permisos' => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15]
                ],
                [
                    'nombre' => 'vendedor',
                    'descripcion' => 'Vendedor con acceso a app móvil',
                    'tipo_usuario' => 'operativo',
                    'permisos' => []
                ],
                [
                    'nombre' => 'repartidor',
                    'descripcion' => 'Repartidor con acceso a app móvil',
                    'tipo_usuario' => 'operativo',
                    'permisos' => []
                ],
                [
                    'nombre' => 'supervisor_ventas',
                    'descripcion' => 'Supervisor de ventas - acceso a dashboard',
                    'tipo_usuario' => 'administrativo',
                    'permisos' => [4, 8, 10, 14]
                ],
                [
                    'nombre' => 'supervisor_reparto',
                    'descripcion' => 'Supervisor de reparto - acceso a dashboard',
                    'tipo_usuario' => 'administrativo',
                    'permisos' => [4, 12]
                ],
            ];

            foreach ($roles as $roleData) {
                $permisos = $roleData['permisos'];
                unset($roleData['permisos']);

                $role = Role::firstOrCreate(
                    ['nombre' => $roleData['nombre']],
                    $roleData
                );

                if (!empty($permisos)) {
                    $role->permisos()->sync($permisos);
                }
            }

            return response()->json([
                'message' => 'Datos inicializados correctamente',
                'permisos_creados' => count($permisos),
                'roles_creados' => count($roles)
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Error al inicializar datos',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
