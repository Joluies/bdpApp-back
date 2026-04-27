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
        Schema::create('ruta_cliente', function (Blueprint $table) {
            $table->id();
            
            // Claves foráneas
            $table->foreignId('idRuta')
                ->constrained('ruta', 'idRuta')
                ->onDelete('cascade');
            
            $table->foreignId('idCliente')
                ->constrained('cliente', 'idCliente')
                ->onDelete('cascade');
            
            // Orden en que se visita el cliente dentro de la ruta
            $table->integer('orden')->default(0);
            
            // Tiempo estimado en minutos para visitar este cliente
            $table->integer('tiempo_estimado')->nullable();
            
            $table->timestamps();
            
            // Asegurar que no haya duplicados
            $table->unique(['idRuta', 'idCliente']);
            
            // Índices para búsquedas rápidas
            $table->index('idRuta');
            $table->index('idCliente');
            $table->index('orden');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ruta_cliente');
    }
};
