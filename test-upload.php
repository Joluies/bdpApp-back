<?php
/**
 * Script de prueba rápida para verificar configuración de almacenamiento
 * Coloca este archivo en la raíz del proyecto
 */

// Cargar autoloader
require __DIR__ . '/vendor/autoload.php';

// Cargar configuración de Laravel
$app = require __DIR__ . '/bootstrap/app.php';

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

// Inicializar la aplicación
$app->make('Illuminate\Contracts\Http\Kernel')->handle(
    $request = \Illuminate\Http\Request::capture()
);

echo "=== TEST DE CONFIGURACIÓN DE ALMACENAMIENTO ===\n\n";

// Test 1: Verificar configuración del disco 'local'
echo "1. CONFIGURACIÓN DEL DISCO 'LOCAL':\n";
try {
    $disk = Storage::disk('local');
    echo "   ✓ Disco 'local' disponible\n";
    
    $root = config('filesystems.disks.local.root');
    echo "   - Root: " . $root . "\n";
    echo "   - Root existe: " . (is_dir($root) ? 'SÍ' : 'NO') . "\n";
    echo "   - Root escribible: " . (is_writable($root) ? 'SÍ' : 'NO') . "\n";
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n2. CREAR CARPETA 'IMG':\n";
try {
    if (!Storage::disk('local')->exists('img')) {
        // Crear directorio
        @mkdir(storage_path('app/img'), 0755, true);
        echo "   ✓ Carpeta 'img' creada/verificada\n";
    } else {
        echo "   ✓ Carpeta 'img' ya existe\n";
    }
    
    $imgPath = storage_path('app/img');
    echo "   - Path: " . $imgPath . "\n";
    echo "   - Existe: " . (is_dir($imgPath) ? 'SÍ' : 'NO') . "\n";
    echo "   - Escribible: " . (is_writable($imgPath) ? 'SÍ' : 'NO') . "\n";
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n3. CREAR ARCHIVO DE PRUEBA:\n";
try {
    $testFile = 'test-' . time() . '.txt';
    $content = 'Prueba de escritura - ' . date('Y-m-d H:i:s');
    
    Storage::disk('local')->put('img/' . $testFile, $content);
    echo "   ✓ Archivo creado: " . $testFile . "\n";
    
    // Verificar que existe
    if (Storage::disk('local')->exists('img/' . $testFile)) {
        echo "   ✓ Archivo verificado en almacenamiento\n";
        
        // Obtener contenido
        $stored = Storage::disk('local')->get('img/' . $testFile);
        echo "   - Contenido: " . $stored . "\n";
        
        // Eliminar
        Storage::disk('local')->delete('img/' . $testFile);
        echo "   ✓ Archivo eliminado correctamente\n";
    }
} catch (\Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n4. URL DEL ALMACENAMIENTO:\n";
$appUrl = config('app.url');
echo "   - APP_URL: " . $appUrl . "\n";
echo "   - URL de storage: " . $appUrl . '/storage' . "\n";

echo "\n5. VERIFICAR LOGS:\n";
$logsPath = storage_path('logs');
echo "   - Path: " . $logsPath . "\n";
echo "   - Existe: " . (is_dir($logsPath) ? 'SÍ' : 'NO') . "\n";
echo "   - Escribible: " . (is_writable($logsPath) ? 'SÍ' : 'NO') . "\n";

if (is_file(storage_path('logs/laravel.log'))) {
    $lastLines = shell_exec('tail -n 5 ' . storage_path('logs/laravel.log'));
    echo "\n   Últimas líneas de log:\n";
    echo "   " . str_replace("\n", "\n   ", $lastLines) . "\n";
}

echo "\n=== FIN DE PRUEBAS ===\n";
?>
