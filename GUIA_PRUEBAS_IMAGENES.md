# 🧪 GUÍA DE PRUEBA - ACTUALIZACIÓN DE PRODUCTOS CON IMAGEN

## 📋 Pre-requisitos

- [ ] Backend ejecutándose en: `https://api.bebidasdelperuapp.com/`
- [ ] Frontend ejecutándose
- [ ] Base de datos con productos existentes
- [ ] Acceso a logs del servidor

---

## 🔬 Test 1: Verificar Estructura de Almacenamiento

### En servidor (terminal):

```bash
cd /path/to/bdp-backend
php diagnose.php
```

**Resultado esperado:**
```
✓ Storage escribible
✓ App escribible  
✓ Img escribible
✓ Archivo creado: test-1234567.txt
✓ Archivo eliminado
```

Si algo no está ✓:
- Crear manualmente: `mkdir -p storage/app/img`
- Dar permisos: `chmod 755 storage/app/img`

---

## 🌐 Test 2: Actualizar Producto sin Imagen (Control)

### En Frontend (DevTools Console):

```javascript
// 1. Abre tabla de productos
// 2. Haz clic en "Editar" de un producto
// 3. Modifica SOLO el nombre (NO cambies imagen)
// 4. Haz clic en "Guardar"

// En DevTools, deberías ver:
// ✓ 🔄 Iniciando actualización de producto
// ✓ No se detecta imagen
// ✓ Enviando actualización SIN imagen
// ✓ PUT /api/products/{id}
// ✓ ✅ Producto actualizado
```

### En Backend (logs):

```bash
php view-logs.php
# Busca: "[UPDATE]" (pero SIN "urlImage")
```

**Resultado esperado:**
```
📝 [UPDATE] INICIANDO ACTUALIZACIÓN DE PRODUCTO
Tiene archivo urlImage: NO
✓ Producto encontrado
✅ Producto guardado
═══════════════════════════════════════════════
```

---

## 📸 Test 3: Actualizar Producto CON Imagen

### En Frontend:

```javascript
// 1. Abre tabla de productos
// 2. Haz clic en "Editar" de un producto
// 3. Cambia la imagen (haz clic en la vista previa)
// 4. Selecciona una imagen JPG/PNG de tu computadora
// 5. (Opcional) Modifica también nombre u otros datos
// 6. Haz clic en "Guardar"

// En DevTools Console, deberías ver:
// ✓ 📸 Archivo de imagen agregado: [nombre_archivo.jpg]
// ✓ 🔄 Detectada imagen para actualizar
// ✓ Enviando actualización con imagen
// ✓ PUT /api/products/{id}
// ✓ ✅ Producto actualizado
```

### En Backend (logs inmediatamente después):

```bash
php view-logs.php
# Busca: "[UPDATE]" con "Imagen guardada"
```

**Resultado esperado:**
```
═══════════════════════════════════════════════
📝 [UPDATE] INICIANDO ACTUALIZACIÓN DE PRODUCTO
Tiene archivo urlImage: SÍ
📸 Detalles del archivo:
  - Nombre original: imagen.jpg
  - Tipo MIME: image/jpeg
  - Tamaño: 1234567 bytes
  - Válido: SÍ

→ Procesando imagen...
  1. Archivo recibido: imagen.jpg
  2. Nombre guardado: 1767154892_abc123d.jpg
  3. Guardar en disco local, ruta: img
  4. ✅ Imagen guardada exitosamente
     Ruta relativa: img/1767154892_abc123d.jpg
     ✓ Archivo verificado en almacenamiento: 1234.56 KB

✓ Producto encontrado

→ Guardando producto en BD...
✅ Producto guardado

✅ Respuesta preparada
   URL Imagen: https://api.bebidasdelperuapp.com/storage/img/1767154892_abc123d.jpg

═══════════════════════════════════════════════
```

---

## ✅ Test 4: Verificar Almacenamiento en Disco

### En servidor (terminal):

```bash
# Ver archivos guardados
ls -lah storage/app/img/

# Resultado esperado:
# drwxr-xr-x ... img/
# -rw-r--r-- ... 1234567 May 20 14:30 1767154892_abc123.jpg
# -rw-r--r-- ... 2345678 May 20 14:32 1767154893_def456.png
```

### Verificar tamaño total:

```bash
du -sh storage/app/img/
# Ejemplo: 50M   storage/app/img/
```

