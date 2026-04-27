<?php
/**
 * Mostrar últimos logs del sistema
 */

$logFile = __DIR__ . '/storage/logs/laravel.log';

echo "=== ÚLTIMOS LOGS (laravel.log) ===\n\n";

if (is_file($logFile)) {
    // Leer último archivo log
    $lines = file($logFile);
    $totalLines = count($lines);
    
    echo "Total de líneas en log: " . $totalLines . "\n";
    echo "Mostrando últimas 50 líneas:\n";
    echo "─────────────────────────────────────────────────\n";
    
    // Mostrar últimas 50 líneas
    $startLine = max(0, $totalLines - 50);
    for ($i = $startLine; $i < $totalLines; $i++) {
        echo $lines[$i];
    }
    
    echo "\n─────────────────────────────────────────────────\n";
} else {
    echo "❌ Archivo de log no encontrado\n";
}

// Buscar líneas específicas
echo "\n\n=== BÚSQUEDA POR PALABRAS CLAVE ===\n\n";

if (is_file($logFile)) {
    $lines = file($logFile);
    
    $keywords = ['UPDATE', 'STORE', 'Imagen guardada', 'Error', 'urlImage'];
    
    foreach ($keywords as $keyword) {
        echo "\nBúsqueda: '$keyword'\n";
        echo "─────────────────────────────────────────────────\n";
        
        $matches = [];
        foreach ($lines as $line) {
            if (stripos($line, $keyword) !== false) {
                $matches[] = $line;
            }
        }
        
        if (count($matches) > 0) {
            echo "Encontradas " . count($matches) . " líneas\n";
            // Mostrar últimas 10
            $start = max(0, count($matches) - 10);
            for ($i = $start; $i < count($matches); $i++) {
                echo $matches[$i];
            }
        } else {
            echo "No encontradas líneas\n";
        }
    }
}
?>
