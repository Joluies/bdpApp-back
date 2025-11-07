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
        Schema::table('cliente', function (Blueprint $table) {
            // Hacer ruc y razon_social nullable
            $table->string('ruc', 11)->nullable()->change();
            $table->string('razon_social', 200)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cliente', function (Blueprint $table) {
            // Revertir los cambios
            $table->string('ruc', 11)->nullable(false)->change();
            $table->string('razon_social', 200)->nullable(false)->change();
        });
    }
};
