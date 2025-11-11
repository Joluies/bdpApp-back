<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Telefono;
use App\Models\FotoFachada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerDestroyTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(array $overrides = []): Cliente
    {
        $data = array_merge([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente',
            'apellidos' => 'Prueba',
            'dni' => '55555555',
            'direccion' => 'Dirección de prueba 123',
        ], $overrides);

        return Cliente::create($data);
    }

    private function addPhone(Cliente $cliente, string $number, string $description = 'Tel'): Telefono
    {
        return Telefono::create([
            'idCliente' => $cliente->idCliente,
            'number' => $number,
            'description' => $description,
        ]);
    }

    private function addPhotoWithPhysicalFile(Cliente $cliente, string $suffix = '1'): FotoFachada
    {
        // Asegurar directorio físico
        $dir = public_path('storage/images/fotosFachada');
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }

        // Simular archivo físico y registro
        $filename = $cliente->idCliente . '_' . $suffix . '.jpg';
        $path = $dir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($path, 'dummy');

        return FotoFachada::create([
            'idCliente' => $cliente->idCliente,
            'foto' => '/storage/images/fotosFachada/' . $filename,
        ]);
    }

    public function test_destroy_success_deletes_customer_phones_photos_and_files(): void
    {
        $cliente = $this->makeCustomer(['dni' => '66666666']);
        $this->addPhone($cliente, '987654321', 'Principal');
        $this->addPhone($cliente, '912345678', 'Secundario');

        // Crear 2 fotos con archivos físicos
        $foto1 = $this->addPhotoWithPhysicalFile($cliente, '100');
        $foto2 = $this->addPhotoWithPhysicalFile($cliente, '200');

        // Verificar archivos existen antes
        $this->assertTrue(file_exists(public_path('storage/images/fotosFachada/' . basename($foto1->foto))));
        $this->assertTrue(file_exists(public_path('storage/images/fotosFachada/' . basename($foto2->foto))));

        // Ejecutar DELETE
        $response = $this->delete('/api/customers/' . $cliente->idCliente);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Cliente eliminado exitosamente',
            ]);

        // Validar DB
        $this->assertDatabaseMissing('cliente', ['idCliente' => $cliente->idCliente]);
        $this->assertDatabaseMissing('telefono', ['idCliente' => $cliente->idCliente]);
        $this->assertDatabaseMissing('foto_fachada', ['idCliente' => $cliente->idCliente]);

        // Validar archivos físicos eliminados
        $this->assertFalse(file_exists(public_path('storage/images/fotosFachada/' . basename($foto1->foto))));
        $this->assertFalse(file_exists(public_path('storage/images/fotosFachada/' . basename($foto2->foto))));
    }

    public function test_destroy_invalid_id_returns_400(): void
    {
        $response = $this->delete('/api/customers/0');
        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'ID inválido',
            ]);
    }

    public function test_destroy_not_found_returns_404(): void
    {
        $response = $this->delete('/api/customers/999999');
        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Cliente no encontrado',
            ]);
    }
}