<?php

namespace App\Observers;

use App\Models\Product;

class ProductObserver
{
    /**
     * Calcula stockTotal cuando se crea un producto
     */
    public function creating(Product $product): void
    {
        $this->calculateStockTotal($product);
        $this->generateCodProduct($product);
    }

    /**
     * Calcula stockTotal cuando se actualiza un producto
     */
    public function updating(Product $product): void
    {
        $this->calculateStockTotal($product);
    }

    /**
     * Calcula el stockTotal multiplicando stockPaquete por stockUnid
     */
    private function calculateStockTotal(Product $product): void
    {
        if ($product->stockPaquete !== null && $product->stockUnid !== null) {
            $product->stockTotal = $product->stockPaquete * $product->stockUnid;
        }
    }

    /**
     * Genera automáticamente el código de producto
     * Formato: productBDP001, productBDP002, etc.
     */
    private function generateCodProduct(Product $product): void
    {
        if (empty($product->codProduct)) {
            // Obtiene el siguiente ID que tendrá el producto
            $nextId = Product::max('idProducto') + 1;
            // Genera el código con formato: productBDP + número de 3 dígitos
            $product->codProduct = 'productBDP' . str_pad($nextId, 3, '0', STR_PAD_LEFT);
        }
    }
}
