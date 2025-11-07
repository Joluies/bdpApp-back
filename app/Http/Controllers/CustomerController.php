<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Telefono;
use App\Rules\DniRule;
use App\Rules\PhoneNumberRule;
use App\Rules\RucRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CustomerController extends Controller
{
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
                ]);

                // Crear los teléfonos
                foreach ($sanitizedData['telefonos'] as $telefono) {
                    Telefono::create([
                        'idCliente' => $cliente->idCliente,
                        'number' => $telefono['number'],
                        'description' => $telefono['description'],
                    ]);
                }

                DB::commit();

                // Cargar la relación de teléfonos
                $cliente->load('telefonos');

                return response()->json([
                    'success' => true,
                    'message' => 'Cliente creado exitosamente',
                    'data' => [
                        'cliente' => $cliente,
                        'telefonos' => $cliente->telefonos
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
     * Validaciones adicionales según el tipo de cliente
     */
    private function validateByCustomerType(array $data)
    {
        $errors = [];

        switch ($data['tipoCliente']) {
            case 'Mayorista':
                if (empty($data['ruc'])) {
                    $errors['ruc'] = ['El RUC es obligatorio para clientes Mayoristas'];
                }
                if (empty($data['razonSocial'])) {
                    $errors['razonSocial'] = ['La Razón Social es obligatoria para clientes Mayoristas'];
                }
                break;

            case 'Minorista':
            case 'Independiente':
                // RUC y Razón Social son opcionales, pero si se proporcionan deben ser válidos
                if (!empty($data['ruc']) && empty($data['razonSocial'])) {
                    $errors['razonSocial'] = ['Si proporciona RUC, debe proporcionar también la Razón Social'];
                }
                if (empty($data['ruc']) && !empty($data['razonSocial'])) {
                    $errors['ruc'] = ['Si proporciona Razón Social, debe proporcionar también el RUC'];
                }
                break;
        }

        return empty($errors) ? true : $errors;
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