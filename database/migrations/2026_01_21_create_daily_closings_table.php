<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_closings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->date('closing_date')->comment('Fecha del cierre diario');
            $table->integer('opening_stock')->comment('Stock al inicio del día');
            $table->integer('total_sold')->default(0)->comment('Total vendido en el día');
            $table->integer('total_received')->default(0)->comment('Total recibido/entrada en el día');
            $table->integer('closing_stock')->comment('Stock al final del día');
            $table->decimal('total_amount', 15, 2)->default(0)->comment('Monto total vendido');
            $table->text('notes')->nullable()->comment('Notas del cierre');
            $table->unsignedBigInteger('user_id')->nullable()->comment('Usuario que realizó el cierre');
            $table->timestamps();

            // Relaciones
            $table->foreign('product_id')->references('idProducto')->on('products')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');

            // Índices
            $table->unique(['product_id', 'closing_date']);
            $table->index('closing_date');
            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_closings');
    }
};
