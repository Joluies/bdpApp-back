<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddEscalasToBonificaciones extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            // Agregar columnas solo si no existen
            if (!Schema::hasColumn('bonificaciones', 'escalas_cantidad')) {
                $table->json('escalas_cantidad')->nullable()->after('cantidad_bonificacion')->comment('Escalas de cantidad en formato JSON');
            }
            if (!Schema::hasColumn('bonificaciones', 'productosRequeridos')) {
                $table->json('productosRequeridos')->nullable()->after('idProducto_requerido')->comment('Array de productos requeridos para "Por Cantidad"');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            if (Schema::hasColumn('bonificaciones', 'escalas_cantidad')) {
                $table->dropColumn('escalas_cantidad');
            }
            if (Schema::hasColumn('bonificaciones', 'productosRequeridos')) {
                $table->dropColumn('productosRequeridos');
            }
        });
    }
}
