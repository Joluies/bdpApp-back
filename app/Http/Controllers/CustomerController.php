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

class CustomerController extends Controller
{
    /**
     * Listar clientes con paginación y filtros.
     */
    public function index(Request $request)
    {
        try {
            $validator = Validator::make($request->query(), [
                'page' => 'sometimes|integer|min:1',
                'limit' => 'sometimes|integer|min:1|max:100',
                'tipo' => 'sometimes|string|in:Minorista,Mayorista,Independiente',
                'nombre' => 'sometimes|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Parámetros inválidos',
                    'errors' => $validator->errors(),
                ], 400);
            }

            $params = $validator->validated();
            $limit = $params['limit'] ?? 10;

            $query = Cliente::with('telefonos');

            if (!empty($params['tipo'])) {
                $query->where('tipoCliente', $params['tipo']);
            }
            if (!empty($params['nombre'])) {
                $query->where('nombre', 'like', '%' . $params['nombre'] . '%');
            }

            $customers = $query->paginate($limit)->appends($request->query());
            // Obtener la estructura completa del recurso (data, links, meta)
            $resource = \App\Http\Resources\CustomerResource::collection($customers);
            $payload = $resource->response()->getData(true);

            // Envolver dentro de la clave 'data' para coincidir con la estructura esperada del test
            return response()->json([
                'success' => true,
                'data' => $payload,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error interno al listar clientes',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }

    /**
     * Mostrar un cliente específico por idCliente.
     */
    public function show($id)
    {
        try {
            $idValidator = Validator::make(['id' => $id], [
                'id' => 'required|integer|min:1',
            ]);

            if ($idValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID inválido',
                    'errors' => $idValidator->errors(),
                ], 400);
            }

            // Eager load relaciones con proyección de columnas para eficiencia
            $cliente = Cliente::with([
                'telefonos:idTelefono,idCliente,number,description',
                'fotosFachada:idFotoFachada,idCliente,foto,created_at,updated_at',
            ])->find($id);
            if (!$cliente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cliente no encontrado',
                ], 404);
            }

            return (new \App\Http\Resources\CustomerResource($cliente))
                ->additional(['success' => true]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error interno al obtener el cliente',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }

    /**
     * Crear un nuevo cliente con validación JSON completa
     */
    public function createCustomer(Request $request)
    {
        try {
            // Validar el JSON de entrada
            $validator = Validator::make($request->all(), [
                'tipoCliente' => 'required|string|in:Minorista,Mayorista,Independiente',
                'nombre' => 'required|string|min:2|max:100',
                'apellidos' => 'required|string|min:2|max:100',
                'dni' => ['required', 'string', new DniRule()],
                'ruc' => ['nullable', 'string', new RucRule()],
                'razonSocial' => 'nullable|string|min:5|max:200',
                'direccion' => 'required|string|min:10|max:500',
                'telefonos' => 'required|array|min:1',
                'telefonos.*.description' => 'required|string|max:50',
                'telefonos.*.number' => ['required', 'string', new PhoneNumberRule()],
                // Coordenadas (opcional)
                'coordenadas' => 'sometimes|array',
                'coordenadas.latitud' => 'required_with:coordenadas|numeric|between:-90,90',
                'coordenadas.longitud' => 'required_with:coordenadas|numeric|between:-180,180',
                // Validación de fotos de fachada (arreglo opcional, máximo 3 imágenes)
                'fotosFachada' => 'sometimes|array|max:3',
                'fotosFachada.*' => 'image|max:2048',
                // Compatibilidad: permitir también una sola imagen bajo fotoFachada
                'fotoFachada' => 'sometimes|image|max:2048',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors()
                ], 422);
            }

            $data = $validator->validated();

            // Validaciones adicionales según tipo de cliente
            $additionalValidation = $this->validateByCustomerType($data);
            if ($additionalValidation !== true) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error de validación según tipo de cliente',
                    'errors' => $additionalValidation
                ], 422);
            }

            // Sanitizar datos
            $sanitizedData = $this->sanitizeData($data);
            // Normalizar coordenadas si vienen
            if (isset($sanitizedData['coordenadas'])) {
                $sanitizedData['coordenadas'] = [
                    'latitud' => (float) $sanitizedData['coordenadas']['latitud'],
                    'longitud' => (float) $sanitizedData['coordenadas']['longitud'],
                ];
            }

