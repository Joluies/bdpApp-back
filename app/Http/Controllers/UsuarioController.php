<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UsuarioController extends Controller
{
    /**
     * Obtener lista de usuarios con paginación
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $page = $request->get('page', 1);

            $usuarios = User::with(['roles.permisos'])
                ->paginate($perPage, ['*'], 'page', $page);

            return response()->json([
                'success' => true,
                'data' => $usuarios->items(),
                'meta' => [
                    'current_page' => $usuarios->currentPage(),
                    'total' => $usuarios->total(),
                    'per_page' => $usuarios->perPage(),
                    'last_page' => $usuarios->lastPage(),
                ],
                'links' => [
                    'first' => $usuarios->url(1),
                    'last' => $usuarios->url($usuarios->lastPage()),
                    'prev' => $usuarios->previousPageUrl(),
                    'next' => $usuarios->nextPageUrl(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener usuarios: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener usuario por ID
     */
    public function show($id)
    {
        try {
            $usuario = User::with(['roles.permisos'])->find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $usuario
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Crear nuevo usuario
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nombre' => 'required|string|max:255',
                'apellido' => 'required|string|max:255',
                'username' => 'required|string|unique:users|max:255',
                'password' => 'required|string|min:6',
                'tipo_usuario' => 'required|in:administrativo,operativo',
                'role_id' => 'required|exists:roles,id'
            ]);

            $usuario = User::create([
                'nombre' => $validated['nombre'],
                'apellido' => $validated['apellido'],
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'tipo_usuario' => $validated['tipo_usuario'],
                'activo' => true
            ]);

            // Asignar rol
            if ($validated['role_id']) {
                $usuario->roles()->attach($validated['role_id']);
            }

            return response()->json([
                'success' => true,
                'message' => 'Usuario creado exitosamente',
                'data' => $usuario->load('roles.permisos')
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar usuario
     */
    public function update(Request $request, $id)
    {
        try {
            $usuario = User::find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $validated = $request->validate([
                'nombre' => 'sometimes|string|max:255',
                'apellido' => 'sometimes|string|max:255',
                'tipo_usuario' => 'sometimes|in:administrativo,operativo',
                'activo' => 'sometimes|boolean'
            ]);

            $usuario->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Usuario actualizado exitosamente',
                'data' => $usuario->load('roles.permisos')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Eliminar usuario
     */
    public function destroy($id)
    {
        try {
            $usuario = User::find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            // Eliminar roles asociados
            $usuario->roles()->detach();

            // Eliminar usuario
            $usuario->delete();

            return response()->json([
                'success' => true,
                'message' => 'Usuario eliminado exitosamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar usuario: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Asignar rol a usuario
     */
    public function asignarRol(Request $request, $id)
    {
        try {
            $usuario = User::find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $validated = $request->validate([
                'role_id' => 'required|exists:roles,id'
            ]);

            // Reemplazar roles (eliminar todos y asignar el nuevo)
            $usuario->roles()->sync([$validated['role_id']]);

            return response()->json([
                'success' => true,
                'message' => 'Rol asignado exitosamente',
                'data' => $usuario->load('roles.permisos')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al asignar rol: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener roles de un usuario
     */
    public function obtenerRoles($id)
    {
        try {
            $usuario = User::with('roles.permisos')->find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $usuario->roles
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Obtener permisos de un usuario
     */
    public function obtenerPermisos($id)
    {
        try {
            $usuario = User::with('roles.permisos')->find($id);

            if (!$usuario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ], 404);
            }

            $permisos = [];
            foreach ($usuario->roles as $rol) {
                foreach ($rol->permisos as $permiso) {
                    if (!in_array($permiso->nombre, $permisos)) {
                        $permisos[] = $permiso->nombre;
                    }
                }
            }

            return response()->json([
                'success' => true,
                'data' => $permisos
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
}
