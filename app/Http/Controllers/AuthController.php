<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login - Autenticar usuario
     */
    public function login(Request $request): JsonResponse
    {
        try {
            // Validar entrada
            $validated = $request->validate([
                'username' => 'required|string',
                'password' => 'required|string|min:6',
            ]);

            // Buscar usuario por username con relaciones
            $user = User::with('roles.permisos')
                ->where('username', $validated['username'])
                ->first();

            // Validar que el usuario existe
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario no encontrado',
                ], 401);
            }

            // Validar que el usuario está activo
            if (!$user->activo) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario inactivo. Contacte al administrador.',
                ], 401);
            }

            // Validar contraseña
            if (!Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Contraseña incorrecta',
                ], 401);
            }

            // Generar token simple (en producción usar JWT)
            $token = \Illuminate\Support\Str::random(80);
            
            // Actualizar último acceso
            $user->update(['ultimo_acceso' => now()]);

            // Obtener permisos del usuario (de manera segura)
            $permisos = [];
            try {
                $permisos = $user->obtenerPermisos();
            } catch (\Exception $e) {
                // Si hay error al obtener permisos, continuar con array vacío
                \Log::warning('Error al obtener permisos del usuario: ' . $e->getMessage());
                $permisos = [];
            }

            // Respuesta exitosa
            return response()->json([
                'success' => true,
                'message' => 'Autenticación exitosa',
                'data' => [
                    'token' => $token,
                    'usuario' => [
                        'id' => $user->id,
                        'nombre' => $user->nombre,
                        'apellido' => $user->apellido,
                        'username' => $user->username,
                        'email' => $user->email ?? null,
                        'tipo_usuario' => $user->tipo_usuario,
                        'activo' => $user->activo,
                        'roles' => $user->roles ?? [],
                        'permisos' => $permisos,
                    ],
                ],
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validación fallida',
                'messages' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error en AuthController::login: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => 'Error en autenticación',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Logout - Cerrar sesión
     */
    public function logout(Request $request): JsonResponse
    {
        try {
            // En una implementación simple, no hay mucho que hacer
            // En producción con JWT, invalidar el token

            return response()->json([
                'success' => true,
                'message' => 'Sesión cerrada correctamente',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al cerrar sesión',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Obtener usuario autenticado
     */
    public function me(Request $request): JsonResponse
    {
        try {
            // En producción, obtener del token JWT
            // Por ahora, retornar error si no hay autenticación

            return response()->json([
                'success' => false,
                'error' => 'No autenticado',
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validar token (para verificar sesión en frontend)
     */
    public function validateToken(Request $request): JsonResponse
    {
        try {
            $token = $request->header('Authorization');

            if (!$token) {
                return response()->json([
                    'success' => false,
                    'error' => 'Token no proporcionado',
                ], 401);
            }

            // Validación simple - en producción usar JWT
            // Por ahora solo validar que el token no esté vacío
            if (strlen($token) < 10) {
                return response()->json([
                    'success' => false,
                    'error' => 'Token inválido',
                ], 401);
            }

            return response()->json([
                'success' => true,
                'message' => 'Token válido',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error validando token',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cambiar contraseña
     */
    public function changePassword(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'username' => 'required|string',
                'password_actual' => 'required|string|min:6',
                'password_nueva' => 'required|string|min:6|different:password_actual',
                'password_confirmar' => 'required|string|same:password_nueva',
            ]);

            // Buscar usuario
            $user = User::where('username', $validated['username'])->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'error' => 'Usuario no encontrado',
                ], 404);
            }

            // Validar contraseña actual
            if (!Hash::check($validated['password_actual'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Contraseña actual incorrecta',
                ], 401);
            }

            // Actualizar contraseña
            $user->update([
                'password' => Hash::make($validated['password_nueva']),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada correctamente',
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'Validación fallida',
                'messages' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error cambiando contraseña',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
