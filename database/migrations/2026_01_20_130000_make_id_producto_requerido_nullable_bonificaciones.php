<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class MakeIdProductoRequeridoNullableBonificaciones extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            // Hacer que idProducto_requerido sea nullable
            $table->unsignedBigInteger('idProducto_requerido')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('bonificaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('idProducto_requerido')->nullable(false)->change();
        });
    }
}
