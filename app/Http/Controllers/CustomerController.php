<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\FotoFachada;
use App\Models\Telefono;
use App\Rules\DniRule;
use App\Rules\PhoneNumberRule;
use App\Rules\RucRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Log;

class CustomerController extends Controller
{
    /**
     * Listar clientes con paginación y filtros.
     * ⚠️ IMPORTANTE: Usar indexLite() en la app para evitar BINDER TRANSACTION overflow
     * 
     * Soporta búsqueda por:
     * - search: DNI, nombre, código del cliente (búsqueda general)
     * - nombre: Nombre específico
     * - tipo: Tipo de cliente (Minorista, Mayorista, Independiente)
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:15',  // Reducido a 15
                'search' => 'sometimes|string|max:100',  // Búsqueda general (DNI, nombre, código)
                'tipo' => 'sometimes|string|in:Minorista,Mayorista,Independiente',
                'nombre' => 'sometimes|string|max:100',
                'orderBy' => 'sometimes|string|in:idCliente,codigoCliente,nombre,apellidos,created_at,updated_at',
                'orderDir' => 'sometimes|string|in:asc,desc',
            ]);

            if ($validator->fails()) {
                Log::error("Validación falló al crear cliente: " . json_encode($validator->errors()));
            
            return response()->json([
                'success' => false, 
                'message' => 'Errores de validación', 
                'errors' => $validator->errors()
                 ], 422);
            }

            $limit = min($request->input('limit', 10), 15);
            $query = Cliente::select([
                'idCliente', 'codigoCliente', 'nombre', 'apellidos', 
                'tipoCliente', 'dni', 'ruc', 'razon_social', 'direccion', 
                'distrito', 'fotoCliente', 'coordenadas', 'created_at', 'updated_at'
            ])->with([
                'telefonos:idTelefono,idCliente,number,description',
            ]);

            // Búsqueda general (search) - busca por DNI, RUC, nombre, apellidos, código y razón social
            if ($request->has('search')) {
                $searchTerm = $request->input('search');
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('dni', 'like', '%' . $searchTerm . '%')
                      ->orWhere('ruc', 'like', '%' . $searchTerm . '%')
                      ->orWhere('nombre', 'like', '%' . $searchTerm . '%')
                      ->orWhere('apellidos', 'like', '%' . $searchTerm . '%')
                      ->orWhere('razon_social', 'like', '%' . $searchTerm . '%')
                      ->orWhere('codigoCliente', 'like', '%' . $searchTerm . '%');
                });
            }

            // Búsqueda específica por nombre (parámetro legacy)
            if ($request->has('nombre')) {
                $query->where('nombre', 'like', '%' . $request->input('nombre') . '%');
            }

            // Filtro por tipo de cliente
            if ($request->has('tipo')) {
                $query->where('tipoCliente', $request->input('tipo'));
            }

            // Ordenar ascendentemente por idCliente (más recientes primero si necesitas descending, cambia 'asc' a 'desc')
            $orderBy = $request->input('orderBy', 'idCliente');
            $orderDir = $request->input('orderDir', 'asc'); // 'asc' o 'desc'
            $query->orderBy($orderBy, $orderDir);

            $customers = $query->paginate($limit)->appends($request->query());
            
            return response()->json([
                'success' => true,
                'data' => \App\Http\Resources\CustomerResource::collection($customers)->response()->getData(true)
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error interno', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Mostrar un cliente específico.
     */
    public function show($id)
    {
        $cliente = Cliente::with(['telefonos'])->find($id); // SOLO teléfonos, fotos en endpoint separado
        if (!$cliente) {
            return response()->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }
        return (new \App\Http\Resources\CustomerResource($cliente))->additional(['success' => true]);
    }

