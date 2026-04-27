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
        // Crear tabla inventory para separar el stock de products
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id')->unique();
            $table->integer('current_stock')->default(0);
            $table->timestamps();

            // Foreign key a products
            $table->foreign('product_id')
                  ->references('idProducto')
                  ->on('products')
                  ->onDelete('cascade');

            // Índice para búsquedas rápidas
            $table->index(['product_id', 'current_stock']);
        });

        // Migrar datos existentes de products a inventory
        DB::statement('
            INSERT INTO inventory (product_id, current_stock, created_at, updated_at)
            SELECT idProducto, COALESCE(current_stock, 0), created_at, updated_at
            FROM products
        ');

        // IMPORTANTE: No eliminamos current_stock de products todavía por seguridad
        // Primero verificamos que todo funcione correctamente
        // Luego ejecutaremos: ALTER TABLE products DROP COLUMN current_stock;
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restaurar current_stock en products antes de borrar inventory
        DB::statement('
            UPDATE products p
            INNER JOIN inventory i ON p.idProducto = i.product_id
            SET p.current_stock = i.current_stock
        ');

        Schema::dropIfExists('inventory');
    }
};
