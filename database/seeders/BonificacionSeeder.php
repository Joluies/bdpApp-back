<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Product;
use Carbon\Carbon;

class BonificacionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ahora = Carbon::now();
        $finAño = Carbon::now()->addYear();
        
        // Obtener productos reales de la BD - primero validar que existan
        // Buscar por nombre como alternativa
        $gaseosa410 = Product::find(5) ?? Product::where('nombre', 'like', '%GUARANÁ%')->first() ?? Product::where('nombre', 'like', '%410%')->first();
        
        $gaseosa2L = Product::find(15) ?? Product::where('nombre', 'like', '%ICE KOLA%')->first() ?? Product::where('nombre', 'like', '%2 litros%')->first() ?? Product::where('nombre', 'like', '%2L%')->first();
        
        $agua = Product::find(6) ?? Product::where('nombre', 'like', '%AGUA SIN GAS%')->first();
        
        // Validar que los productos existen
        if (!$gaseosa410) {
            $this->command->warn('⚠️  Producto (BDP GUARANÁ 410ml) no encontrado. Se omitirán sus reglas.');
        } else {
            $this->command->info('✅ Producto encontrado: ' . $gaseosa410->nombre . ' (ID: ' . $gaseosa410->idProducto . ')');
        }
        
        if (!$gaseosa2L) {
            $this->command->warn('⚠️  Producto (BDP ICE KOLA 2L) no encontrado. Se omitirán sus reglas.');
        } else {
            $this->command->info('✅ Producto encontrado: ' . $gaseosa2L->nombre . ' (ID: ' . $gaseosa2L->idProducto . ')');
        }
        
        if (!$agua) {
            $this->command->warn('⚠️  Producto (AGUA SIN GAS ICE) no encontrado. Se omitirán sus reglas.');
        } else {
            $this->command->info('✅ Producto encontrado: ' . $agua->nombre . ' (ID: ' . $agua->idProducto . ')');
        }
        
        // Validar que al menos un producto existe
        if (!$gaseosa410 && !$gaseosa2L && !$agua) {
            $this->command->warn('❌ No se encontraron productos válidos. Mostrando productos disponibles:');
            $productos = Product::limit(10)->get();
            foreach ($productos as $producto) {
                $this->command->info('  - ID: ' . $producto->idProducto . ' | Nombre: ' . $producto->nombre);
            }
            $this->command->warn('❌ Seeding de bonificaciones cancelado. Por favor, crea los productos primero o ajusta los IDs.');
            return;
        }
        
        // ===== REGLAS PARA GASEOSA 410ML =====
        // Sistema escalonado: < 30 = 0, 30-49 = 1, 50-79 = 2, ... hasta 250 = 10
        // Se repite cada 250 unidades, desde 100 también usa la última bonificación
        
        $reglasGaseosa410 = [
            ['min' => 0, 'max' => 29, 'bonificacion' => 0],
            ['min' => 30, 'max' => 49, 'bonificacion' => 1],
            ['min' => 50, 'max' => 79, 'bonificacion' => 2],
            ['min' => 80, 'max' => 99, 'bonificacion' => 3],
            ['min' => 100, 'max' => 129, 'bonificacion' => 4],
            ['min' => 130, 'max' => 149, 'bonificacion' => 5],
            ['min' => 150, 'max' => 179, 'bonificacion' => 6],
            ['min' => 180, 'max' => 199, 'bonificacion' => 7],
            ['min' => 200, 'max' => 229, 'bonificacion' => 8],
            ['min' => 230, 'max' => 249, 'bonificacion' => 9],
            ['min' => 250, 'max' => 279, 'bonificacion' => 10],
            ['min' => 280, 'max' => 309, 'bonificacion' => 1],
            ['min' => 310, 'max' => 339, 'bonificacion' => 2],
            ['min' => 340, 'max' => 369, 'bonificacion' => 3],
            ['min' => 370, 'max' => 399, 'bonificacion' => 4],
            ['min' => 400, 'max' => 429, 'bonificacion' => 5],
            ['min' => 430, 'max' => 459, 'bonificacion' => 6],
            ['min' => 460, 'max' => 489, 'bonificacion' => 7],
            ['min' => 490, 'max' => 519, 'bonificacion' => 8],
            ['min' => 520, 'max' => 549, 'bonificacion' => 9],
            ['min' => 550, 'max' => null, 'bonificacion' => 10], // Sin máximo desde 550
        ];
        
        // Insertar reglas de Gaseosa 410ml
        if ($gaseosa410) {
            $this->command->info('📝 Insertando reglas para Gaseosa 410ml...');
            foreach ($reglasGaseosa410 as $regla) {
                DB::table('reglas_bonificacion')->insert([
                    'idProducto' => $gaseosa410->idProducto,
                    'tipo_regla' => 'cantidad_escalonada',
                    'valor_minimo' => $regla['min'],
                    'valor_maximo' => $regla['max'],
                    'bonificacion' => $regla['bonificacion'],
                    'unidad' => 'unidades',
                    'fecha_inicio' => $ahora,
                    'fecha_fin' => $finAño,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            $this->command->info('✅ ' . count($reglasGaseosa410) . ' reglas de Gaseosa 410ml insertadas.');
        }
        
        // ===== REGLAS PARA GASEOSA 2 LITROS =====
        // Por paquetes: 3=1, 5=2, 6=2, 8=3, 10=4, 13=5, 15=6
        
        $reglasGaseosa2L = [
            ['min' => 0, 'max' => 2, 'bonificacion' => 0],
            ['min' => 3, 'max' => 4, 'bonificacion' => 1],
            ['min' => 5, 'max' => 7, 'bonificacion' => 2],
            ['min' => 8, 'max' => 9, 'bonificacion' => 3],
            ['min' => 10, 'max' => 12, 'bonificacion' => 4],
            ['min' => 13, 'max' => 14, 'bonificacion' => 5],
            ['min' => 15, 'max' => null, 'bonificacion' => 6],
        ];
        
        // Insertar reglas de Gaseosa 2L
        if ($gaseosa2L) {
            $this->command->info('📝 Insertando reglas para Gaseosa 2L...');
            foreach ($reglasGaseosa2L as $regla) {
                DB::table('reglas_bonificacion')->insert([
                    'idProducto' => $gaseosa2L->idProducto,
                    'tipo_regla' => 'paquetes_escalonado',
                    'valor_minimo' => $regla['min'],
                    'valor_maximo' => $regla['max'],
                    'bonificacion' => $regla['bonificacion'],
                    'unidad' => 'paquetes',
                    'fecha_inicio' => $ahora,
                    'fecha_fin' => $finAño,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            $this->command->info('✅ ' . count($reglasGaseosa2L) . ' reglas de Gaseosa 2L insertadas.');
        }
        
        // ===== REGLAS PARA AGUA =====
        // Proporcional: 1=1, 5=5, 12=12, 30=30
        
        $reglasAgua = [
            ['min' => 1, 'max' => 1, 'bonificacion' => 1],
            ['min' => 2, 'max' => 4, 'bonificacion' => 1],
            ['min' => 5, 'max' => 11, 'bonificacion' => 5],
            ['min' => 12, 'max' => 29, 'bonificacion' => 12],
            ['min' => 30, 'max' => null, 'bonificacion' => 30],
        ];
        
        // Insertar reglas de Agua
        if ($agua) {
            $this->command->info('📝 Insertando reglas para Agua...');
            foreach ($reglasAgua as $regla) {
                DB::table('reglas_bonificacion')->insert([
                    'idProducto' => $agua->idProducto,
                    'tipo_regla' => 'proporcional',
                    'valor_minimo' => $regla['min'],
                    'valor_maximo' => $regla['max'],
                    'bonificacion' => $regla['bonificacion'],
                    'unidad' => 'botellas',
                    'fecha_inicio' => $ahora,
                    'fecha_fin' => $finAño,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            $this->command->info('✅ ' . count($reglasAgua) . ' reglas de Agua insertadas.');
        }
        
        // ===== CONFIGURACIÓN DE BONIFICACIÓN POR DESCUENTO DE PRECIO =====
        // Base 1000 paquetes, desde 100 paquetes se aplica
        // Precio base: S/ 10.50
        
        $configPrecio = [
            ['precio' => 10.00, 'monto' => 500, 'paquetes' => 46],
            ['precio' => 9.90, 'monto' => 600, 'paquetes' => 56],
            ['precio' => 9.80, 'monto' => 700, 'paquetes' => 66],
            ['precio' => 9.70, 'monto' => 800, 'paquetes' => 76],
            ['precio' => 9.60, 'monto' => 900, 'paquetes' => 86],
            ['precio' => 9.50, 'monto' => 1000, 'paquetes' => 96],
        ];
        
        // Insertar configuraciones para Gaseosa 2L
        if ($gaseosa2L) {
            $this->command->info('📝 Insertando configuraciones de precio para Gaseosa 2L...');
            foreach ($configPrecio as $config) {
                DB::table('bonificacion_precio_config')->insert([
                    'idProducto' => $gaseosa2L->idProducto,
                    'precio_base' => 10.50,
                    'precio_acordado' => $config['precio'],
                    'monto_bonificacion' => $config['monto'],
                    'paquetes_bonificacion' => $config['paquetes'],
                    'cantidad_minima_paquetes' => 100,
                    'fecha_inicio' => $ahora,
                    'fecha_fin' => $finAño,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            $this->command->info('✅ ' . count($configPrecio) . ' configuraciones de precio para Gaseosa 2L insertadas.');
        }
        
        // Insertar configuraciones para Gaseosa 410ml
        if ($gaseosa410) {
            $this->command->info('📝 Insertando configuraciones de precio para Gaseosa 410ml...');
            foreach ($configPrecio as $config) {
                DB::table('bonificacion_precio_config')->insert([
                    'idProducto' => $gaseosa410->idProducto,
                    'precio_base' => 10.50,
                    'precio_acordado' => $config['precio'],
                    'monto_bonificacion' => $config['monto'],
                    'paquetes_bonificacion' => $config['paquetes'],
                    'cantidad_minima_paquetes' => 100,
                    'fecha_inicio' => $ahora,
                    'fecha_fin' => $finAño,
                    'activo' => true,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }
            $this->command->info('✅ ' . count($configPrecio) . ' configuraciones de precio para Gaseosa 410ml insertadas.');
        }
        
        $this->command->info('✅ ¡Seeding de bonificaciones completado exitosamente!');
    }
}