    /**
     * Obtener SOLO las fotos de fachada de un cliente.
     */
    public function getCustomerPhotos($id)
    {
        if (!Cliente::where('idCliente', $id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        $fotos = FotoFachada::where('idCliente', $id)
            ->select(['idFotoFachada', 'foto', 'created_at'])
            ->limit(3)
            ->get()
            ->map(function ($foto) {
                return [
                    'idFotoFachada' => $foto->idFotoFachada,
                    'foto' => url('storage/img/fotosFachada/' . $foto->foto),
                    'created_at' => $foto->created_at,
                ];
            });

        if ($fotos->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Sin fotos'], 404);
        }

        return response()->json(['success' => true, 'data' => $fotos], 200);
    }

    /**
     * Listar clientes SIN fotos (ultraligero para la app).
     */
    public function indexLite(Request $request)
    {
        return $this->index($request); // Reutilizamos lógica index ya optimizada
    }

    /**
     * Crear un nuevo cliente.
     */
    public function createCustomer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tipoCliente' => 'required|string|in:Minorista,Mayorista,Independiente',
            'nombre' => 'required|string|min:2|max:100',
            'apellidos' => 'required|string|min:2|max:100',
            'dni' => ['required', 'string', new DniRule(), 'unique:cliente,dni'],
            'ruc' => ['nullable', 'string', new RucRule()],
            'razonSocial' => 'nullable|string|min:5|max:200',
            'direccion' => 'required|string|min:10|max:500',
            'distrito' => 'required|string|min:2|max:100',
            'telefonos' => 'required|array|min:1',
            'telefonos.*.description' => 'required|string|max:50',
            'telefonos.*.number' => ['required', 'string', new PhoneNumberRule(), 'distinct'],
            'coordenadas' => 'sometimes|array',
            'coordenadas.latitud' => 'required_with:coordenadas|numeric|between:-90,90',
            'coordenadas.longitud' => 'required_with:coordenadas|numeric|between:-180,180',
            'fotoCliente' => 'sometimes|image|mimes:jpeg,png,webp|max:4096', 
            'fotosFachada' => 'sometimes|array|max:3',
            'fotosFachada.*' => 'image|mimes:jpeg,png,webp|max:4096',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Errores de validación', 'errors' => $validator->errors()], 422);
        }

        $numeros = collect($request->input('telefonos'))->pluck('number')->toArray();
        $telefonosExistentes = Telefono::whereIn('number', $numeros)->pluck('number')->toArray();
        
        if (!empty($telefonosExistentes)) {
            return response()->json([
                'success' => false, 
                'message' => 'Algunos números de teléfono ya están registrados', 
                'existing_phones' => $telefonosExistentes
            ], 409);
        }

        DB::beginTransaction();
        try {
            $data = $validator->validated();

            $cliente = new Cliente();
            $cliente->tipoCliente = $data['tipoCliente'];
            $cliente->nombre = $data['nombre'];
            $cliente->apellidos = $data['apellidos'];
            $cliente->dni = $data['dni'];
            $cliente->direccion = $data['direccion'];
            $cliente->distrito = $data['distrito'];
            
            if (!empty($data['ruc'])) $cliente->ruc = $data['ruc'];
            if (!empty($data['razonSocial'])) $cliente->razon_social = $data['razonSocial'];

            if (isset($data['coordenadas'])) {
                $cliente->coordenadas = [
                    'latitud' => (float)$data['coordenadas']['latitud'],
                    'longitud' => (float)$data['coordenadas']['longitud']
                ];
            }
            
            $cliente->save();

            // Procesar Foto Perfil
            if ($request->hasFile('fotoCliente')) {
                try {
                    $filename = $this->processImage($request->file('fotoCliente'), 'fotosCliente');
                    $cliente->fotoCliente = $filename;
                    $cliente->save();
                } catch (\Exception $e) {
                    Log::error("Error foto perfil: " . $e->getMessage());
                }
            }

            // Guardar Teléfonos
            foreach ($data['telefonos'] as $tel) {
                $cliente->telefonos()->create([
                    'number' => preg_replace('/[^0-9]/', '', $tel['number']),
                    'description' => $tel['description']
                ]);
            }

            // Procesar Fotos Fachada
            if ($request->hasFile('fotosFachada')) {
                $files = $request->file('fotosFachada');
                if (!is_array($files)) $files = [$files];

                foreach ($files as $file) {
                    try {
                        $filename = $this->processImage($file, 'fotosFachada');
                        $cliente->fotosFachada()->create(['foto' => $filename]);
                    } catch (\Exception $e) {
                        Log::error("Error foto fachada: " . $e->getMessage());
                    }
                }
            }

            DB::commit();

            // RESPUESTA LIGERA (Evita BINDER TRANSACTION ERROR)
            return response()->json([
                'success' => true,
                'message' => 'Cliente creado correctamente',
                'data' => [
                    'id' => $cliente->idCliente,
                    'status' => 'saved'
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false, 
                'message' => 'Error interno del servidor', 
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar cliente.
     */
    public function updateCustomer(Request $request, $id)
    {
        $cliente = Cliente::with(['fotosFachada'])->find($id);
        if (!$cliente) {
            return response()->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        $validator = Validator::make($request->all(), [
            'tipoCliente' => 'sometimes|string|in:Minorista,Mayorista,Independiente',
            'nombre' => 'sometimes|string|min:2|max:100',
            'apellidos' => 'sometimes|string|min:2|max:100',
            'dni' => ['sometimes', 'string', new DniRule(), 'unique:cliente,dni,' . $id . ',idCliente'],
            'ruc' => ['sometimes', 'nullable', 'string', new RucRule()],
            'razonSocial' => 'sometimes|nullable|string|min:5|max:200',
            'direccion' => 'sometimes|string|min:10|max:500',
            'distrito' => 'sometimes|string|min:2|max:100',
            'coordenadas' => 'sometimes|array',
            'coordenadas.latitud' => 'required_with:coordenadas|numeric|between:-90,90',
            'coordenadas.longitud' => 'required_with:coordenadas|numeric|between:-180,180',
            'telefonos' => 'sometimes|array',
            'telefonos.*.description' => 'required_with:telefonos|string|max:50',
            'telefonos.*.number' => ['required_with:telefonos', 'string', new PhoneNumberRule()],
            'fotoCliente' => 'sometimes|image|mimes:jpeg,png,webp|max:2048', 
            'eliminarFotoCliente' => 'sometimes|boolean',
            'fotosFachada' => 'sometimes|array|max:2', 
            'fotosFachada.*' => 'image|mimes:jpeg,png,webp|max:2048',
            'fotos_a_eliminar' => 'sometimes|array',
            'fotos_a_eliminar.*' => 'string',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Errores de validación', 'errors' => $validator->errors()], 422);
        }

        $fotosNuevasCount = $request->hasFile('fotosFachada') ? count($request->file('fotosFachada')) : 0;
        if ($fotosNuevasCount > 2) {
            return response()->json(['success' => false, 'message' => 'No se permiten más de 2 imágenes de fachada por cliente'], 422);
        }

        DB::beginTransaction();
        try {
            $data = $validator->validated();

            if (isset($data['razonSocial'])) $data['razon_social'] = $data['razonSocial'];
            
            if (isset($data['coordenadas'])) {
                $data['coordenadas']['latitud'] = (float) $data['coordenadas']['latitud'];
                $data['coordenadas']['longitud'] = (float) $data['coordenadas']['longitud'];
            }

            $cliente->update($data);

            // Foto Perfil
            if (($request->has('eliminarFotoCliente') && $request->eliminarFotoCliente) || $request->hasFile('fotoCliente')) {
                if ($cliente->fotoCliente) {
                    Storage::delete('public/img/fotosCliente/' . $cliente->fotoCliente);
                    $cliente->fotoCliente = null;
                }
            }

            if ($request->hasFile('fotoCliente')) {
                try {
                    $filename = $this->processImage($request->file('fotoCliente'), 'fotosCliente');
                    $cliente->fotoCliente = $filename;
                } catch (\Exception $e) {
                    Log::warning('Error procesando foto cliente en update: ' . $e->getMessage());
                }
            }
            $cliente->save();

            // Teléfonos
            if ($request->has('telefonos')) {
                $cliente->telefonos()->delete();
                foreach ($data['telefonos'] as $tel) {
                    $cliente->telefonos()->create([
                        'number' => preg_replace('/[^0-9]/', '', $tel['number']),
                        'description' => $tel['description']
                    ]);
                }
            }

            // Fotos Fachada
            if ($request->hasFile('fotosFachada')) {
                foreach ($cliente->fotosFachada as $fotoVieja) {
                    Storage::delete('public/img/fotosFachada/' . $fotoVieja->foto);
                }
                $cliente->fotosFachada()->delete();

                $fotoCount = 0;
                foreach ($request->file('fotosFachada') as $file) {
                    if ($fotoCount >= 2) break;
                    try {
                        $filename = $this->processImage($file, 'fotosFachada');
                        $cliente->fotosFachada()->create(['foto' => $filename]);
                        $fotoCount++;
                    } catch (\Exception $e) {
                        Log::warning('Error procesando foto fachada en update: ' . $e->getMessage());
                        continue;
                    }
                }
            }
            elseif ($request->has('fotos_a_eliminar')) {
                foreach ($request->fotos_a_eliminar as $fotoName) {
                    $fotoDb = $cliente->fotosFachada()->where('foto', $fotoName)->first();
                    if ($fotoDb) {
                        Storage::delete('public/img/fotosFachada/' . $fotoName);
                        $fotoDb->delete();
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cliente actualizado exitosamente',
                'data' => new \App\Http\Resources\CustomerResource($cliente->fresh(['telefonos', 'fotosFachada']))
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al actualizar', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Eliminar cliente.
     */
    public function destroyCustomer($id)
    {
        $cliente = Cliente::find($id);
        if (!$cliente) {
            return response()->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        DB::beginTransaction();
        try {
            if ($cliente->fotoCliente) {
                Storage::delete('public/img/fotosCliente/' . $cliente->fotoCliente);
            }

            foreach ($cliente->fotosFachada as $foto) {
                Storage::delete('public/img/fotosFachada/' . $foto->foto);
            }
            $cliente->fotosFachada()->delete();
            $cliente->telefonos()->delete();
            $cliente->delete();

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Cliente eliminado exitosamente'], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Error al eliminar', 'error' => $e->getMessage()], 500);
        }
    }
    
    /**
     * Helper privado blindado para procesar imagen.
     * Si falla Intervention Image, usa move() nativo.
     */
    private function processImage($file, $subfolder)
    {
        // 1. Asegurar nombre limpio y único
        $ext = $file->getClientOriginalExtension();
        // Si no tiene extensión, forzamos jpg o png
        if (empty($ext)) $ext = 'jpg';
        
        $nombreArchivo = time() . '_' . uniqid() . '.' . $ext;
        
        // 2. Definir ruta absoluta
        $path = storage_path("app/public/img/{$subfolder}");

        // 3. Crear directorio si no existe (silenciando errores)
        if (!file_exists($path)) {
            @mkdir($path, 0755, true); 
        }

        // 4. INTENTO 1: Optimizar con Intervention Image
        try {
            // Aumentar memoria temporalmente para esta operación
            @ini_set('memory_limit', '256M');
            
            $img = Image::make($file->getRealPath());

            // Lógica de redimensionado
            if ($subfolder === 'fotosCliente') {
                $img->fit(400, 400); 
            } else {
                $img->resize(1024, 1024, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
            }

            // Guardar con calidad al 70%
            $img->save($path . '/' . $nombreArchivo, 70);

        } catch (\Exception $e) {
            // 5. INTENTO 2 (FALLBACK): Mover archivo directo
            // Si falla la librería, NO lanzamos error 500. Guardamos el original.
            try {
                $file->move($path, $nombreArchivo);
                \Illuminate\Support\Facades\Log::warning("Intervention falló, se usó move(): " . $e->getMessage());
            } catch (\Exception $e2) {
                // Si esto también falla, es un error de permisos grave
                \Illuminate\Support\Facades\Log::error("Error crítico guardando imagen: " . $e2->getMessage());
                throw $e2; // Aquí sí lanzamos error
            }
        }

        return $nombreArchivo;
    }
    
    /**
     * Subir UNA foto de fachada (Endpoint dedicado)
     * POST /api/customers/{id}/photo
     */
    public function uploadFachadaPhoto(Request $request, $id)
    {
        $cliente = Cliente::find($id);
        if (!$cliente) {
            return response()->json(['success' => false, 'message' => 'Cliente no encontrado'], 404);
        }

        // Validar que no tenga más de 2 fotos
        if ($cliente->fotosFachada()->count() >= 2) {
            return response()->json(['success' => false, 'message' => 'Límite de 2 fotos alcanzado'], 422);
        }

        // Validar el archivo. OJO: El nombre del campo debe coincidir con Android ("foto")
        $validator = Validator::make($request->all(), [
            'foto' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            if ($request->hasFile('foto')) {
                // Usamos tu función processImage existente
                $filename = $this->processImage($request->file('foto'), 'fotosFachada');
                
                $nuevaFoto = $cliente->fotosFachada()->create([
                    'foto' => $filename
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Foto subida correctamente',
                    'data' => $nuevaFoto
                ], 201);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al subir foto: ' . $e->getMessage()], 500);
        }
        
        return response()->json(['success' => false, 'message' => 'No se recibió archivo'], 400);
    }

    /**
     * Eliminar UNA foto de fachada por nombre de archivo
     * DELETE /api/customers/{id}/photo/{filename}
     */
    public function deleteFachadaPhoto($id, $filename)
    {
        // Buscamos la foto que pertenezca al cliente Y tenga ese nombre de archivo
        // Asumimos que la relación en el modelo Cliente es 'fotosFachada'
        $foto = \App\Models\FotoFachada::where('idCliente', $id)
                    ->where('foto', $filename) // Ojo: Asegúrate que la columna se llame 'foto' en tu BD
                    ->first();

        if (!$foto) {
            // Intentar buscar solo por nombre de archivo si el ID no matchea (por seguridad, mejor validar ID)
             return response()->json(['success' => false, 'message' => 'Foto no encontrada'], 404);
        }

        try {
            // 1. Borrar archivo físico
            if (Storage::exists('public/img/fotosFachada/' . $filename)) {
                Storage::delete('public/img/fotosFachada/' . $filename);
            }
            
            // 2. Borrar registro en BD
            $foto->delete();

            return response()->json(['success' => true, 'message' => 'Foto eliminada'], 200);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al eliminar: ' . $e->getMessage()], 500);
        }
    }
}