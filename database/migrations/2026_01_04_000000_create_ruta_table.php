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
        Schema::create('ruta', function (Blueprint $table) {
            $table->id('idRuta');
            $table->string('nombre')->unique();
            $table->text('descripcion')->nullable();
            
            // Relaciones
            $table->foreignId('idVendedor')
                ->nullable()
                ->constrained('users', 'id')
                ->onDelete('set null');
            
            $table->foreignId('idDespacho')
                ->nullable()
                ->constrained('users', 'id')
                ->onDelete('set null');
            
            // Estados: Activa, Completada, Cancelada
            $table->enum('estado', ['Activa', 'Completada', 'Cancelada'])->default('Activa');
            
            // Prioridad: Baja, Media, Alta
            $table->enum('prioridad', ['Baja', 'Media', 'Alta'])->default('Media');
            
            // Fecha programada para ejecutar la ruta
            $table->dateTime('fecha_programada')->nullable();
            
            // Total de clientes en la ruta
            $table->integer('total_clientes')->default(0);
            
            $table->timestamps();
            
            // Índices
            $table->index('idVendedor');
            $table->index('idDespacho');
            $table->index('estado');
            $table->index('fecha_programada');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruta');
    }
};
