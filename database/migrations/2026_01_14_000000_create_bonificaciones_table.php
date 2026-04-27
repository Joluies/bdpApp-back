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
        Schema::create('bonificaciones', function (Blueprint $table) {
            $table->id('idBonificacion');
            $table->string('nombre')->unique();
            $table->text('descripcion')->nullable();
            
            // Tipo de bonificación: cantidad, producto, precio, periodo
            $table->enum('tipo_bonificacion', ['cantidad', 'producto', 'precio', 'periodo'])->default('cantidad');
            
            // Producto que activa la bonificación
            $table->unsignedBigInteger('idProducto_requerido');
            $table->foreign('idProducto_requerido')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');
            
            // Condiciones para activar la bonificación
            $table->integer('cantidad_minima')->nullable()->comment('Cantidad mínima del producto requerido');
            $table->decimal('precio_minimo', 10, 2)->nullable()->comment('Precio mínimo de la compra');
            
            // Producto y cantidad a bonificar
            $table->unsignedBigInteger('idProducto_bonificacion');
            $table->foreign('idProducto_bonificacion')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');
            
            $table->integer('cantidad_bonificacion')->default(1)->comment('Cantidad del producto a bonificar');
            
            // Período de validez
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            
            // Estado
            $table->boolean('activo')->default(true);
            
            // Timestamps
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('tipo_bonificacion');
            $table->index('activo');
            $table->index('fecha_inicio');
            $table->index('fecha_fin');
            $table->index('idProducto_requerido');
            $table->index('idProducto_bonificacion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bonificaciones');
    }
};
