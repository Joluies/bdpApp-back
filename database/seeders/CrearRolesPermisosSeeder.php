<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permiso;
use Illuminate\Database\Seeder;

class CrearRolesPermisosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ==========================================
        // 1. CREAR PERMISOS
        // ==========================================
        
        // Permisos de Usuarios
        $permiso_ver_usuarios = Permiso::firstOrCreate(
            ['nombre' => 'ver_usuarios'],
            ['descripcion' => 'Ver lista de usuarios']
        );
        
        $permiso_crear_usuario = Permiso::firstOrCreate(
            ['nombre' => 'crear_usuario'],
            ['descripcion' => 'Crear nuevo usuario']
        );
        
        $permiso_editar_usuario = Permiso::firstOrCreate(
            ['nombre' => 'editar_usuario'],
            ['descripcion' => 'Editar información de usuario']
        );
        
        $permiso_eliminar_usuario = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_usuario'],
            ['descripcion' => 'Eliminar usuario']
        );
        
        $permiso_asignar_roles = Permiso::firstOrCreate(
            ['nombre' => 'asignar_roles'],
            ['descripcion' => 'Asignar roles a usuarios']
        );

        // Permisos de Productos
        $permiso_ver_productos = Permiso::firstOrCreate(
            ['nombre' => 'ver_productos'],
            ['descripcion' => 'Ver lista de productos']
        );
        
        $permiso_crear_producto = Permiso::firstOrCreate(
            ['nombre' => 'crear_producto'],
            ['descripcion' => 'Crear nuevo producto']
        );
        
        $permiso_editar_producto = Permiso::firstOrCreate(
            ['nombre' => 'editar_producto'],
            ['descripcion' => 'Editar información de producto']
        );
        
        $permiso_eliminar_producto = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_producto'],
            ['descripcion' => 'Eliminar producto']
        );

        // Permisos de Clientes
        $permiso_ver_clientes = Permiso::firstOrCreate(
            ['nombre' => 'ver_clientes'],
            ['descripcion' => 'Ver lista de clientes']
        );
        
        $permiso_crear_cliente = Permiso::firstOrCreate(
            ['nombre' => 'crear_cliente'],
            ['descripcion' => 'Crear nuevo cliente']
        );
        
        $permiso_editar_cliente = Permiso::firstOrCreate(
            ['nombre' => 'editar_cliente'],
            ['descripcion' => 'Editar información de cliente']
        );
        
        $permiso_eliminar_cliente = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_cliente'],
            ['descripcion' => 'Eliminar cliente']
        );

        // Permisos de Ventas
        $permiso_ver_ventas = Permiso::firstOrCreate(
            ['nombre' => 'ver_ventas'],
            ['descripcion' => 'Ver lista de ventas']
        );
        
        $permiso_crear_venta = Permiso::firstOrCreate(
            ['nombre' => 'crear_venta'],
            ['descripcion' => 'Crear nueva venta']
        );
        
        $permiso_editar_venta = Permiso::firstOrCreate(
            ['nombre' => 'editar_venta'],
            ['descripcion' => 'Editar información de venta']
        );
        
        $permiso_eliminar_venta = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_venta'],
            ['descripcion' => 'Eliminar venta']
        );

        // Permisos de Pedidos
        $permiso_ver_pedidos = Permiso::firstOrCreate(
            ['nombre' => 'ver_pedidos'],
            ['descripcion' => 'Ver lista de pedidos']
        );
        
        $permiso_crear_pedido = Permiso::firstOrCreate(
            ['nombre' => 'crear_pedido'],
            ['descripcion' => 'Crear nuevo pedido']
        );
        
        $permiso_editar_pedido = Permiso::firstOrCreate(
            ['nombre' => 'editar_pedido'],
            ['descripcion' => 'Editar información de pedido']
        );
        
        $permiso_eliminar_pedido = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_pedido'],
            ['descripcion' => 'Eliminar pedido']
        );

        // Permisos de Despacho/Reparto
        $permiso_ver_despacho = Permiso::firstOrCreate(
            ['nombre' => 'ver_despacho'],
            ['descripcion' => 'Ver lista de despachos']
        );
        
        $permiso_crear_despacho = Permiso::firstOrCreate(
            ['nombre' => 'crear_despacho'],
            ['descripcion' => 'Crear nuevo despacho']
        );
        
        $permiso_editar_despacho = Permiso::firstOrCreate(
            ['nombre' => 'editar_despacho'],
            ['descripcion' => 'Editar información de despacho']
        );
        
        $permiso_eliminar_despacho = Permiso::firstOrCreate(
            ['nombre' => 'eliminar_despacho'],
            ['descripcion' => 'Eliminar despacho']
        );

        // ==========================================
        // 2. CREAR ROLES (NIVEL 1: GESTIÓN ESTRATÉGICA)
        // ==========================================

        // ROL: GERENCIA (SuperAdmin) - No se muestra en form, solo se crea en código
        $roleGerencia = Role::firstOrCreate(
            ['nombre' => 'gerencia'],
            [
                'descripcion' => 'Gerencia - Acceso total al sistema (SuperAdmin)',
                'tipo_usuario' => 'administrativo'
            ]
        );

        // ROL: ADMINISTRADOR - Alto nivel, gestión día a día
        $roleAdministrador = Role::firstOrCreate(
            ['nombre' => 'administrador'],
            [
                'descripcion' => 'Administrador - Gestión operativa sin acceso a logs de otros usuarios',
                'tipo_usuario' => 'administrativo'
            ]
        );

        // ==========================================
        // 3. CREAR ROLES (NIVEL 2: GESTIÓN TÁCTICA)
        // ==========================================

        // ROL: JEFE DE VENTAS - Control sobre ciclo comercial
        $roleJefeVentas = Role::firstOrCreate(
            ['nombre' => 'jefe_ventas'],
            [
                'descripcion' => 'Jefe de Ventas - Gestión de clientes, productos, pedidos y ventas',
                'tipo_usuario' => 'operativo'
            ]
        );

        // ROL: JEFE DE DESPACHO - Control sobre logística
        $roleJefeDespacho = Role::firstOrCreate(
            ['nombre' => 'jefe_despacho'],
            [
                'descripcion' => 'Jefe de Despacho - Gestión de rutas, pedidos y entregas',
                'tipo_usuario' => 'operativo'
            ]
        );

        // ==========================================
        // 4. CREAR ROLES (NIVEL 3: EJECUCIÓN OPERATIVA)
        // ==========================================

        // ROL: ADMINISTRADOR MÓVIL - Visión general de campo
        $roleAdminMovil = Role::firstOrCreate(
            ['nombre' => 'admin_movil'],
            [
                'descripcion' => 'Administrador Móvil - Visión general en campo para resolver problemas',
                'tipo_usuario' => 'operativo'
            ]
        );

        // ROL: VENDEDOR - Registro y consulta de ventas
        $roleVendedor = Role::firstOrCreate(
            ['nombre' => 'vendedor'],
            [
                'descripcion' => 'Vendedor - Registro y consulta de ventas propias o del sector',
                'tipo_usuario' => 'operativo'
            ]
        );

        // ROL: DESPACHO/TRANSPORTISTA - Gestión de entregas
        $roleDespacho = Role::firstOrCreate(
            ['nombre' => 'despacho'],
            [
                'descripcion' => 'Despacho/Transportista - Gestión de entregas y cambio de estados',
                'tipo_usuario' => 'operativo'
            ]
        );

        // ==========================================
        // 5. ASIGNAR PERMISOS A ROLES
        // ==========================================

        // GERENCIA (SuperAdmin): acceso total a TODO
        $roleGerencia->permisos()->syncWithoutDetaching([
            $permiso_ver_usuarios->id,
            $permiso_crear_usuario->id,
            $permiso_editar_usuario->id,
            $permiso_eliminar_usuario->id,
            $permiso_asignar_roles->id,
            $permiso_ver_productos->id,
            $permiso_crear_producto->id,
            $permiso_editar_producto->id,
            $permiso_eliminar_producto->id,
            $permiso_ver_clientes->id,
            $permiso_crear_cliente->id,
            $permiso_editar_cliente->id,
            $permiso_eliminar_cliente->id,
            $permiso_ver_ventas->id,
            $permiso_crear_venta->id,
            $permiso_editar_venta->id,
            $permiso_eliminar_venta->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_pedido->id,
            $permiso_editar_pedido->id,
            $permiso_eliminar_pedido->id,
            $permiso_ver_despacho->id,
            $permiso_crear_despacho->id,
            $permiso_editar_despacho->id,
            $permiso_eliminar_despacho->id,
        ]);

        // ADMINISTRADOR: acceso a casi todo excepto logs de otros usuarios (restricción)
        $roleAdministrador->permisos()->syncWithoutDetaching([
            $permiso_ver_usuarios->id,
            $permiso_crear_usuario->id,
            $permiso_editar_usuario->id,
            $permiso_asignar_roles->id,
            $permiso_ver_productos->id,
            $permiso_crear_producto->id,
            $permiso_editar_producto->id,
            $permiso_eliminar_producto->id,
            $permiso_ver_clientes->id,
            $permiso_crear_cliente->id,
            $permiso_editar_cliente->id,
            $permiso_eliminar_cliente->id,
            $permiso_ver_ventas->id,
            $permiso_crear_venta->id,
            $permiso_editar_venta->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_pedido->id,
            $permiso_editar_pedido->id,
            $permiso_ver_despacho->id,
            $permiso_crear_despacho->id,
            $permiso_editar_despacho->id,
        ]);

        // JEFE DE VENTAS: Control sobre ciclo comercial (Clientes, Productos, Pedidos, Ventas)
        $roleJefeVentas->permisos()->syncWithoutDetaching([
            $permiso_ver_usuarios->id,
            $permiso_ver_productos->id,
            $permiso_crear_producto->id,
            $permiso_editar_producto->id,
            $permiso_ver_clientes->id,
            $permiso_crear_cliente->id,
            $permiso_editar_cliente->id,
            $permiso_ver_ventas->id,
            $permiso_crear_venta->id,
            $permiso_editar_venta->id,
            $permiso_eliminar_venta->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_pedido->id,
            $permiso_editar_pedido->id,
        ]);

        // JEFE DE DESPACHO: Control sobre logística (Rutas, Pedidos, Entregas)
        $roleJefeDespacho->permisos()->syncWithoutDetaching([
            $permiso_ver_usuarios->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_pedido->id,
            $permiso_editar_pedido->id,
            $permiso_ver_despacho->id,
            $permiso_crear_despacho->id,
            $permiso_editar_despacho->id,
            $permiso_eliminar_despacho->id,
        ]);

        // ADMINISTRADOR MÓVIL: Visión general de campo
        $roleAdminMovil->permisos()->syncWithoutDetaching([
            $permiso_ver_productos->id,
            $permiso_ver_clientes->id,
            $permiso_ver_ventas->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_venta->id,
            $permiso_ver_despacho->id,
            $permiso_crear_despacho->id,
            $permiso_editar_despacho->id,
        ]);

        // VENDEDOR: Registro y consulta de ventas propias
        $roleVendedor->permisos()->syncWithoutDetaching([
            $permiso_ver_productos->id,
            $permiso_ver_clientes->id,
            $permiso_ver_ventas->id,
            $permiso_crear_venta->id,
            $permiso_editar_venta->id,
            $permiso_ver_pedidos->id,
            $permiso_crear_pedido->id,
            $permiso_editar_pedido->id,
        ]);

        // DESPACHO/TRANSPORTISTA: Gestión de entregas
        $roleDespacho->permisos()->syncWithoutDetaching([
            $permiso_ver_pedidos->id,
            $permiso_editar_pedido->id,
            $permiso_ver_despacho->id,
            $permiso_crear_despacho->id,
            $permiso_editar_despacho->id,
        ]);

        echo "\n✅ Roles y Permisos creados exitosamente:\n";
        echo "   ADMINISTRATIVO: Gerencia (SuperAdmin), Administrador\n";
        echo "   OPERATIVO: Jefe de Ventas, Jefe de Despacho, Admin Móvil, Vendedor, Despacho/Transportista\n";
        echo "   Permisos: 25 permisos totales asignados\n";
    }
}
