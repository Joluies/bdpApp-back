<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\FotoFachada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FotoFachadaTest extends TestCase
{
    use RefreshDatabase;

    private function validCustomerPayload(): array
    {
        return [
            'tipoCliente' => 'Minorista',
            'nombre' => 'Juan',
            'apellidos' => 'Pérez',
            'dni' => '12345678',
            'direccion' => 'Calle Falsa 1234, Ciudad',
            'telefonos' => [
                ['description' => 'Principal', 'number' => '987654321'],
            ],
        ];
    }

    private function makeImageUpload(string $name = 'fachada.png'): UploadedFile
    {
        // PNG 1x1 pixel en base64 (válido)
        $base64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR4nGP4z8DwHwAFGwJX6uUYkQAAAABJRU5ErkJggg==';
        $binary = base64_decode($base64);
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('img_', true) . '.png';
        file_put_contents($tmpPath, $binary);
        return new UploadedFile($tmpPath, $name, 'image/png', null, true);
    }

    public function test_crea_registro_foto_fachada_y_archivo_en_directorio(): void
    {
        $file = $this->makeImageUpload('fachada.png');

        $payload = $this->validCustomerPayload();
        $payload['fotoFachada'] = $file;

        $response = $this->post('/api/customers/create', $payload);

        $response->assertStatus(201);
        $json = $response->json('data');

        $clienteId = $json['cliente']['idCliente'] ?? null;
        $this->assertNotNull($clienteId, 'idCliente debe existir en la respuesta');

        // Verificar asociación y archivo
        $foto = FotoFachada::where('idCliente', $clienteId)->first();
        $this->assertNotNull($foto, 'Debe crearse un registro en foto_fachada');
        $this->assertNotEmpty($foto->foto, 'La ruta de la foto debe guardarse');

        // Derivar el nombre de archivo desde la URL
        // Storage::url('/images/fotosFachada/<filename>') => '/storage/images/fotosFachada/<filename>'
        $url = $foto->foto; // e.g. /storage/images/fotosFachada/123_456.jpg
        $this->assertStringContainsString('/storage/images/fotosFachada/', $url);

        $filename = basename($url);
        $expectedPath = public_path('storage/images/fotosFachada/' . $filename);
        $this->assertTrue(file_exists($expectedPath), 'El archivo físico debe existir en el directorio esperado');
    }

    public function test_validacion_tipo_de_archivo_invalido(): void
    {
        $file = UploadedFile::fake()->create('archivo.pdf', 10, 'application/pdf');

        $payload = $this->validCustomerPayload();
        $payload['fotoFachada'] = $file;

        $response = $this->post('/api/customers/create', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['success', 'message', 'errors' => ['fotoFachada']]);
    }

    public function test_validacion_tamano_maximo_superado(): void
    {
        // Crear imagen con tamaño > 2MB
        $largeContent = random_bytes(3 * 1024 * 1024); // 3MB
        $tmpPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('img_', true) . '.png';
        file_put_contents($tmpPath, $largeContent);
        $file = new UploadedFile($tmpPath, 'grande.png', 'image/png', null, true);

        $payload = $this->validCustomerPayload();
        $payload['fotoFachada'] = $file;

        $response = $this->post('/api/customers/create', $payload);

        $response->assertStatus(422);
        $response->assertJsonStructure(['success', 'message', 'errors' => ['fotoFachada']]);
    }

    public function test_asociacion_correcta_entre_foto_y_cliente(): void
    {
        $file = $this->makeImageUpload('fachada.png');

        $payload = $this->validCustomerPayload();
        $payload['fotoFachada'] = $file;

        $response = $this->post('/api/customers/create', $payload);
        $response->assertStatus(201);

        $json = $response->json('data');
        $clienteId = $json['cliente']['idCliente'] ?? null;

        $foto = FotoFachada::where('idCliente', $clienteId)->first();
        $this->assertNotNull($foto);
        $this->assertEquals($clienteId, $foto->idCliente);
    }

    public function test_manejo_de_error_con_archivo_invalido(): void
    {
        // Nombre de campo con archivo inválido asegurará 422
        $file = UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream');

        $payload = $this->validCustomerPayload();
        $payload['fotoFachada'] = $file;

        $response = $this->post('/api/customers/create', $payload);
        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }
}