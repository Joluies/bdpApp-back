<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'nombre' => 'required|max:100',
            'descripcion' => 'required|max:500',
            'presentacion' => 'required|max:100',
            'precioUnitario' => 'required|numeric',
            'precioMayorista' => 'required|numeric',
            'stock' => 'required|integer',
            'urlImage' => 'sometimes|image|max:2048'
        ]);

        if ($validator->fails()) {
            $data = [
                'message' => 'Error en la validación de datos',
                'errors' => $validator->errors(),
                'status' => 400
            ];
            return response()->json($data, 200);
        }

        // Subir imagen
        $imagenPath = null;
        if ($request->hasFile('urlImage')) {
            $file = $request->file('urlImage');

            // Ruta física dentro del public
            $destinationPath = public_path('storage/images/products');

            // Crear carpeta si no existe
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            // Generar un nombre único para la imagen
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            // Mover el archivo a public/storage/images/products
            $file->move($destinationPath, $fileName);

            // Guardar la URL para mostrar en el frontend
            $imagenPath = "/images/products/" . $fileName;
        }

        $newProduct = Product::create([
            'nombre' => $request->nombre,
            'descripcion' => $request->descripcion,
            'presentacion' => $request->presentacion,
            'precioUnitario' => floatval($request->precioUnitario),
            'precioMayorista' => floatval($request->precioMayorista),
            'stock' => intval($request->stock),
            'urlImage' => $imagenPath ? Storage::url($imagenPath) : null,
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
            'status' => 200,
            'attributes' => $request->all()
        ];
        return response()->json($data, 200);
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $product->imagen_url = $product->urlImage ? assert($product->urlImage) : null;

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
            'urlImage' => 'sometimes'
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
            'urlImage'
        ]));
        $product->save();

        return response()->json($product, 200);
    }

    public function destroy($id)
    {
        $producto = Product::findOrFail($id);

        if ($producto->urlImage) {
            $imagePath = public_path(str_replace(url('/'), '', $producto->urlImage));
            if (file_exists($imagePath)) {
                unlink($imagePath);
                echo "Imagen eliminada: $imagePath";
            } else {
                echo "Imagen no encontrada: $imagePath";
            }
        }

        $producto->delete();

        return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente']);
    }
}
