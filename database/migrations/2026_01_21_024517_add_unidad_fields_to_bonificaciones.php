<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            // Agregar campos de unidad si no existen
            if (!Schema::hasColumn('bonificaciones', 'unidad')) {
                $table->string('unidad')->default('unidades')->after('cantidad_bonificacion');
            }
            if (!Schema::hasColumn('bonificaciones', 'unidad_minima')) {
                $table->string('unidad_minima')->default('unidades')->nullable()->after('cantidad_minima');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            if (Schema::hasColumn('bonificaciones', 'unidad')) {
                $table->dropColumn('unidad');
            }
            if (Schema::hasColumn('bonificaciones', 'unidad_minima')) {
                $table->dropColumn('unidad_minima');
            }
        });
    }
};
