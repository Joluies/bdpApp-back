#!/bin/bash

# ============================================
# SCRIPT DE VERIFICACIÓN COMPLETA
# ============================================
# Ejecutar: bash verify-solution.sh

echo "╔════════════════════════════════════════════╗"
echo "║  VERIFICACIÓN DE SOLUCIÓN - IMÁGENES      ║"
echo "╚════════════════════════════════════════════╝"
echo ""

# Color codes
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

PASSED=0
FAILED=0

# Función para verificar archivo
check_file() {
    local file=$1
    local description=$2
    
    if [ -f "$file" ]; then
        echo -e "${GREEN}✓${NC} $description"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} $description (no encontrado: $file)"
        ((FAILED++))
    fi
}

# Función para verificar carpeta
check_dir() {
    local dir=$1
    local description=$2
    
    if [ -d "$dir" ]; then
        echo -e "${GREEN}✓${NC} $description"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} $description (no encontrada: $dir)"
        ((FAILED++))
    fi
}

# Función para verificar si es escribible
check_writable() {
    local dir=$1
    local description=$2
    
    if [ -w "$dir" ]; then
        echo -e "${GREEN}✓${NC} $description (escribible)"
        ((PASSED++))
    else
        echo -e "${RED}✗${NC} $description (NO escribible)"
        ((FAILED++))
    fi
}

echo "1. VERIFICACIÓN DE ARCHIVOS"
echo "─────────────────────────────────────────────"
check_file "config/filesystems.php" "Configuración de filesystem"
check_file "app/Http/Controllers/productController.php" "Controlador de productos"
check_file "diagnose.php" "Script de diagnóstico"
check_file "view-logs.php" "Visualizador de logs"
check_file "DIAGNOSTICO_ALMACENAMIENTO.md" "Documentación de diagnóstico"
check_file "GUIA_PRUEBAS_IMAGENES.md" "Guía de pruebas"
check_file "RESUMEN_SOLUCION_COMPLETA.md" "Resumen completo"

echo ""
echo "2. VERIFICACIÓN DE CARPETAS"
echo "─────────────────────────────────────────────"
check_dir "storage" "Carpeta storage"
check_dir "storage/app" "Carpeta storage/app"
check_dir "storage/app/img" "Carpeta storage/app/img"
check_dir "storage/logs" "Carpeta storage/logs"

echo ""
echo "3. VERIFICACIÓN DE PERMISOS"
echo "─────────────────────────────────────────────"
check_writable "storage" "Storage escribible"
check_writable "storage/app" "Storage/app escribible"
check_writable "storage/app/img" "Storage/app/img escribible"
check_writable "storage/logs" "Storage/logs escribible"

echo ""
echo "4. VERIFICACIÓN DE CONTENIDO EN config/filesystems.php"
echo "─────────────────────────────────────────────"

if grep -q "storage_path('app')" config/filesystems.php; then
    echo -e "${GREEN}✓${NC} Disco 'local' apunta a storage_path('app')"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Disco 'local' NO apunta a storage_path('app')"
    ((FAILED++))
fi

if grep -q "'visibility' => 'public'" config/filesystems.php; then
    echo -e "${GREEN}✓${NC} Disco 'local' configurado como público"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Disco 'local' NO configurado como público"
    ((FAILED++))
fi

echo ""
echo "5. VERIFICACIÓN DE CONTENIDO EN productController.php"
echo "─────────────────────────────────────────────"

if grep -q "putFileAs('img'" app/Http/Controllers/productController.php; then
    echo -e "${GREEN}✓${NC} putFileAs usa carpeta 'img'"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} putFileAs NO usa carpeta 'img'"
    ((FAILED++))
fi

if grep -q "\\\\Log::info" app/Http/Controllers/productController.php; then
    echo -e "${GREEN}✓${NC} Logging implementado"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Logging NO encontrado"
    ((FAILED++))
fi

if grep -q "getFullImageUrl" app/Http/Controllers/productController.php; then
    echo -e "${GREEN}✓${NC} Función getFullImageUrl existe"
    ((PASSED++))
else
    echo -e "${RED}✗${NC} Función getFullImageUrl NO existe"
    ((FAILED++))
fi

echo ""
echo "6. VERIFICACIÓN DE LOGS"
echo "─────────────────────────────────────────────"

if [ -f "storage/logs/laravel.log" ]; then
    LOG_SIZE=$(wc -c < storage/logs/laravel.log)
    LOG_SIZE_KB=$((LOG_SIZE / 1024))
    echo -e "${GREEN}✓${NC} Log existe (${LOG_SIZE_KB}KB)"
    ((PASSED++))
    
    # Verificar si tiene logs recientes
    if grep -q "UPDATE\|STORE" storage/logs/laravel.log 2>/dev/null; then
        echo -e "${GREEN}✓${NC} Log contiene operaciones UPDATE/STORE"
        ((PASSED++))
    else
        echo -e "${YELLOW}⚠${NC} Log no contiene operaciones UPDATE/STORE (ejecuta pruebas primero)"
    fi
else
    echo -e "${RED}✗${NC} Log no existe"
    ((FAILED++))
fi

echo ""
echo "7. ARCHIVOS GUARDADOS EN storage/app/img/"
echo "─────────────────────────────────────────────"

if [ -d "storage/app/img" ]; then
    FILE_COUNT=$(find storage/app/img -type f 2>/dev/null | wc -l)
    if [ $FILE_COUNT -gt 0 ]; then
        echo -e "${GREEN}✓${NC} Se encontraron $FILE_COUNT archivo(s) en img/"
        ((PASSED++))
        
        # Mostrar últimos 5
        echo "  Últimos archivos:"
        ls -1t storage/app/img | head -5 | sed 's/^/    - /'
    else
        echo -e "${YELLOW}⚠${NC} Carpeta img/ está vacía (ejecuta pruebas primero)"
    fi
else
    echo -e "${RED}✗${NC} Carpeta storage/app/img/ no existe"
    ((FAILED++))
fi

echo ""
echo "╔════════════════════════════════════════════╗"
echo "║          RESULTADO FINAL                   ║"
echo "╚════════════════════════════════════════════╝"
echo ""
echo -e "Verificaciones pasadas: ${GREEN}${PASSED}${NC}"
echo -e "Verificaciones fallidas: ${RED}${FAILED}${NC}"
echo ""

if [ $FAILED -eq 0 ]; then
    echo -e "${GREEN}✓ TODAS LAS VERIFICACIONES PASARON${NC}"
    echo ""
    echo "Próximos pasos:"
    echo "1. Ejecutar tests desde frontend: GUIA_PRUEBAS_IMAGENES.md"
    echo "2. Revisar logs con: php view-logs.php"
    echo "3. Verificar archivos con: php diagnose.php"
    exit 0
else
    echo -e "${RED}✗ ALGUNAS VERIFICACIONES FALLARON${NC}"
    echo ""
    echo "Verificar:"
    echo "1. Carpetas existen: mkdir -p storage/app/img"
    echo "2. Permisos correctos: chmod -R 755 storage/"
    echo "3. Configuración de filesystems.php"
    echo "4. Contenido de productController.php"
    exit 1
fi
