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
            'nombre' => 'required',
            'descripcion' => 'required',
            'presentacion' => 'required',
            'precioUnitario' => 'required|numeric',
            'precioMayorista' => 'required|numeric',
            'stock' => 'required',
            'urlImage' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            $data = [
                'message' => 'Error en la validación de datos',
                'errors' => $validator->errors(),
                'status' => 400
            ];
            return response()->json($data, 400);
        }

        // Subir imagen
        $imagenPath = null;
        if ($request->hasFile('urlImage')) {
            $imagen = $request->file('urlImage');
            $nombreImagen = time() . '_' . uniqid() . '.' . $imagen->getClientOriginalExtension();
            $imagenPath = $imagen->storeAs('images/products', $nombreImagen, 'public'); // Almacena en storage/app/public/images/products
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
            // Convertir la URL completa a una ruta relativa para Storage
            $rutaRelativa = str_replace('/storage', '', $producto->urlImage);
            
            // Eliminar la imagen del almacenamiento
            if (Storage::disk('public')->exists($rutaRelativa)) {
                Storage::disk('public')->delete($rutaRelativa);
                echo "Imagen eliminada: $rutaRelativa";
            } else {
                echo "Imagen no encontrada: $rutaRelativa";
            }
        }
        
        // Eliminar el producto de la base de datos
        $producto->delete();
        
        return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente']);
    }
}
