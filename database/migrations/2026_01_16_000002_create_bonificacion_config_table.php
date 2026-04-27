<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tabla de configuración para bonificaciones por precio/descuento
     * Almacena los montos de bonificación basados en precio acordado
     */
    public function up(): void
    {
        Schema::create('bonificacion_precio_config', function (Blueprint $table) {
            $table->id('idConfigPrecio');
            
            // Producto al que aplica
            $table->unsignedBigInteger('idProducto');
            $table->foreign('idProducto')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');
            
            // Precio base de referencia
            $table->decimal('precio_base', 10, 2)->comment('Precio base para calcular descuento (ej: 10.50)');
            
            // Precio acordado por cliente
            $table->decimal('precio_acordado', 10, 2)->comment('Precio especial acordado');
            
            // Bonificación configurada
            $table->decimal('monto_bonificacion', 10, 2)->comment('Monto en S/ de bonificación');
            $table->integer('paquetes_bonificacion')->comment('Cantidad de paquetes de bonificación');
            
            // Cantidad mínima de paquetes para aplicar esta bonificación
            $table->integer('cantidad_minima_paquetes')->default(100)->comment('Mínimo de paquetes para aplicar (ej: 100)');
            
            // Validez
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('idProducto');
            $table->index('precio_acordado');
            $table->index('activo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bonificacion_precio_config');
    }
};