            // Verificar si el DNI ya existe
            if (Cliente::where('dni', $sanitizedData['dni'])->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El DNI ya está registrado'
                ], 409);
            }

            // Verificar si algún teléfono ya existe
            $existingPhones = [];
            foreach ($sanitizedData['telefonos'] as $telefono) {
                if (Telefono::where('number', $telefono['number'])->exists()) {
                    $existingPhones[] = $telefono['number'];
                }
            }

            if (!empty($existingPhones)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Algunos números de teléfono ya están registrados',
                    'existing_phones' => $existingPhones
                ], 409);
            }

            // Crear cliente y teléfonos en una transacción
            DB::beginTransaction();

            try {
                // Crear el cliente
                $cliente = Cliente::create([
                    'tipoCliente' => $sanitizedData['tipoCliente'],
                    'nombre' => $sanitizedData['nombre'],
                    'apellidos' => $sanitizedData['apellidos'],
                    'dni' => $sanitizedData['dni'],
                    'ruc' => $sanitizedData['ruc'] ?? null,
                    'razon_social' => $sanitizedData['razonSocial'] ?? null,
                    'direccion' => $sanitizedData['direccion'],
                    'coordenadas' => $sanitizedData['coordenadas'] ?? null,
                ]);

                // Crear los teléfonos
                foreach ($sanitizedData['telefonos'] as $telefono) {
                    Telefono::create([
                        'idCliente' => $cliente->idCliente,
                        'number' => $telefono['number'],
                        'description' => $telefono['description'],
                    ]);
                }

                // Subir y registrar fotos de fachada si se envían (arreglo de hasta 3 imágenes)
                if ($request->hasFile('fotosFachada')) {
                    $files = $request->file('fotosFachada');

                    // Validación de formato del arreglo
                    if (!is_array($files)) {
                        throw new \InvalidArgumentException('El campo fotosFachada debe ser un arreglo de archivos.');
                    }

                    // Validación de cantidad máxima (defensiva además de la regla de validación)
                    if (count($files) > 3) {
                        throw new \InvalidArgumentException('No se permiten más de 3 imágenes en fotosFachada.');
                    }

                    // Ruta física dentro del public (coherente con products)
                    $destinationPath = public_path('storage/images/fotosFachada');

                    // Crear carpeta si no existe
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }

                    foreach ($files as $file) {
                        // Validación adicional del archivo (estado de carga)
                        if (!$file->isValid()) {
                            throw new \RuntimeException('Una de las imágenes es inválida o excede el tamaño permitido.');
                        }

                        // Crear registro para obtener idFotoFachada
                        $fotoRegistro = FotoFachada::create([
                            'idCliente' => $cliente->idCliente,
                            'foto' => '',
                        ]);

                        // Nombre de archivo: idCliente_idFotoFachada.extensión
                        $extension = $file->getClientOriginalExtension();
                        $fileName = $cliente->idCliente . '_' . $fotoRegistro->idFotoFachada . '.' . $extension;

                        try {
                            // Mover el archivo
                            $file->move($destinationPath, $fileName);
                        } catch (\Exception $e) {
                            throw new \Exception('Error al guardar la imagen de fachada: ' . $e->getMessage());
                        }

                        // Guardar la URL usando la misma lógica que productos
                        $relativePath = "/images/fotosFachada/" . $fileName;
                        $fotoRegistro->foto = Storage::url($relativePath);
                        $fotoRegistro->save();
                    }
                }
                // Compatibilidad: manejo de una sola imagen bajo fotoFachada
                elseif ($request->hasFile('fotoFachada')) {
                    $file = $request->file('fotoFachada');

                    if (!$file->isValid()) {
                        throw new \RuntimeException('La imagen enviada es inválida o excede el tamaño permitido.');
                    }

                    // Ruta física dentro del public (coherente con products)
                    $destinationPath = public_path('storage/images/fotosFachada');
                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }

                    // Crear registro para obtener idFotoFachada
                    $fotoRegistro = FotoFachada::create([
                        'idCliente' => $cliente->idCliente,
                        'foto' => '',
                    ]);

                    $extension = $file->getClientOriginalExtension();
                    $fileName = $cliente->idCliente . '_' . $fotoRegistro->idFotoFachada . '.' . $extension;

                    try {
                        $file->move($destinationPath, $fileName);
                    } catch (\Exception $e) {
                        throw new \Exception('Error al guardar la imagen de fachada: ' . $e->getMessage());
                    }

                    $relativePath = "/images/fotosFachada/" . $fileName;
                    $fotoRegistro->foto = Storage::url($relativePath);
                    $fotoRegistro->save();
                }

                DB::commit();

                // Cargar las relaciones
                $cliente->load(['telefonos', 'fotosFachada']);

                return response()->json([
                    'success' => true,
                    'message' => 'Cliente creado exitosamente',
                    'data' => [
                        'cliente' => $cliente,
                        'telefonos' => $cliente->telefonos,
                        'fotosFachada' => $cliente->fotosFachada,
                    ]
                ], 201);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al crear el cliente',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actualizar un cliente existente
     */
    public function updateCustomer(Request $request, $id)
    {
        try {
            // Validar ID
            $idValidator = Validator::make(['id' => $id], [
                'id' => 'required|integer|min:1',
            ]);

            if ($idValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID inválido',
                    'errors' => $idValidator->errors(),
                ], 400);
            }

            // Cargar cliente
            $cliente = Cliente::with(['telefonos', 'fotosFachada'])->find($id);
            if (!$cliente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cliente no encontrado',
                ], 404);
            }

            // Validar payload (parcial)
            $validator = Validator::make($request->all(), [
                'tipoCliente' => 'sometimes|string|in:Minorista,Mayorista,Independiente',
                'nombre' => 'sometimes|string|min:2|max:100',
                'apellidos' => 'sometimes|string|min:2|max:100',
                'dni' => ['sometimes', 'string', new DniRule()],
                'ruc' => ['sometimes', 'nullable', 'string', new RucRule()],
                'razonSocial' => 'sometimes|nullable|string|min:5|max:200',
                'direccion' => 'sometimes|string|min:10|max:500',
                // Coordenadas (opcional)
                'coordenadas' => 'sometimes|array',
                'coordenadas.latitud' => 'required_with:coordenadas|numeric|between:-90,90',
                'coordenadas.longitud' => 'required_with:coordenadas|numeric|between:-180,180',
                // Teléfonos (reemplazo total si se envía)
                'telefonos' => 'sometimes|array',
                'telefonos.*.description' => 'required_with:telefonos|string|max:50',
                'telefonos.*.number' => ['required_with:telefonos', 'string', new PhoneNumberRule()],
                // Fotos de fachada
                'fotosFachada' => 'sometimes|array|max:3',
                'fotosFachada.*' => 'image|max:2048',
                'fotoFachada' => 'sometimes|image|max:2048',
                'fotosEliminar' => 'sometimes|array',
                'fotosEliminar.*' => 'integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Errores de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $data = $validator->validated();

            // Sanitización parcial
            if (isset($data['nombre'])) {
                $data['nombre'] = $this->sanitizeText($data['nombre']);
            }
            if (isset($data['apellidos'])) {
                $data['apellidos'] = $this->sanitizeText($data['apellidos']);
            }
            if (array_key_exists('razonSocial', $data) && $data['razonSocial'] !== null) {
                $data['razonSocial'] = $this->sanitizeText($data['razonSocial']);
            }
            if (isset($data['direccion'])) {
                $data['direccion'] = $this->sanitizeText($data['direccion']);
            }
            if (isset($data['telefonos'])) {
                foreach ($data['telefonos'] as &$tel) {
                    $tel['description'] = $this->sanitizeText($tel['description']);
                    $tel['number'] = preg_replace('/[^0-9]/', '', $tel['number']);
                }
                unset($tel);
            }
            // Normalizar coordenadas (si vienen)
            if (isset($data['coordenadas'])) {
                $data['coordenadas'] = [
                    'latitud' => (float) $data['coordenadas']['latitud'],
                    'longitud' => (float) $data['coordenadas']['longitud'],
                ];
            }

            // Unicidad DNI (si se envía)
            if (isset($data['dni'])) {
                $dniExiste = Cliente::where('dni', $data['dni'])
                    ->where('idCliente', '!=', $cliente->idCliente)
                    ->exists();
                if ($dniExiste) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El DNI ya está registrado',
                    ], 409);
                }
            }

            // Unicidad teléfonos (si se envían)
            if (isset($data['telefonos'])) {
                $existingPhones = [];
                foreach ($data['telefonos'] as $telefono) {
                    $exists = Telefono::where('number', $telefono['number'])
                        ->where('idCliente', '!=', $cliente->idCliente)
                        ->exists();
                    if ($exists) {
                        $existingPhones[] = $telefono['number'];
                    }
                }
                if (!empty($existingPhones)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Algunos números de teléfono ya están registrados',
                        'existing_phones' => $existingPhones,
                    ], 409);
                }
            }

            // Validación previa de fotos a eliminar y límite total
            $deleteIds = $data['fotosEliminar'] ?? [];
            $toDeleteCount = 0;
            foreach ($deleteIds as $fid) {
                $foto = FotoFachada::where('idFotoFachada', $fid)
                    ->where('idCliente', $cliente->idCliente)
                    ->first();
                if (!$foto) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Foto de fachada inválida para eliminación',
                    ], 400);
                }
                $toDeleteCount++;
            }

            $existingPhotosCount = FotoFachada::where('idCliente', $cliente->idCliente)->count();
            $newFilesCount = 0;
            if ($request->hasFile('fotosFachada')) {
                $files = $request->file('fotosFachada');
                if (!is_array($files)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El campo fotosFachada debe ser un arreglo de archivos.',
                    ], 422);
                }
                $newFilesCount = count($files);
            } elseif ($request->hasFile('fotoFachada')) {
                $newFilesCount = 1;
            }

            if (($existingPhotosCount - $toDeleteCount + $newFilesCount) > 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se permiten más de 3 imágenes de fachada por cliente',
                ], 422);
            }

            DB::beginTransaction();
            try {
                // Actualizar campos del cliente presentes
                $updateData = [];
                if (isset($data['tipoCliente'])) $updateData['tipoCliente'] = $data['tipoCliente'];
                if (isset($data['nombre'])) $updateData['nombre'] = $data['nombre'];
                if (isset($data['apellidos'])) $updateData['apellidos'] = $data['apellidos'];
                if (isset($data['dni'])) $updateData['dni'] = $data['dni'];
                if (array_key_exists('ruc', $data)) $updateData['ruc'] = $data['ruc'];
                if (array_key_exists('razonSocial', $data)) $updateData['razon_social'] = $data['razonSocial'];
                if (isset($data['direccion'])) $updateData['direccion'] = $data['direccion'];
                if (isset($data['coordenadas'])) $updateData['coordenadas'] = $data['coordenadas'];

                if (!empty($updateData)) {
                    $cliente->update($updateData);
                }

                // Reemplazo total de teléfonos si se envía el arreglo
                if (isset($data['telefonos'])) {
                    Telefono::where('idCliente', $cliente->idCliente)->delete();
                    foreach ($data['telefonos'] as $telefono) {
                        Telefono::create([
                            'idCliente' => $cliente->idCliente,
                            'number' => $telefono['number'],
                            'description' => $telefono['description'],
                        ]);
                    }
                }

                // Eliminar fotos seleccionadas
                foreach ($deleteIds as $fid) {
                    $foto = FotoFachada::where('idFotoFachada', $fid)
                        ->where('idCliente', $cliente->idCliente)
                        ->first();
                    if ($foto) {
                        $basename = basename($foto->foto);
                        $path = public_path('storage/images/fotosFachada/' . $basename);
                        if (file_exists($path)) {
                            @unlink($path);
                        }
                        $foto->delete();
                    }
                }

                // Agregar nuevas fotos
                $destinationPath = public_path('storage/images/fotosFachada');
                if (!file_exists($destinationPath)) {
                    mkdir($destinationPath, 0755, true);
                }

                if ($request->hasFile('fotosFachada')) {
                    foreach ($request->file('fotosFachada') as $file) {
                        if (!$file->isValid()) {
                            throw new \RuntimeException('Una de las imágenes es inválida o excede el tamaño permitido.');
                        }
                        $fotoRegistro = FotoFachada::create([
                            'idCliente' => $cliente->idCliente,
                            'foto' => '',
                        ]);
                        $extension = $file->getClientOriginalExtension();
                        $fileName = $cliente->idCliente . '_' . $fotoRegistro->idFotoFachada . '.' . $extension;
                        try {
                            $file->move($destinationPath, $fileName);
                        } catch (\Exception $e) {
                            throw new \Exception('Error al guardar la imagen de fachada: ' . $e->getMessage());
                        }
                        $relativePath = "/images/fotosFachada/" . $fileName;
                        $fotoRegistro->foto = Storage::url($relativePath);
                        $fotoRegistro->save();
                    }
                } elseif ($request->hasFile('fotoFachada')) {
                    $file = $request->file('fotoFachada');
                    if (!$file->isValid()) {
                        throw new \RuntimeException('La imagen enviada es inválida o excede el tamaño permitido.');
                    }
                    $fotoRegistro = FotoFachada::create([
                        'idCliente' => $cliente->idCliente,
                        'foto' => '',
                    ]);
                    $extension = $file->getClientOriginalExtension();
                    $fileName = $cliente->idCliente . '_' . $fotoRegistro->idFotoFachada . '.' . $extension;
                    try {
                        $file->move($destinationPath, $fileName);
                    } catch (\Exception $e) {
                        throw new \Exception('Error al guardar la imagen de fachada: ' . $e->getMessage());
                    }
                    $relativePath = "/images/fotosFachada/" . $fileName;
                    $fotoRegistro->foto = Storage::url($relativePath);
                    $fotoRegistro->save();
                }

                DB::commit();

                // Recargar relaciones y responder
                $cliente->load(['telefonos', 'fotosFachada']);
                return response()->json([
                    'success' => true,
                    'message' => 'Cliente actualizado exitosamente',
                    'data' => [
                        'cliente' => $cliente,
                        'telefonos' => $cliente->telefonos,
                        'fotosFachada' => $cliente->fotosFachada,
                    ],
                ], 200);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar el cliente',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }

    /**
     * Eliminar un cliente y sus recursos asociados (teléfonos y fotos de fachada)
     */
    public function destroyCustomer($id)
    {
        try {
            // Validar ID
            $idValidator = Validator::make(['id' => $id], [
                'id' => 'required|integer|min:1',
            ]);

            if ($idValidator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID inválido',
                    'errors' => $idValidator->errors(),
                ], 400);
            }

            // Buscar cliente
            $cliente = Cliente::find($id);
            if (!$cliente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cliente no encontrado',
                ], 404);
            }

            DB::beginTransaction();
            try {
                // Eliminar fotos de fachada (archivo físico y registro)
                $fotos = FotoFachada::where('idCliente', $cliente->idCliente)->get();
                foreach ($fotos as $foto) {
                    // La columna 'foto' almacena una URL tipo "/storage/images/fotosFachada/<archivo>"
                    $basename = basename($foto->foto);
                    $path = public_path('storage/images/fotosFachada/' . $basename);
                    if (file_exists($path)) {
                        @unlink($path);
                    }
                    $foto->delete();
                }

                // Eliminar teléfonos asociados
                Telefono::where('idCliente', $cliente->idCliente)->delete();

                // Eliminar cliente
                $cliente->delete();

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Cliente eliminado exitosamente',
                ], 200);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar el cliente',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal Server Error',
            ], 500);
        }
    }

    /**
     * Validaciones adicionales según el tipo de cliente
     */
    private function validateByCustomerType(array $data)
    {
        // A partir de la nueva lógica: RUC y razón social son opcionales
        // para todos los tipos de cliente y no tienen validaciones cruzadas.
        // Se mantienen las reglas de validación individuales ya definidas
        // en el validador principal (formato, longitud, etc.).
        return true;
    }

    /**
     * Sanitizar datos de entrada
     */
    private function sanitizeData(array $data): array
    {
        // Sanitizar campos de texto
        $data['nombre'] = $this->sanitizeText($data['nombre']);
        $data['apellidos'] = $this->sanitizeText($data['apellidos']);
        $data['direccion'] = $this->sanitizeText($data['direccion']);
        
        if (!empty($data['razonSocial'])) {
            $data['razonSocial'] = $this->sanitizeText($data['razonSocial']);
        }

        // Sanitizar teléfonos
        foreach ($data['telefonos'] as &$telefono) {
            $telefono['description'] = $this->sanitizeText($telefono['description']);
            $telefono['number'] = preg_replace('/[^0-9]/', '', $telefono['number']);
        }

        return $data;
    }

    /**
     * Sanitizar texto para prevenir inyección
     */
    private function sanitizeText(string $text): string
    {
        // Eliminar espacios múltiples
        $text = preg_replace('/\s+/', ' ', $text);
        
        // Eliminar caracteres especiales peligrosos
        $text = strip_tags($text);
        
        // Trim espacios
        $text = trim($text);
        
        return $text;
    }
}