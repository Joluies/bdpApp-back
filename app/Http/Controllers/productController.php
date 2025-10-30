<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class productController extends Controller
{
    //

    public function index()
    {
        $products = Product::all();
        if ($products->isEmpty()) {
            $data = [
                'message' => "No se encontraron productos",
                "products" => []
            ];
            return response()->json($data, 400);
        }

        $data = [
            "message" => "Productos encontrados",
            "products" => $products
        ];
        return response()->json($data, 200);
    }
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required',
            'descripcion' => 'required',
            'presentacion' => 'required',
            'precioUnitario' => 'required|numeric',
            'precioMayorista' => 'required|numeric',
            'stock' => 'required',
        ]);

        if ($validator->fails()) {
            $data = [
                'message' => 'Error en la validación de datos',
                'errors' => $validator->errors(),
                'status' => 400
            ];
            return response()->json($data, 400);
        }

        $newProduct = Product::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'presentacion' => $request->presentacion,
            'precioUnitario' => floatval($request->precioUnitario),
            'precioMayorista' => floatval($request->precioMayorista),
            'stock' => intval($request->stock),
        ]);

        if (!$newProduct) {
            $data = [
                'message' => "Error al crear al producto",
                'status' => 500
            ];
            return response()->json($data, 500);
        }

        $data = [
            'message' => 'Producto creado satisfactoriamente 1',
            'product' => $newProduct,
            'status' => 200
        ];
        return response()->json($data, 200);
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        return response()->json($product, 200);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes',
            'descripcion' => 'sometimes',
            'presentacion' => 'sometimes',
            'precioUnitario' => 'sometimes|numeric',
            'precioMayorista' => 'sometimes|numeric',
            'stock' => 'sometimes|numeric',
        ]);

        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $product->fill($request->only([
            'nombre',
            'descripcion',
            'presentacion',
            'precioUnitario',
            'precioMayorista',
            'stock',
        ]));
        $product->save();

        return response()->json($product, 200);
    }

    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Producto no encontrado'
            ], 404);
        }

        $product->delete();

        return response()->json([
            'message' => 'Producto eliminado correctamente'
        ], 200);
    }
}
