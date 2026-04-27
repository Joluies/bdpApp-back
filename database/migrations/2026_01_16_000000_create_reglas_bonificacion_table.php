<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tabla para almacenar reglas de bonificación escalonadas
     * Soporta diferentes tipos de bonificación:
     * - Gaseosa 410ml: cantidad escalonada
     * - Gaseosa 2L: por paquetes
     * - Agua: proporcional
     * - Precio: descuento por precio acordado
     */
    public function up(): void
    {
        Schema::create('reglas_bonificacion', function (Blueprint $table) {
            $table->id('idRegla');
            
            // Producto al que se aplica la regla
            $table->unsignedBigInteger('idProducto');
            $table->foreign('idProducto')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');
            
            // Tipo de regla
            $table->enum('tipo_regla', [
                'cantidad_escalonada',    // Gaseosa 410ml
                'paquetes_escalonado',    // Gaseosa 2L
                'proporcional',           // Agua
                'precio_descuento'        // Bonificación por descuento de precio
            ]);
            
            // Rango mínimo y máximo para la regla
            $table->integer('valor_minimo')->comment('Cantidad mínima o precio mínimo');
            $table->integer('valor_maximo')->nullable()->comment('Cantidad máxima (NULL si es ilimitado)');
            
            // Bonificación a otorgar
            $table->integer('bonificacion')->comment('Cantidad de unidades/paquetes a bonificar');
            
            // Información adicional según tipo de regla
            $table->string('unidad')->nullable()->comment('Unidad de medida: unidades, paquetes, botellas, S/');
            
            // Validez
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('idProducto');
            $table->index('tipo_regla');
            $table->index('activo');
            $table->index(['valor_minimo', 'valor_maximo']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reglas_bonificacion');
    }
};
