<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CrearUsuariosPruebaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Crea usuarios de prueba con los nuevos roles
     */
    public function run(): void
    {
        // ==========================================
        // NIVEL 1: GESTIÓN ESTRATÉGICA
        // ==========================================

        // SuperAdmin (Gerencia) - No accesible desde form
        $gerencia = User::firstOrCreate(
            ['username' => 'gerencia_admin'],
            [
                'nombre' => 'Gerencia',
                'apellido' => 'Admin',
                'password' => Hash::make('gerencia@2026'),
                'tipo_usuario' => 'administrativo',
                'activo' => true,
            ]
        );

        // Administrador
        $administrador = User::firstOrCreate(
            ['username' => 'administrador'],
            [
                'nombre' => 'Admin',
                'apellido' => 'Sistema',
                'password' => Hash::make('admin123'),
                'tipo_usuario' => 'administrativo',
                'activo' => true,
            ]
        );

        // ==========================================
        // NIVEL 2: GESTIÓN TÁCTICA
        // ==========================================

        // Jefe de Ventas
        $jefeVentas = User::firstOrCreate(
            ['username' => 'jefe_ventas'],
            [
                'nombre' => 'Roberto',
                'apellido' => 'Gerente Ventas',
                'password' => Hash::make('ventas123'),
                'tipo_usuario' => 'operativo',
                'activo' => true,
            ]
        );

        // Jefe de Despacho
        $jefeDespacho = User::firstOrCreate(
            ['username' => 'jefe_despacho'],
            [
                'nombre' => 'Felipe',
                'apellido' => 'Gerente Despacho',
                'password' => Hash::make('despacho123'),
                'tipo_usuario' => 'operativo',
                'activo' => true,
            ]
        );

        // ==========================================
        // NIVEL 3: EJECUCIÓN OPERATIVA
        // ==========================================

        // Administrador Móvil
        $adminMovil = User::firstOrCreate(
            ['username' => 'admin_movil'],
            [
                'nombre' => 'Miguel',
                'apellido' => 'Admin Campo',
                'password' => Hash::make('admin_movil123'),
                'tipo_usuario' => 'operativo',
                'activo' => true,
            ]
        );

        // Vendedor
        $vendedor = User::firstOrCreate(
            ['username' => 'vendedor'],
            [
                'nombre' => 'Juan',
                'apellido' => 'Vendedor',
                'password' => Hash::make('vendedor123'),
                'tipo_usuario' => 'operativo',
                'activo' => true,
            ]
        );

        // Despacho/Transportista
        $despacho = User::firstOrCreate(
            ['username' => 'despacho'],
            [
                'nombre' => 'Carlos',
                'apellido' => 'Repartidor',
                'password' => Hash::make('despacho123'),
                'tipo_usuario' => 'operativo',
                'activo' => true,
            ]
        );

        // ==========================================
        // ASIGNAR ROLES
        // ==========================================

        // Obtener todos los roles
        $roleGerencia = Role::where('nombre', 'gerencia')->first();
        $roleAdministrador = Role::where('nombre', 'administrador')->first();
        $roleJefeVentas = Role::where('nombre', 'jefe_ventas')->first();
        $roleJefeDespacho = Role::where('nombre', 'jefe_despacho')->first();
        $roleAdminMovil = Role::where('nombre', 'admin_movil')->first();
        $roleVendedor = Role::where('nombre', 'vendedor')->first();
        $roleDespacho = Role::where('nombre', 'despacho')->first();

        // Asignar roles (solo si no los tienen ya)
        if ($roleGerencia && !$gerencia->roles()->where('role_id', $roleGerencia->id)->exists()) {
            $gerencia->roles()->attach($roleGerencia->id);
        }

        if ($roleAdministrador && !$administrador->roles()->where('role_id', $roleAdministrador->id)->exists()) {
            $administrador->roles()->attach($roleAdministrador->id);
        }

        if ($roleJefeVentas && !$jefeVentas->roles()->where('role_id', $roleJefeVentas->id)->exists()) {
            $jefeVentas->roles()->attach($roleJefeVentas->id);
        }

        if ($roleJefeDespacho && !$jefeDespacho->roles()->where('role_id', $roleJefeDespacho->id)->exists()) {
            $jefeDespacho->roles()->attach($roleJefeDespacho->id);
        }

        if ($roleAdminMovil && !$adminMovil->roles()->where('role_id', $roleAdminMovil->id)->exists()) {
            $adminMovil->roles()->attach($roleAdminMovil->id);
        }

        if ($roleVendedor && !$vendedor->roles()->where('role_id', $roleVendedor->id)->exists()) {
            $vendedor->roles()->attach($roleVendedor->id);
        }

        if ($roleDespacho && !$despacho->roles()->where('role_id', $roleDespacho->id)->exists()) {
            $despacho->roles()->attach($roleDespacho->id);
        }

        echo "\n✅ Usuarios de prueba creados exitosamente:\n";
        echo "   ADMINISTRATIVO:\n";
        echo "     - gerencia_admin / gerencia@2026 (SuperAdmin)\n";
        echo "     - administrador / admin123\n";
        echo "   OPERATIVO:\n";
        echo "     - jefe_ventas / ventas123\n";
        echo "     - jefe_despacho / despacho123\n";
        echo "     - admin_movil / admin_movil123\n";
        echo "     - vendedor / vendedor123\n";
        echo "     - despacho / despacho123\n";
    }
}
        
        if ($roleSupervisorReparto && !$supervisorReparto->roles()->where('role_id', $roleSupervisorReparto->id)->exists()) {
            $supervisorReparto->asignarRol($roleSupervisorReparto->id);
        }

        echo "\n✅ Usuarios de prueba creados exitosamente:\n";
        echo "   - admin / admin123 (Admin)\n";
        echo "   - vendedor / vendedor123 (Vendedor)\n";
        echo "   - repartidor / repartidor123 (Repartidor)\n";
        echo "   - supervisor_ventas / supervisor123 (Supervisor Ventas)\n";
        echo "   - supervisor_reparto / supervisor123 (Supervisor Reparto)\n";
    }
}
