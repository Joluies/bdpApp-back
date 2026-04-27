<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tabla para registrar las bonificaciones aplicadas a cada detalle de pedido
     * Permite auditoría y seguimiento de qué bonificaciones se dieron
     */
    public function up(): void
    {
        Schema::create('bonificaciones_aplicadas', function (Blueprint $table) {
            $table->id('idBonificacionAplicada');
            
            // Relación con el detalle del pedido
            $table->unsignedBigInteger('idDetallePedido');
            $table->foreign('idDetallePedido')
                  ->references('id')
                  ->on('pedido_detalles')
                  ->onDelete('cascade');
            
            // Relación con el pedido (para búsquedas rápidas)
            $table->unsignedBigInteger('idPedido');
            $table->foreign('idPedido')
                  ->references('id')
                  ->on('pedidos')
                  ->onDelete('cascade');
            
            // Relación con la regla que generó esta bonificación
            $table->unsignedBigInteger('idRegla')->nullable();
            $table->foreign('idRegla')
                  ->references('idRegla')
                  ->on('reglas_bonificacion')
                  ->onDelete('set null');
            
            // Productos involucrados
            $table->unsignedBigInteger('idProducto');
            $table->foreign('idProducto')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');
            
            // Detalles de la bonificación
            $table->integer('cantidad_comprada')->comment('Cantidad total comprada del producto');
            $table->integer('cantidad_bonificada')->comment('Cantidad bonificada según la regla');
            $table->enum('tipo_bonificacion', [
                'cantidad_escalonada',    // Gaseosa 410ml
                'paquetes_escalonado',    // Gaseosa 2L
                'proporcional',           // Agua
                'precio_descuento'        // Bonificación por descuento
            ]);
            
            // Valores monetarios (si aplica)
            $table->decimal('precio_acordado', 10, 2)->nullable()->comment('Precio acordado para bonificación por descuento');
            $table->decimal('monto_bonificacion', 10, 2)->nullable()->comment('Monto en S/ de la bonificación');
            
            // Estado y auditoría
            $table->boolean('aplicada')->default(true);
            $table->text('observaciones')->nullable();
            $table->string('calculado_por')->nullable()->comment('Usuario o sistema que calculó la bonificación');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Índices
            $table->index('idDetallePedido');
            $table->index('idPedido');
            $table->index('idProducto');
            $table->index('idRegla');
            $table->index('tipo_bonificacion');
            $table->index('aplicada');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bonificaciones_aplicadas');
    }
};
