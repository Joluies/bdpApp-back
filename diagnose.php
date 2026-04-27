<?php
/**
 * Script de diagnóstico simple - ejecutable directamente
 */

echo "=== DIAGNÓSTICO DE ALMACENAMIENTO ===\n\n";

// Rutas clave
$baseDir = __DIR__;
$storagePath = $baseDir . '/storage';
$appPath = $storagePath . '/app';
$imgPath = $appPath . '/img';

echo "1. ESTRUCTURA DE DIRECTORIOS:\n";
echo "   Base: " . $baseDir . "\n";
echo "   Storage: " . (is_dir($storagePath) ? '✓' : '✗') . " " . $storagePath . "\n";
echo "   App: " . (is_dir($appPath) ? '✓' : '✗') . " " . $appPath . "\n";
echo "   Img: " . (is_dir($imgPath) ? '✓' : '✗') . " " . $imgPath . "\n";

// Crear carpetas si no existen
if (!is_dir($imgPath)) {
    echo "\n2. CREANDO CARPETA IMG...\n";
    if (@mkdir($imgPath, 0755, true)) {
        echo "   ✓ Carpeta creada\n";
    } else {
        echo "   ✗ Error al crear carpeta\n";
    }
}

// Permisos
echo "\n3. PERMISOS:\n";
echo "   Storage escribible: " . (is_writable($storagePath) ? '✓' : '✗') . "\n";
echo "   App escribible: " . (is_writable($appPath) ? '✓' : '✗') . "\n";
echo "   Img escribible: " . (is_writable($imgPath) ? '✓' : '✗') . "\n";

// Crear archivo de prueba
echo "\n4. PRUEBA DE ESCRITURA:\n";
$testFile = $imgPath . '/test-' . time() . '.txt';
if (@file_put_contents($testFile, 'test content')) {
    echo "   ✓ Archivo creado: " . basename($testFile) . "\n";
    @unlink($testFile);
    echo "   ✓ Archivo eliminado\n";
} else {
    echo "   ✗ Error al crear archivo\n";
}

// Listar archivos en img
echo "\n5. ARCHIVOS EN IMG/:\n";
$files = @glob($imgPath . '/*');
if ($files) {
    $count = count($files);
    echo "   Total: $count archivos\n";
    if ($count <= 10) {
        foreach ($files as $file) {
            $size = filesize($file);
            echo "   - " . basename($file) . " (" . ($size/1024) . " KB)\n";
        }
    } else {
        echo "   (mostrando solo los primeros 10)\n";
        for ($i = 0; $i < 10; $i++) {
            $size = filesize($files[$i]);
            echo "   - " . basename($files[$i]) . " (" . ($size/1024) . " KB)\n";
        }
    }
} else {
    echo "   Carpeta vacía\n";
}

// Verificar logs
echo "\n6. LOGS:\n";
$logFile = $storagePath . '/logs/laravel.log';
if (is_file($logFile)) {
    $size = filesize($logFile);
    echo "   ✓ Log existe: " . ($size/1024) . " KB\n";
} else {
    echo "   ✗ Log no existe\n";
}

echo "\n=== FIN ===\n";
?>
