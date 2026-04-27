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
        // Actualizar tabla users con campos adicionales
        Schema::table('users', function (Blueprint $table) {
            $table->string('nombre')->after('name')->nullable();
            $table->string('apellido')->after('nombre')->nullable();
            $table->string('username')->after('apellido')->unique()->nullable();
            $table->enum('tipo_usuario', ['administrativo', 'operativo'])->after('password')->default('operativo');
            $table->boolean('activo')->after('tipo_usuario')->default(true);
            $table->timestamp('ultimo_acceso')->after('activo')->nullable();

            // Eliminar columnas innecesarias
            $table->dropColumn('name');
            $table->dropUnique(['email']);
            $table->dropColumn('email');
            $table->dropColumn('remember_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Verificar y eliminar columnas si existen
            if (Schema::hasColumn('users', 'nombre')) {
                $table->dropColumn('nombre');
            }
            if (Schema::hasColumn('users', 'apellido')) {
                $table->dropColumn('apellido');
            }
            if (Schema::hasColumn('users', 'username')) {
                $table->dropColumn('username');
            }
            if (Schema::hasColumn('users', 'tipo_usuario')) {
                $table->dropColumn('tipo_usuario');
            }
            if (Schema::hasColumn('users', 'activo')) {
                $table->dropColumn('activo');
            }
            if (Schema::hasColumn('users', 'ultimo_acceso')) {
                $table->dropColumn('ultimo_acceso');
            }
        });
    }
};
