<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Telefono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCreationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful customer creation with complete data
     */
    public function test_successful_customer_creation_minorista()
    {
        $customerData = [
            'tipoCliente' => 'Minorista',
            'nombre' => 'Javier',
            'apellidos' => 'Pérez Gómez',
            'dni' => '78945612',
            'ruc' => '10789456123',
            'razonSocial' => 'Javier Pérez Servicios E.I.R.L.',
            'direccion' => 'Av. Las Flores 123, San Martín de Porres',
            'telefonos' => [
                [
                    'description' => 'Móvil Personal',
                    'number' => '987654321'
                ],
                [
                    'description' => 'Móvil de Emergencia',
                    'number' => '999888777'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Cliente creado exitosamente'
                 ]);

        // Verificar que el cliente fue creado
        $this->assertDatabaseHas('cliente', [
            'dni' => '78945612',
            'nombre' => 'Javier',
            'tipoCliente' => 'Minorista'
        ]);

        // Verificar que los teléfonos fueron creados
        $this->assertDatabaseHas('telefono', [
            'number' => '987654321',
            'description' => 'Móvil Personal'
        ]);
    }

    /**
     * Test customer creation for Mayorista (requires RUC and razonSocial)
     */
    public function test_successful_customer_creation_mayorista()
    {
        $customerData = [
            'tipoCliente' => 'Mayorista',
            'nombre' => 'Carlos',
            'apellidos' => 'Rodríguez López',
            'dni' => '12345678',
            'ruc' => '20123456789',
            'razonSocial' => 'Importaciones Rodríguez S.A.C.',
            'direccion' => 'Av. Industrial 456, Lima',
            'telefonos' => [
                [
                    'description' => 'Oficina Principal',
                    'number' => '912345678'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Cliente creado exitosamente'
                 ]);
    }

    /**
     * Test validation errors for missing required fields
     */
    public function test_validation_errors_missing_required_fields()
    {
        $invalidData = [
            // Missing tipoCliente
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '12345678',
            'direccion' => 'Calle Principal 123',
            'telefonos' => [
                [
                    'description' => 'Móvil',
                    'number' => '987654321'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $invalidData);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Errores de validación'
                 ]);
    }

    /**
     * Test validation error for invalid DNI format
     */
    public function test_validation_error_invalid_dni()
    {
        $customerData = [
            'tipoCliente' => 'Minorista',
            'nombre' => 'Javier',
            'apellidos' => 'Pérez Gómez',
            'dni' => '1234567', // 7 dígitos en lugar de 8
            'direccion' => 'Av. Las Flores 123, San Martín de Porres',
            'telefonos' => [
                [
                    'description' => 'Móvil Personal',
                    'number' => '987654321'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['dni']);
    }

    /**
     * Test validation error for Mayorista without RUC
     */
    public function test_validation_error_mayorista_without_ruc()
    {
        $customerData = [
            'tipoCliente' => 'Mayorista',
            'nombre' => 'Carlos',
            'apellidos' => 'Rodríguez López',
            'dni' => '12345678',
            // Missing RUC
            'razonSocial' => 'Importaciones Rodríguez S.A.C.',
            'direccion' => 'Av. Industrial 456, Lima',
            'telefonos' => [
                [
                    'description' => 'Oficina Principal',
                    'number' => '912345678'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(422)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Error de validación según tipo de cliente'
                 ])
                 ->assertJsonPath('errors.ruc', ['El RUC es obligatorio para clientes Mayoristas']);
    }

    /**
     * Test validation error for duplicate DNI
     */
    public function test_validation_error_duplicate_dni()
    {
        // Crear un cliente existente
        Cliente::create([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente Existente',
            'apellidos' => 'Apellido Existente',
            'dni' => '12345678',
            'direccion' => 'Dirección Existente'
        ]);

        $customerData = [
            'tipoCliente' => 'Minorista',
            'nombre' => 'Nuevo Cliente',
            'apellidos' => 'Nuevo Apellido',
            'dni' => '12345678', // Mismo DNI
            'direccion' => 'Nueva Dirección',
            'telefonos' => [
                [
                    'description' => 'Móvil',
                    'number' => '987654321'
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(409)
                 ->assertJson([
                     'success' => false,
                     'message' => 'El DNI ya está registrado'
                 ]);
    }

    /**
     * Test validation error for duplicate phone numbers
     */
    public function test_validation_error_duplicate_phone()
    {
        // Crear un cliente y teléfono existente
        $existingCliente = Cliente::create([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente Existente',
            'apellidos' => 'Apellido Existente',
            'dni' => '12345678',
            'direccion' => 'Dirección Existente'
        ]);

        Telefono::create([
            'idCliente' => $existingCliente->idCliente,
            'number' => '987654321',
            'description' => 'Móvil Existente'
        ]);

        $customerData = [
            'tipoCliente' => 'Minorista',
            'nombre' => 'Nuevo Cliente',
            'apellidos' => 'Nuevo Apellido',
            'dni' => '87654321',
            'direccion' => 'Nueva Dirección',
            'telefonos' => [
                [
                    'description' => 'Móvil Nuevo',
                    'number' => '987654321' // Mismo número
                ]
            ]
        ];

        $response = $this->postJson('/api/customers/create', $customerData);

        $response->assertStatus(409)
                 ->assertJson([
                     'success' => false,
                     'message' => 'Algunos números de teléfono ya están registrados'
                 ]);
    }
}