<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;

class ListProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:list';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'Lista todos los productos disponibles en la base de datos';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $productos = Product::all(['idProducto', 'nombre', 'precio']);

        if ($productos->isEmpty()) {
            $this->error('❌ No hay productos disponibles en la base de datos.');
            return;
        }

        $this->info("📦 Total de productos: {$productos->count()}\n");

        $this->table(
            ['ID', 'Nombre', 'Precio'],
            $productos->map(fn($p) => [
                $p->idProducto,
                $p->nombre,
                'S/ ' . number_format($p->precio, 2)
            ])
        );

        $this->info("\n✅ Para usar estos productos en el seeder de bonificaciones, utiliza:");
        $this->info("   php artisan db:seed --class=BonificacionSeeder");
        $this->info("\n   El seeder busca automáticamente los productos por nombre.");
    }
}
