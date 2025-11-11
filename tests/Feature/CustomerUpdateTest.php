<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Telefono;
use App\Models\FotoFachada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CustomerUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function makeCustomer(array $overrides = []): Cliente
    {
        $data = array_merge([
            'tipoCliente' => 'Minorista',
            'nombre' => 'Cliente',
            'apellidos' => 'Inicial',
            'dni' => '12345678',
            'direccion' => 'Dirección inicial 123',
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

    private function makeImageUpload(string $name = 'img.png'): UploadedFile
    {
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFGwJX6uUYkQAAAABJRU5ErkJggg==';
        $binary = base64_decode($base64);
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('img_', true) . '.png';
        file_put_contents($tmpPath, $binary);
        return new UploadedFile($tmpPath, $name, 'image/png', null, true);
    }

    public function test_update_partial_fields_without_phones(): void
    {
        $cliente = $this->makeCustomer();
        $this->addPhone($cliente, '987654321', 'Principal');
        $this->addPhone($cliente, '912345678', 'Trabajo');

        $payload = [
            'nombre' => 'Cliente Mod',
            'direccion' => 'Dirección nueva 456',
        ];

        $response = $this->putJson('/api/customers/' . $cliente->idCliente, $payload);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Cliente actualizado exitosamente',
            ]);

        $this->assertDatabaseHas('cliente', [
            'idCliente' => $cliente->idCliente,
            'nombre' => 'Cliente Mod',
            'direccion' => 'Dirección nueva 456',
        ]);

        // Teléfonos no se tocan si no se envían
        $this->assertDatabaseCount('telefono', 2);
        $this->assertDatabaseHas('telefono', ['idCliente' => $cliente->idCliente, 'number' => '987654321']);
        $this->assertDatabaseHas('telefono', ['idCliente' => $cliente->idCliente, 'number' => '912345678']);
    }

    public function test_update_with_phone_replacement(): void
    {
        $cliente = $this->makeCustomer(['dni' => '87654321']);
        $this->addPhone($cliente, '987654321', 'Principal');
        $this->addPhone($cliente, '912345678', 'Trabajo');

        $payload = [
            'telefonos' => [
                ['description' => 'Secundario', 'number' => '900111222'],
            ],
        ];

        $response = $this->patch('/api/customers/' . $cliente->idCliente, $payload);
        $response->assertStatus(200);

        // Debe existir solo el nuevo teléfono
        $this->assertDatabaseMissing('telefono', ['idCliente' => $cliente->idCliente, 'number' => '987654321']);
        $this->assertDatabaseMissing('telefono', ['idCliente' => $cliente->idCliente, 'number' => '912345678']);
        $this->assertDatabaseHas('telefono', ['idCliente' => $cliente->idCliente, 'number' => '900111222']);
    }

    public function test_update_conflict_duplicate_dni(): void
    {
        $clienteA = $this->makeCustomer(['dni' => '11111111', 'nombre' => 'A']);
        $clienteB = $this->makeCustomer(['dni' => '22222222', 'nombre' => 'B']);

        $response = $this->putJson('/api/customers/' . $clienteB->idCliente, ['dni' => '11111111']);
        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'El DNI ya está registrado',
            ]);
    }

    public function test_update_conflict_duplicate_phone_number(): void
    {
        $clienteA = $this->makeCustomer(['dni' => '11111111', 'nombre' => 'A']);
        $clienteB = $this->makeCustomer(['dni' => '22222222', 'nombre' => 'B']);

        $this->addPhone($clienteA, '987654321', 'Principal');
        $this->addPhone($clienteB, '912345678', 'Sec');

        // Intentar reemplazar por un número que ya está en otro cliente
        $payload = [
            'telefonos' => [
                ['description' => 'Nuevo', 'number' => '987654321'],
            ],
        ];

        $response = $this->patch('/api/customers/' . $clienteB->idCliente, $payload);
        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'Algunos números de teléfono ya están registrados',
            ]);
    }

    public function test_update_photos_limit_enforced(): void
    {
        $cliente = $this->makeCustomer(['dni' => '33333333']);
        // Simular 2 fotos existentes
        FotoFachada::create(['idCliente' => $cliente->idCliente, 'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_1.jpg']);
        FotoFachada::create(['idCliente' => $cliente->idCliente, 'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_2.jpg']);

        // Intentar agregar 2 nuevas (2 existentes + 2 nuevas = 4 > 3)
        $file1 = $this->makeImageUpload('new1.png');
        $file2 = $this->makeImageUpload('new2.png');
        $payload = [
            'fotosFachada' => [$file1, $file2],
        ];

        $response = $this->patch('/api/customers/' . $cliente->idCliente, $payload);
        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'No se permiten más de 3 imágenes de fachada por cliente',
            ]);
    }

    public function test_update_photos_delete_and_add(): void
    {
        $cliente = $this->makeCustomer(['dni' => '44444444']);
        // Crear una foto existente
        $foto = FotoFachada::create([
            'idCliente' => $cliente->idCliente,
            'foto' => '/storage/images/fotosFachada/' . $cliente->idCliente . '_100.jpg',
        ]);

        // Agregar una nueva y eliminar la existente
        $newFile = $this->makeImageUpload('new.png');
        $payload = [
            'fotosEliminar' => [$foto->idFotoFachada],
            'fotoFachada' => $newFile,
        ];

        $response = $this->patch('/api/customers/' . $cliente->idCliente, $payload);
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Cliente actualizado exitosamente',
            ]);

        // La foto vieja debe eliminarse
        $this->assertDatabaseMissing('foto_fachada', [
            'idFotoFachada' => $foto->idFotoFachada,
        ]);

        // Debe existir al menos una nueva foto para el cliente
        $nueva = FotoFachada::where('idCliente', $cliente->idCliente)->latest('idFotoFachada')->first();
        $this->assertNotNull($nueva);
        $this->assertStringContainsString('/storage/images/fotosFachada/', $nueva->foto);

        // Verificar archivo físico
        $filename = basename($nueva->foto);
        $expectedPath = public_path('storage/images/fotosFachada/' . $filename);
        $this->assertTrue(file_exists($expectedPath), 'El archivo físico debe existir tras la actualización');
    }
}