---

## 🔍 Test 5: Verificar Base de Datos

### En SQL (phpMyAdmin o CLI):

```sql
SELECT id, nombre, urlImage FROM productos LIMIT 5;

-- Resultado esperado:
-- id | nombre | urlImage
-- 1  | Inca Kola | storage/img/1767154892_abc123.jpg
-- 2  | Coca Cola | storage/img/1767154893_def456.jpg
-- 3  | Sprite    | NULL (sin imagen)
```

---

## 🖼️ Test 6: Verificar URL en Navegador

### En navegador (cualquier pestaña):

```
Abre: https://api.bebidasdelperuapp.com/storage/img/1767154892_abc123.jpg

Resultado esperado:
✓ Imagen se ve correctamente
```

Si no funciona:
- Verificar que existe: `ls storage/app/img/1767154892_abc123.jpg`
- Verificar permisos: `chmod 644 storage/app/img/1767154892_abc123.jpg`

---

## 🐛 Diagnóstico de Problemas

### Problema: La imagen no se envía desde frontend

**Síntomas:**
- DevTools muestra: "No se detecta imagen"
- Logs muestran: "Tiene archivo urlImage: NO"

**Soluciones:**
1. Verificar que el modal tiene input file:
   ```typescript
   // edit-product-modal.tsx debe tener:
   <input type="file" accept="image/*" onChange={handleImageChange} />
   ```

2. Verificar que handleSubmit incluye imageFile:
   ```typescript
   const handleSubmit = async (e) => {
     // Debe incluir:
     imageFile: imageFile,  // ← IMPORTANTE
   }
   ```

---

### Problema: Imagen se envía pero no se guarda

**Síntomas:**
- DevTools muestra: "Detectada imagen para actualizar"
- Logs muestran: "Nombre original: ..."
- Logs muestran: ✗ "Imagen no encontrada después de guardar!"

**Soluciones:**
1. Ejecutar diagnóstico:
   ```bash
   php diagnose.php
   ```
   Verificar que Img escribible = ✓

2. Revisar permisos en servidor:
   ```bash
   chmod -R 755 storage/
   chmod -R 755 storage/app/
   chmod -R 755 storage/app/img/
   ```

3. Verificar espacio en disco:
   ```bash
   df -h storage/
   ```

4. Revisar logs detallados:
   ```bash
   php view-logs.php
   # Busca: "Error al guardar imagen"
   ```

---

### Problema: URL es incorrecta en respuesta

**Síntomas:**
- Base de datos guarda: `storage/storage//img/...` (duplicado)
- O guarda: `/images/products/...` (ruta vieja)

**Soluciones:**
1. Verificar `productController.php`:
   ```php
   // Debe tener:
   $path = Storage::disk('local')->putFileAs('img', $file, $fileName);
   // NO:
   $path = Storage::disk('public')->putFileAs('images/products', ...);
   ```

2. Verificar `getFullImageUrl()`:
   ```php
   // Debe evitar duplicados:
   if (str_starts_with($cleanUrl, 'storage/')) {
       return url($cleanUrl);
   }
   return url('storage/' . $cleanUrl);
   ```

---

## 📊 Checklist Completo

- [ ] Carpeta `storage/app/img/` existe
- [ ] Carpeta `storage/app/img/` es escribible
- [ ] `config/filesystems.php` tiene `root => storage_path('app')`
- [ ] `productController.php` usa `disk('local')`
- [ ] `productController.php` usa `putFileAs('img', ...)`
- [ ] Frontend form es `multipart/form-data`
- [ ] Frontend incluye `imageFile` en actualización
- [ ] Logs muestran "Imagen guardada exitosamente"
- [ ] Base de datos guarda URL correcta
- [ ] URL accesible en navegador

---

## 📞 Si Nada Funciona

1. Proporciona salida completa:
   ```bash
   php diagnose.php  # Copiar todo
   php view-logs.php # Copiar últimas 100 líneas
   ```

2. Proporciona detalles de error:
   - Mensaje exacto en DevTools
   - Código HTTP de respuesta (200, 400, 500, etc.)
   - Contenido de respuesta en Network tab

3. Verifica:
   - ¿El formulario tiene `enctype="multipart/form-data"`?
   - ¿La solicitud usa `PUT` o `POST`?
   - ¿El header `Content-Type` es `multipart/form-data`?

