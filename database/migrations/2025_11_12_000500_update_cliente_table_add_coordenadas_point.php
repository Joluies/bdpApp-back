<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cliente', function (Blueprint $table) {
            // Spatial POINT for MySQL; use text fallback for sqlite tests
            $driver = DB::getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $table->point('coordenadas')->nullable();
            } else {
                $table->text('coordenadas')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cliente', function (Blueprint $table) {
            $table->dropColumn('coordenadas');
        });
    }
};