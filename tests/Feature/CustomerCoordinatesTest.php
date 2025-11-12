<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    private function baseCustomerData(array $overrides = []): array
    {
        return array_merge([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '12345678',
            'direccion' => 'Calle Falsa 123, Ciudad',
            'telefonos' => [
                ['description' => 'Principal', 'number' => '987654321'],
            ],
        ], $overrides);
    }

    public function test_create_customer_with_coordinates(): void
    {
        $payload = $this->baseCustomerData([
            'coordenadas' => [
                'latitud' => -34.603722,
                'longitud' => -58.381592,
            ],
        ]);

        $res = $this->postJson('/api/customers/create', $payload);
        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'cliente' => [
                        'idCliente', 'nombre', 'apellidos', 'direccion', 'coordenadas'
                    ]
                ]
            ])
            ->assertJsonPath('data.cliente.coordenadas.latitud', -34.603722)
            ->assertJsonPath('data.cliente.coordenadas.longitud', -58.381592);
    }

    public function test_update_customer_coordinates(): void
    {
        $cliente = Cliente::create([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente',
            'apellidos' => 'Inicial',
            'dni' => '87654321',
            'direccion' => 'Dirección 456',
        ]);

        $res = $this->putJson('/api/customers/' . $cliente->idCliente, [
            'coordenadas' => [
                'latitud' => 10.5,
                'longitud' => -20.75,
            ],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.cliente.coordenadas.latitud', 10.5)
            ->assertJsonPath('data.cliente.coordenadas.longitud', -20.75);
    }

    public function test_index_includes_coordinates_in_format(): void
    {
        // Uno con coordenadas
        $resCreate = $this->postJson('/api/customers/create', $this->baseCustomerData([
            'coordenadas' => ['latitud' => 1.23, 'longitud' => 4.56],
        ]));
        $resCreate->assertStatus(201);

        // Otro sin coordenadas (evitar conflictos de DNI/teléfono)
        $resCreate2 = $this->postJson('/api/customers/create', $this->baseCustomerData([
            'dni' => '12345679',
            'telefonos' => [
                ['description' => 'Secundario', 'number' => '987654320'],
            ],
        ]));
        $resCreate2->assertStatus(201);

        $res = $this->getJson('/api/customers');
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'data' => [
                        ['idCliente', 'nombre', 'coordenadas']
                    ],
                    'links', 'meta'
                ]
            ]);

        $firstCoord = data_get($res->json(), 'data.data.0.coordenadas');
        $secondCoord = data_get($res->json(), 'data.data.1.coordenadas');
        $this->assertEquals(['latitud' => 1.23, 'longitud' => 4.56], $firstCoord);
        $this->assertNull($secondCoord);
    }

    public function test_validation_rejects_invalid_coordinates(): void
    {
        $cliente = Cliente::create([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente',
            'apellidos' => 'Inicial',
            'dni' => '11223344',
            'direccion' => 'Dirección 789',
        ]);

        // Latitud fuera de rango
        $res = $this->putJson('/api/customers/' . $cliente->idCliente, [
            'coordenadas' => ['latitud' => 200, 'longitud' => 0],
        ]);
        $res->assertStatus(422);

        // Longitud fuera de rango
        $res2 = $this->putJson('/api/customers/' . $cliente->idCliente, [
            'coordenadas' => ['latitud' => 0, 'longitud' => 400],
        ]);
        $res2->assertStatus(422);
    }
}