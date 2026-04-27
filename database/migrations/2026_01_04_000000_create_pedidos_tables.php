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
        // Si la tabla ya existe, la eliminamos para recrearla correctamente
        if (Schema::hasTable('pedidos')) {
            Schema::dropIfExists('pedidos');
        }
        
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            
            // Claves foráneas
            $table->unsignedBigInteger('idCliente');
            $table->foreign('idCliente')
                ->references('idCliente')
                ->on('cliente')
                ->onDelete('cascade');
            
            $table->unsignedBigInteger('idVendedor')->nullable();
            $table->foreign('idVendedor')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
            
            // Datos del pedido
            $table->string('numero_pedido')->unique();
            $table->datetime('fecha_pedido');
            $table->date('fecha_entrega')->nullable();
            
            // Estado del pedido
            $table->enum('estado', [
                'pendiente',
                'confirmado',
                'enviado',
                'entregado',
                'cancelado'
            ])->default('pendiente');
            
            // Montos
            $table->decimal('monto_total', 10, 2)->default(0);
            
            // Observaciones
            $table->text('observaciones')->nullable();
            
            $table->timestamps();
            
            // Índices para búsquedas rápidas
            $table->index('idCliente');
            $table->index('idVendedor');
            $table->index('numero_pedido');
            $table->index('estado');
            $table->index('fecha_pedido');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
