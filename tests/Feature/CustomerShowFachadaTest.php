<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\FotoFachada;
use App\Models\Telefono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerShowFachadaTest extends TestCase
{
    use RefreshDatabase;

    private function makeCliente(): Cliente
    {
        return Cliente::create([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Scott',
            'apellidos' => 'Palomino',
            'dni' => '80705961',
            'direccion' => 'Sector 2 Grupo 16 Manzana G Lote 20',
        ]);
    }

    public function test_show_returns_fotos_fachada_multiple(): void
    {
        $cliente = $this->makeCliente();
        Telefono::create([
            'idCliente' => $cliente->idCliente,
            'number' => '987731753',
            'description' => 'Telefono de Oficina',
        ]);

        $f1 = FotoFachada::create([
            'idCliente' => $cliente->idCliente,
            'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_1.jpg',
        ]);
        $f2 = FotoFachada::create([
            'idCliente' => $cliente->idCliente,
            'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_2.jpg',
        ]);

        $response = $this->getJson('/api/customers/' . $cliente->idCliente);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    'idCliente', 'nombre', 'apellidos', 'tipoCliente', 'dni', 'ruc', 'razonSocial', 'direccion',
                    'telefonos' => [['idTelefono', 'numero', 'description']],
                    'fotosFachada' => [[
                        'idFotoFachada', 'idCliente', 'foto', 'created_at', 'updated_at'
                    ]],
                    'created_at', 'updated_at'
                ],
                'success'
            ]);

        $jsonFotos = $response->json('data.fotosFachada');
        $this->assertCount(2, $jsonFotos);
        $this->assertEquals(basename($f1->foto), $jsonFotos[0]['foto']);
        $this->assertEquals(basename($f2->foto), $jsonFotos[1]['foto']);
        $this->assertNotEmpty($jsonFotos[0]['created_at']);
        $this->assertNotEmpty($jsonFotos[1]['updated_at']);
    }

    public function test_show_returns_fotos_fachada_single(): void
    {
        $cliente = $this->makeCliente();
        FotoFachada::create([
            'idCliente' => $cliente->idCliente,
            'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_1.jpg',
        ]);

        $response = $this->getJson('/api/customers/' . $cliente->idCliente);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $jsonFotos = $response->json('data.fotosFachada');
        $this->assertIsArray($jsonFotos);
        $this->assertCount(1, $jsonFotos);
        $this->assertEquals($cliente->idCliente, $jsonFotos[0]['idCliente']);
    }

    public function test_show_returns_empty_array_when_no_fotos(): void
    {
        $cliente = $this->makeCliente();

        $response = $this->getJson('/api/customers/' . $cliente->idCliente);
        $response->assertStatus(200)
                 ->assertJsonPath('success', true);

        $jsonFotos = $response->json('data.fotosFachada');
        $this->assertIsArray($jsonFotos);
        $this->assertCount(0, $jsonFotos, 'Debe devolver arreglo vacío cuando no hay fotos');
    }
}