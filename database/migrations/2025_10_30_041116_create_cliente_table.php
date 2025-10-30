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
        Schema::create('cliente', function (Blueprint $table) {
            $table->id('idCliente');
            $table->string('nombre', 100);
            $table->string('apellidos', 100);
            $table->enum('tipoCliente', ['Minorista', 'Mayorista', 'Independiente']);
            $table->string('dni', 8);
            $table->string('ruc', 11);
            $table->string('razon_social', 200);
            $table->text('direccion');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cliente');
    }
};
