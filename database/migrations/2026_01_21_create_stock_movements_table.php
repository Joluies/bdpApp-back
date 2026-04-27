<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->comment('ID del producto');
            $table->enum('type', ['entrada', 'venta', 'ajuste', 'devolucion'])->comment('Tipo de movimiento');
            $table->integer('quantity')->comment('Cantidad movida');
            $table->integer('previous_stock')->comment('Stock anterior');
            $table->integer('new_stock')->comment('Stock nuevo');
            $table->text('description')->nullable()->comment('Descripción del movimiento');
            $table->unsignedBigInteger('pedido_id')->nullable()->comment('ID del pedido si es una venta');
            $table->unsignedBigInteger('user_id')->nullable()->comment('Usuario que registró el movimiento');
            $table->timestamps();

            // Relaciones
            $table->foreign('product_id')->references('idProducto')->on('products')->onDelete('cascade');
            $table->foreign('pedido_id')->references('id')->on('pedidos')->onDelete('set null');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            // Índices para búsqueda rápida
            $table->index('product_id');
            $table->index('type');
            $table->index('created_at');
            $table->index('pedido_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
