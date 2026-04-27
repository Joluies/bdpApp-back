<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * IMPORTANTE: Esta migración elimina las columnas redundantes de stock
     * Solo se mantiene 'current_stock' como fuente única de verdad
     */
    public function up(): void
    {
        // Verificar si las columnas existen antes de intentar eliminarlas
        $columns = Schema::getColumnListing('products');
        
        // PASO 1: Si existe stockTotal, migrar datos a current_stock
        if (in_array('stockTotal', $columns)) {
            DB::statement('
                UPDATE products 
                SET current_stock = COALESCE(stockTotal, 0) 
                WHERE current_stock IS NULL OR current_stock = 0
            ');
        }

        // PASO 2: Eliminar las columnas redundantes solo si existen
        Schema::table('products', function (Blueprint $table) use ($columns) {
            if (in_array('stockPaquete', $columns)) {
                $table->dropColumn('stockPaquete');
            }
            if (in_array('stockUnid', $columns)) {
                $table->dropColumn('stockUnid');
            }
            if (in_array('stockTotal', $columns)) {
                $table->dropColumn('stockTotal');
            }
        });
    }

    /**
     * Reverse the migrations.
     * 
     * NOTA: El rollback recreará las columnas pero NO recuperará los datos
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->integer('stockPaquete')->default(0)->after('precioMayorista');
            $table->integer('stockUnid')->default(0)->after('stockPaquete');
            $table->integer('stockTotal')->default(0)->after('stockUnid');
        });
    }
};
