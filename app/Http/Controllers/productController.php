<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    //

    // Helper para convertir URL de imagen
    private function getFullImageUrl($urlImage)
    {
        if (!$urlImage) {
            return null;
        }
        if (str_starts_with($urlImage, 'http')) {
            return $urlImage;
        }
        
        // Limpiar URL: remover slashes al inicio y espacios
        $cleanUrl = trim($urlImage, '/ ');
        
        // Si ya empieza con 'storage/', usar directamente
        if (str_starts_with($cleanUrl, 'storage/')) {
            // Remover dobles slashes
            $cleanUrl = str_replace('storage//', 'storage/', $cleanUrl);
            return url($cleanUrl);
        }
        
        // Si contiene 'storage/' en cualquier parte, extraer desde ahí
        if (strpos($cleanUrl, 'storage/') !== false) {
            $cleanUrl = substr($cleanUrl, strpos($cleanUrl, 'storage/'));
            $cleanUrl = str_replace('storage//', 'storage/', $cleanUrl);
            return url($cleanUrl);
        }
        
        // Si no tiene 'storage/', agregarlo
        return url('storage/' . $cleanUrl);
    }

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

        // Transformar URLs de imagen a URLs absolutas
        $products = $products->map(function ($product) {
            $product->urlImage = $this->getFullImageUrl($product->urlImage);
            return $product;
        });

        $data = [
            "message" => "Productos encontrados",
            "products" => $products
        ];
        return response()->json($data, 200);
    }
    public function store(Request $request)
    {
        \Log::info('═══════════════════════════════════════════════');
        \Log::info('📝 [STORE] INICIANDO CREACIÓN DE PRODUCTO');
        \Log::info('═══════════════════════════════════════════════');
        \Log::info('Content-Type: ' . $request->header('Content-Type'));
        \Log::info('Campos en request: ' . implode(', ', array_keys($request->all())));
        \Log::info('Tiene archivo urlImage: ' . ($request->hasFile('urlImage') ? 'SÍ' : 'NO'));
        
        if ($request->hasFile('urlImage')) {
            $file = $request->file('urlImage');
            \Log::info('📸 Detalles del archivo:');
            \Log::info('  - Nombre original: ' . $file->getClientOriginalName());
            \Log::info('  - Tipo MIME: ' . $file->getMimeType());
            \Log::info('  - Tamaño: ' . $file->getSize() . ' bytes');
            \Log::info('  - Path temporal: ' . $file->getRealPath());
            \Log::info('  - Válido: ' . ($file->isValid() ? 'SÍ' : 'NO'));
        } else if ($request->has('urlImage')) {
            \Log::info('📝 urlImage como string/base64: ' . substr($request->input('urlImage'), 0, 50) . '...');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => 'required|max:100',
            'descripcion' => 'required|max:500',
            'presentacion' => 'required|max:100',
            'precioUnitario' => 'required|numeric',
            'precioMayorista' => 'required|numeric',
            // Campos opcionales de stock
            'stockPaquete' => 'sometimes|integer',
            'stockUnid' => 'sometimes|integer|in:4,6,15',
            'stock' => 'sometimes|integer', // Formato antiguo para compatibilidad
            'urlImage' => $request->hasFile('urlImage') ? 'sometimes|image|max:2048' : 'sometimes|string|max:500'
        ]);

        if ($validator->fails()) {
            \Log::warning('❌ Validación falló: ' . json_encode($validator->errors()->toArray()));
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
            \Log::info('→ Procesando imagen como ARCHIVO...');
            try {
                $file = $request->file('urlImage');
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

                \Log::info('  1. Archivo recibido: ' . $file->getClientOriginalName());
                \Log::info('  2. Nombre guardado: ' . $fileName);
                
                // Guardar en storage/img/productos
                $storagePath = 'img/productos';
                \Log::info('  3. Guardar en disco local, ruta: ' . $storagePath);
                
                $path = Storage::disk('local')->putFileAs($storagePath, $file, $fileName);
                \Log::info('  4. ✅ Imagen guardada exitosamente');
                \Log::info('     Ruta relativa: ' . $path);
                
                // Verificar que el archivo existe
                if (Storage::disk('local')->exists($path)) {
                    $fileSize = Storage::disk('local')->size($path);
                    \Log::info('     ✓ Archivo verificado en almacenamiento: ' . ($fileSize/1024) . ' KB');
                } else {
                    \Log::warning('     ⚠ Archivo no encontrado después de guardar!');
                }
                
                $imagenPath = 'storage/' . $path;
                \Log::info('  5. URL guardada en BD: ' . $imagenPath);
                
            } catch (\Exception $e) {
                \Log::error('❌ ERROR AL GUARDAR IMAGEN: ' . $e->getMessage());
                \Log::error('Stack trace: ' . $e->getTraceAsString());
                
                return response()->json([
                    'message' => 'Error al guardar imagen: ' . $e->getMessage(),
                    'error' => $e->getMessage()
                ], 500);
            }
        } else if ($request->has('urlImage') && !empty($request->input('urlImage'))) {
            \Log::info('→ Procesando imagen como STRING/BASE64...');
            $urlImage = $request->input('urlImage');
            
            // Si es una URL válida, guardarla directamente
            if (str_starts_with($urlImage, 'http://') || str_starts_with($urlImage, 'https://') || 
                str_starts_with($urlImage, 'storage/') || str_starts_with($urlImage, '/storage/')) {
                \Log::info('  ✓ Es una URL válida: ' . $urlImage);
                $imagenPath = $urlImage;
            } 
            // Si es base64, decodificar y guardar
            else if (str_starts_with($urlImage, 'data:image/')) {
                \Log::info('  → Detectado base64, decodificando...');
                try {
                    // Extraer el tipo de imagen del data URI
                    preg_match('/data:image\/(\w+);base64,/', $urlImage, $matches);
                    $extension = $matches[1] ?? 'png';
                    
                    $imageData = str_replace('data:image/' . $extension . ';base64,', '', $urlImage);
                    $imageData = str_replace(' ', '+', $imageData);
                    $decodedImage = base64_decode($imageData);
                    
                    if ($decodedImage === false) {
                        throw new \Exception('Base64 inválido');
                    }
                    
                    $fileName = time() . '_' . uniqid() . '.' . $extension;
                    $storagePath = 'img/productos';
                    
                    \Log::info('  1. Decodificando base64');
                    \Log::info('  2. Extensión detectada: ' . $extension);
                    \Log::info('  3. Nombre guardado: ' . $fileName);
                    
                    Storage::disk('local')->put($storagePath . '/' . $fileName, $decodedImage);
                    
                    $path = $storagePath . '/' . $fileName;
                    \Log::info('  4. ✅ Imagen guardada exitosamente');
                    \Log::info('     Ruta relativa: ' . $path);
                    
                    $imagenPath = 'storage/' . $path;
                    \Log::info('  5. URL guardada en BD: ' . $imagenPath);
                    
                } catch (\Exception $e) {
                    \Log::error('❌ ERROR AL PROCESAR BASE64: ' . $e->getMessage());
                    return response()->json([
                        'message' => 'Error al procesar imagen base64: ' . $e->getMessage(),
                        'error' => $e->getMessage()
                    ], 500);
                }
            } else {
                \Log::info('  ⚠ String de imagen no reconocido, guardando como está: ' . substr($urlImage, 0, 50) . '...');
                $imagenPath = $urlImage;
            }
        }

        try {
            \Log::info('→ Creando producto en BD...');
            
            // Determinar stockPaquete y stockUnid según el formato recibido
            $stockPaquete = $request->input('stockPaquete');
            $stockUnid = $request->input('stockUnid');
            
            // Si viene el formato antiguo (stock), convertir a nuevo formato
            if ($request->has('stock') && !$request->has('stockPaquete')) {
                $totalStock = intval($request->stock);
                $stockUnid = 15; // Unidad por defecto
                $stockPaquete = intval($totalStock / 15); // Convertir total a paquetes
                \Log::info('→ Convertido desde formato antiguo: stock=' . $totalStock . ' → stockPaquete=' . $stockPaquete . ' × stockUnid=' . $stockUnid);
            } else {
                // Si no se proporcionó stock, usar valores por defecto
                $stockPaquete = intval($stockPaquete ?? 0);
                $stockUnid = intval($stockUnid ?? 15);
                \Log::info('→ Stock por defecto: stockPaquete=' . $stockPaquete . ' × stockUnid=' . $stockUnid);
            }

            // Calcular stock inicial en unidades
            $initialStock = $stockPaquete * $stockUnid;
            
            // Usar transacción para crear producto e inventario
            DB::beginTransaction();
            
            // Generar codProduct automáticamente
            $codProduct = 'productBDP' . str_pad(Product::count() + 1, 3, '0', STR_PAD_LEFT);
            
            $newProduct = Product::create([
                'codProduct' => $codProduct,
                'nombre' => $request->nombre,
                'descripcion' => $request->descripcion,
                'presentacion' => $request->presentacion,
                'precioUnitario' => floatval($request->precioUnitario),
                'precioMayorista' => floatval($request->precioMayorista),
                'urlImage' => $imagenPath ? $imagenPath : null,
            ]);

            \Log::info('✅ Producto creado correctamente');
            \Log::info('   ID: ' . $newProduct->idProducto);
            \Log::info('   Nombre: ' . $newProduct->nombre);

            // Crear registro en inventory con stock inicial
            Inventory::create([
                'product_id' => $newProduct->idProducto,
                'current_stock' => $initialStock,
            ]);

            \Log::info('✅ Inventario inicial creado: ' . $initialStock . ' unidades');
            
            DB::commit();

            if (!$newProduct) {
                \Log::error('❌ Error desconocido al crear producto');
                $data = [
                    'message' => "Error al crear al producto",
                    'status' => 500
                ];
                return response()->json($data, 500);
            }

            // Transformar URL de imagen a URL absoluta
            $newProduct->urlImage = $this->getFullImageUrl($newProduct->urlImage);

            \Log::info('✅ Respuesta preparada');
            \Log::info('   URL Imagen: ' . $newProduct->urlImage);
            \Log::info('═══════════════════════════════════════════════');

            $data = [
                'message' => 'Producto creado satisfactoriamente',
                'product' => $newProduct,
                'status' => 200
            ];
            return response()->json($data, 200);
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('❌ ERROR AL CREAR PRODUCTO EN BD: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'message' => 'Error al crear producto: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        // Transformar URL de imagen a URL absoluta
        $product->urlImage = $this->getFullImageUrl($product->urlImage);

        return response()->json($product, 200);
    }

    public function update(Request $request, $id)
    {
        \Log::info('═══════════════════════════════════════════════');
        \Log::info('📝 [UPDATE] INICIANDO ACTUALIZACIÓN DE PRODUCTO');
        \Log::info('═══════════════════════════════════════════════');
        \Log::info('ID Producto: ' . $id);
        \Log::info('Content-Type: ' . $request->header('Content-Type'));
        \Log::info('Content-Type completo: ' . json_encode($request->headers->get('content-type')));
        \Log::info('Campos en request: ' . implode(', ', array_keys($request->all())));
        \Log::info('Archivos en request: ' . implode(', ', array_keys($request->allFiles())));
        \Log::info('Tiene archivo urlImage: ' . ($request->hasFile('urlImage') ? 'SÍ' : 'NO'));
        \Log::info('Método del request: ' . $request->method());
        \Log::info('Input Content-Type: ' . $request->input('Content-Type', 'NO ESPECIFICADO'));
        
        if ($request->hasFile('urlImage')) {
            $file = $request->file('urlImage');
            \Log::info('📸 Detalles del archivo:');
            \Log::info('  - Nombre original: ' . $file->getClientOriginalName());
            \Log::info('  - Tipo MIME: ' . $file->getMimeType());
            \Log::info('  - Tamaño: ' . $file->getSize() . ' bytes');
            \Log::info('  - Path temporal: ' . $file->getRealPath());
            \Log::info('  - Válido: ' . ($file->isValid() ? 'SÍ' : 'NO'));
        } else if ($request->has('urlImage')) {
            \Log::info('📝 urlImage como string/base64: ' . substr($request->input('urlImage'), 0, 50) . '...');
        }

        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes',
            'descripcion' => 'sometimes',
            'presentacion' => 'sometimes',
            'precioUnitario' => 'sometimes|numeric',
            'precioMayorista' => 'sometimes|numeric',
            'stockPaquete' => 'sometimes|integer',
            'stockUnid' => 'sometimes|integer|in:4,6,15',
            'stock' => 'sometimes|integer', // Formato antiguo para compatibilidad
            'urlImage' => $request->hasFile('urlImage') ? 'sometimes|image|max:2048' : 'sometimes|string|max:500'
        ]);

        if ($validator->fails()) {
            \Log::warning('❌ Validación falló: ' . json_encode($validator->errors()->toArray()));
            return response()->json([
                'message' => 'Error en validación',
                'errors' => $validator->errors()
            ], 400);
        }

        $product = Product::find($id);

        if (!$product) {
            \Log::warning('❌ Producto no encontrado: ' . $id);
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        \Log::info('✓ Producto encontrado: ' . $product->nombre);

        // Solo actualizar campos que se envían
        if ($request->has('nombre')) $product->nombre = $request->nombre;
        if ($request->has('descripcion')) $product->descripcion = $request->descripcion;
        if ($request->has('presentacion')) $product->presentacion = $request->presentacion;
        if ($request->has('precioUnitario')) $product->precioUnitario = floatval($request->precioUnitario);
        if ($request->has('precioMayorista')) $product->precioMayorista = floatval($request->precioMayorista);
        
        // Manejar stock: nuevo formato (stockPaquete + stockUnid) o antiguo (stock)
        if ($request->has('stock')) {
            $totalStock = intval($request->stock);
            $product->stockUnid = 15; // Unidad por defecto
            $product->stockPaquete = intval($totalStock / 15); // Convertir total a paquetes
            \Log::info('→ Convertido desde formato antiguo: stock=' . $totalStock . ' → stockPaquete=' . $product->stockPaquete);
        } else {
            if ($request->has('stockPaquete')) $product->stockPaquete = intval($request->stockPaquete);
            if ($request->has('stockUnid')) $product->stockUnid = intval($request->stockUnid);
        }

        // Manejar imagen si se envía
        if ($request->hasFile('urlImage')) {
            \Log::info('→ Procesando imagen como ARCHIVO...');
            try {
                $file = $request->file('urlImage');
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                
                \Log::info('  1. Archivo recibido: ' . $file->getClientOriginalName());
                \Log::info('  2. Nombre guardado: ' . $fileName);
                
                // Guardar nueva imagen en storage/img/productos
                $storagePath = 'img/productos';
                \Log::info('  3. Guardar en disco local, ruta: ' . $storagePath);
                
                $path = Storage::disk('local')->putFileAs($storagePath, $file, $fileName);
                
                \Log::info('  4. ✅ Imagen guardada exitosamente');
                \Log::info('     Ruta relativa: ' . $path);
                
                // Verificar que el archivo existe
                if (Storage::disk('local')->exists($path)) {
                    $fileSize = Storage::disk('local')->size($path);
                    \Log::info('     ✓ Archivo verificado en almacenamiento: ' . ($fileSize/1024) . ' KB');
                } else {
                    \Log::warning('     ⚠ Archivo no encontrado después de guardar!');
                }
                
                $imagenPath = 'storage/' . $path;
                
                // Eliminar imagen anterior si existe
                if ($product->urlImage) {
                    $oldPath = str_replace('storage/', '', $product->urlImage);
                    \Log::info('  5. Eliminando imagen anterior: ' . $oldPath);
                    if (Storage::disk('local')->exists($oldPath)) {
                        Storage::disk('local')->delete($oldPath);
                        \Log::info('     ✓ Imagen anterior eliminada');
                    } else {
                        \Log::info('     ⚠ Imagen anterior no encontrada');
                    }
                }
                
                $product->urlImage = $imagenPath;
                \Log::info('  6. URL actualizada: ' . $imagenPath);
                
            } catch (\Exception $e) {
                \Log::error('❌ ERROR AL GUARDAR IMAGEN: ' . $e->getMessage());
                \Log::error('Stack trace: ' . $e->getTraceAsString());
                
                return response()->json([
                    'message' => 'Error al guardar imagen: ' . $e->getMessage(),
                    'error' => $e->getMessage()
                ], 500);
            }
        } else if ($request->has('urlImage') && !empty($request->input('urlImage'))) {
            \Log::info('→ Procesando imagen como STRING/BASE64...');
            $urlImage = $request->input('urlImage');
            
            // Si es una URL válida, guardarla directamente
            if (str_starts_with($urlImage, 'http://') || str_starts_with($urlImage, 'https://') || 
                str_starts_with($urlImage, 'storage/') || str_starts_with($urlImage, '/storage/')) {
                \Log::info('  ✓ Es una URL válida: ' . $urlImage);
                
                // Eliminar imagen anterior si existe
                if ($product->urlImage && !str_starts_with($product->urlImage, 'http')) {
                    $oldPath = str_replace('storage/', '', $product->urlImage);
                    \Log::info('  Eliminando imagen anterior: ' . $oldPath);
                    if (Storage::disk('local')->exists($oldPath)) {
                        Storage::disk('local')->delete($oldPath);
                    }
                }
                
                $product->urlImage = $urlImage;
            } 
            // Si es base64, decodificar y guardar
            else if (str_starts_with($urlImage, 'data:image/')) {
                \Log::info('  → Detectado base64, decodificando...');
                try {
                    // Extraer el tipo de imagen del data URI
                    preg_match('/data:image\/(\w+);base64,/', $urlImage, $matches);
                    $extension = $matches[1] ?? 'png';
                    
                    $imageData = str_replace('data:image/' . $extension . ';base64,', '', $urlImage);
                    $imageData = str_replace(' ', '+', $imageData);
                    $decodedImage = base64_decode($imageData);
                    
                    if ($decodedImage === false) {
                        throw new \Exception('Base64 inválido');
                    }
                    
                    $fileName = time() . '_' . uniqid() . '.' . $extension;
                    $storagePath = 'img/productos';
                    
                    \Log::info('  1. Decodificando base64');
                    \Log::info('  2. Extensión detectada: ' . $extension);
                    \Log::info('  3. Nombre guardado: ' . $fileName);
                    
                    Storage::disk('local')->put($storagePath . '/' . $fileName, $decodedImage);
                    
                    $path = $storagePath . '/' . $fileName;
                    \Log::info('  4. ✅ Imagen guardada exitosamente');
                    \Log::info('     Ruta relativa: ' . $path);
                    
                    $imagenPath = 'storage/' . $path;
                    
                    // Eliminar imagen anterior si existe
                    if ($product->urlImage) {
                        $oldPath = str_replace('storage/', '', $product->urlImage);
                        \Log::info('  5. Eliminando imagen anterior: ' . $oldPath);
                        if (Storage::disk('local')->exists($oldPath)) {
                            Storage::disk('local')->delete($oldPath);
                        }
                    }
                    
                    $product->urlImage = $imagenPath;
                    \Log::info('  6. URL actualizada: ' . $imagenPath);
                    
                } catch (\Exception $e) {
                    \Log::error('❌ ERROR AL PROCESAR BASE64: ' . $e->getMessage());
                    return response()->json([
                        'message' => 'Error al procesar imagen base64: ' . $e->getMessage(),
                        'error' => $e->getMessage()
                    ], 500);
                }
            } else {
                \Log::info('  ⚠ String de imagen no reconocido, guardando como está: ' . substr($urlImage, 0, 50) . '...');
                
                // Eliminar imagen anterior si existe
                if ($product->urlImage && !str_starts_with($product->urlImage, 'http')) {
                    $oldPath = str_replace('storage/', '', $product->urlImage);
                    if (Storage::disk('local')->exists($oldPath)) {
                        Storage::disk('local')->delete($oldPath);
                    }
                }
                
                $product->urlImage = $urlImage;
            }
        }

        try {
            \Log::info('→ Guardando producto en BD...');
            $result = $product->save();
            \Log::info('✅ Producto guardado: ' . ($result ? 'SÍ' : 'NO'));
            
            // Obtener la URL completa de la imagen
            $product->urlImage = $this->getFullImageUrl($product->urlImage);
            
            \Log::info('✅ Respuesta preparada');
            \Log::info('   ID: ' . $product->idProducto);
            \Log::info('   Nombre: ' . $product->nombre);
            \Log::info('   URL Imagen: ' . $product->urlImage);
            \Log::info('═══════════════════════════════════════════════');
            
            return response()->json([
                'message' => 'Producto actualizado correctamente',
                'product' => $product
            ], 200);
            
        } catch (\Exception $e) {
            \Log::error('❌ ERROR AL GUARDAR EN BD: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'message' => 'Error al guardar producto: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $producto = Product::findOrFail($id);

        if ($producto->urlImage) {
            // Extraer la ruta relativa para borrar
            $path = str_replace('storage/', '', $producto->urlImage);
            Storage::disk('local')->delete($path);
        }

        $producto->delete();

        return response()->json(['success' => true, 'message' => 'Producto eliminado correctamente']);
    }
}
