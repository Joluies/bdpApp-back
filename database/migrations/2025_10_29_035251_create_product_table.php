<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id('idProducto'); // Clave primaria autoincremental estándar
            $table->string('codProduct')->unique(); // Código único: productBDP001, productBDP002, etc.
            $table->string('nombre', 100);
            $table->longText('descripcion')->nullable();
            $table->string('presentacion', 100);
            $table->double('precioUnitario', 10, 2);
            $table->double('precioMayorista', 10, 2)->nullable();
            $table->integer('stockPaquete')->nullable(); // Cantidad de paquetes en stock
            $table->integer('stockUnid')->default(1); // Unidades por paquete (ej: 15 unidades por paquete)
            $table->integer('stockTotal')->nullable(); // Total de unidades (stockPaquete * stockUnid)
            $table->string('urlImage')->nullable();
            $table->timestamps();
            
            // Índice para búsqueda rápida por código
            $table->index('codProduct');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};