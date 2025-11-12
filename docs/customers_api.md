# API de Clientes

## Listado de clientes

- Endpoint: `GET /api/customers`
- Parámetros de query:
  - `page` (opcional, número, min: 1)
  - `limit` (opcional, número, min: 1, max: 100, por defecto: 10)
  - `tipo` (opcional, `Minorista | Mayorista | Independiente`)
  - `nombre` (opcional, string, filtro parcial por nombre)

### Respuesta 200
```json
{
  "success": true,
  "data": [
    {
      "idCliente": 4,
      "nombre": "Scott",
      "apellidos": "Palomino",
      "tipoCliente": "Mayorista",
      "dni": "34503969",
      "ruc": "20706029597",
      "razonSocial": "DrompsDev",
      "direccion": "Sector 2 Grupo 16 Manzana G Lote 20",
      "coordenadas": { "latitud": -12.046374, "longitud": -77.042793 },
      "telefonos": [
        {
          "idTelefono": 1,
          "numero": "987654321",
          "description": "Celular"
        }
      ],
      "created_at": "2025-11-08T20:57:33.000000Z",
      "updated_at": "2025-11-08T20:57:33.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost/api/customers?page=1",
    "last": "http://localhost/api/customers?page=10",
    "prev": null,
    "next": "http://localhost/api/customers?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 10,
    "path": "http://localhost/api/customers",
    "per_page": 10,
    "to": 10,
    "total": 100
  }
}
```

### Respuesta 400 (parámetros inválidos)
```json
{
  "success": false,
  "message": "Parámetros inválidos",
  "errors": {"limit": ["The limit must not be greater than 100."]}
}
```

### Respuesta 500 (error interno)
```json
{
  "success": false,
  "message": "Error interno al listar clientes"
}
```

## Obtener un cliente por ID

- Endpoint: `GET /api/customers/{id}`

### Respuesta 200
```json
{
  "success": true,
  "data": {
    "idCliente": 4,
    "nombre": "Scott",
    "apellidos": "Palomino",
    "tipoCliente": "Mayorista",
    "dni": "34503969",
    "ruc": "20706029597",
    "razonSocial": "DrompsDev",
    "direccion": "Sector 2 Grupo 16 Manzana G Lote 20",
    "coordenadas": { "latitud": -12.046374, "longitud": -77.042793 },
    "telefonos": [
      {
        "idTelefono": 1,
        "numero": "987654321",
        "description": "Celular"
      }
    ],
    "fotosFachada": [
      {
        "idFotoFachada": 7,
        "idCliente": 4,
        "foto": "4_7.jpg",
        "created_at": "2025-11-11T03:01:03.000000Z",
        "updated_at": "2025-11-11T03:01:03.000000Z"
      }
    ],
    "created_at": "2025-11-08T20:57:33.000000Z",
    "updated_at": "2025-11-08T20:57:33.000000Z"
  }
}
```

### Respuesta 404 (no encontrado)
```json
{
  "success": false,
  "message": "Cliente no encontrado"
}
```

### Respuesta 400 (ID inválido)
```json
{
  "success": false,
  "message": "ID inválido",
  "errors": {"id": ["The id must be at least 1."]}
}
```

## Notas
- Los campos `ruc` y `razonSocial` ahora son opcionales para cualquier tipo de cliente (`Minorista`, `Mayorista`, `Independiente`). Pueden ser `null` sin restricciones cruzadas.
- El arreglo `telefonos` siempre es un arreglo, puede ser vacío.
- El arreglo `fotosFachada` siempre es un arreglo, puede ser vacío.
- El campo `coordenadas` es opcional y se devuelve como objeto `{ "latitud": number, "longitud": number }` o `null`. Está presente en el listado y el detalle.
- La paginación devuelve `links` y `meta` estándar de Laravel.
- Filtros disponibles: `tipo` y `nombre`.

## Crear un cliente

- Endpoint: `POST /api/customers/create`
- Content-Type: `application/json` (sin imágenes) o `multipart/form-data` (con imágenes)
- Campos requeridos:
  - `tipoCliente` (`Minorista | Mayorista | Independiente`)
  - `nombre` (string, min: 2, max: 100)
  - `apellidos` (string, min: 2, max: 100)
  - `dni` (string, validado por regla interna)
  - `direccion` (string, min: 10, max: 500)
  - `telefonos` (array mínimo 1)
    - `telefonos.*.description` (string, max: 50)
    - `telefonos.*.number` (string, validado por regla interna)
- Campos opcionales:
  - `ruc` (string, validado por regla interna)
  - `razonSocial` (string, min: 5, max: 200)
  - `fotosFachada` (arreglo opcional de imágenes, máx. 3; cada una `image`, tamaño máximo 2MB)
  - `fotoFachada` (compatibilidad con una sola imagen; `image`, tamaño máximo 2MB)
  - `coordenadas` (objeto, opcional; puede ser `null`). Si se envía, debe tener:
    - `latitud` (number, rango [-90, 90])
    - `longitud` (number, rango [-180, 180])

### Observaciones sobre imágenes de fachada
- Las imágenes se almacenan físicamente en `public/storage/images/fotosFachada/`.
- El nombre de cada archivo sigue el formato: `idCliente_idFotoFachada.extensión`.
- Las URLs se devuelven utilizando `Storage::url`, por ejemplo: `/storage/images/fotosFachada/123_456.jpg`.
- Lógica coherente con el manejo de imágenes de productos.
- Límite: Máximo 3 imágenes por cliente en la creación.

### Ejemplo de request (JSON)
```json
{
  "tipoCliente": "Minorista",
  "nombre": "Juan",
  "apellidos": "Pérez",
  "dni": "12345678",
  "direccion": "Calle Falsa 123, Ciudad",
  "telefonos": [
    { "description": "Principal", "number": "987654321" }
  ]
}
```

Nota: Para incluir fotos de fachada debes enviar el request como `multipart/form-data`.

### Especificación (OpenAPI) del request

```yaml
paths:
  /api/customers/create:
    post:
      summary: Crear un cliente
      requestBody:
        required: true
        content:
          application/json:
            schema:
              type: object
              required: [tipoCliente, nombre, apellidos, dni, direccion, telefonos]
              properties:
                tipoCliente:
                  type: string
                  enum: [Minorista, Mayorista, Independiente]
                nombre:
                  type: string
                  minLength: 2
                  maxLength: 100
                apellidos:
                  type: string
                  minLength: 2
                  maxLength: 100
                dni:
                  type: string
                  description: Validado por regla interna
                ruc:
                  type: string
                  nullable: true
                  description: Opcional; validado por regla interna (debe empezar con 10 o 20)
                razonSocial:
                  type: string
                  nullable: true
                  minLength: 5
                  maxLength: 200
                direccion:
                  type: string
                  minLength: 10
                  maxLength: 500
                coordenadas:
                  type: object
                  nullable: true
                  description: Coordenadas geográficas; si se envía, se validan rangos.
                  properties:
                    latitud:
                      type: number
                      minimum: -90
                      maximum: 90
                    longitud:
                      type: number
                      minimum: -180
                      maximum: 180
                telefonos:
                  type: array
                  minItems: 1
                  items:
                    type: object
                    required: [description, number]
                    properties:
                      description:
                        type: string
                        maxLength: 50
                      number:
                        type: string
                        description: Validado por regla interna
          multipart/form-data:
            schema:
              type: object
              allOf:
                - $ref: '#/paths/~1api~1customers~1create/post/requestBody/content/application~1json/schema'
              properties:
                fotosFachada:
                  type: array
                  maxItems: 3
                  items:
                    type: string
                    format: binary
                fotoFachada:
                  type: string
                  format: binary
      responses:
        '201':
          description: Cliente creado exitosamente
        '422':
          description: Errores de validación
        '409':
          description: Conflictos (DNI o teléfonos existentes)
```

### Subir múltiples fotos de fachada
- Envía el request como `multipart/form-data` y adjunta hasta 3 imágenes usando el mismo campo de formulario.
- Ejemplo de estructura del formulario (conceptual):
  - Campos de texto como arriba (tipoCliente, nombre, apellidos, etc.).
  - `telefonos[0][description]`, `telefonos[0][number]`, etc.
  - `fotosFachada[]` (adjunta una o más imágenes, cada una `image`, máx. 2MB)
- Compatibilidad: también puedes enviar una sola imagen bajo el campo `fotoFachada`.
- Cada imagen se almacenará en `public/storage/images/fotosFachada/` y se registrará con nombre `idCliente_idFotoFachada.extensión`.

### Respuesta 201
```json
{
  "success": true,
  "message": "Cliente creado exitosamente",
  "data": {
    "cliente": {
      "idCliente": 123,
      "tipoCliente": "Minorista",
      "nombre": "Juan",
      "apellidos": "Pérez",
      "dni": "12345678",
      "ruc": null,
      "razon_social": null,
      "direccion": "Calle Falsa 123, Ciudad",
      "coordenadas": { "latitud": -12.046374, "longitud": -77.042793 },
      "created_at": "2025-11-09T12:00:00.000000Z",
      "updated_at": "2025-11-09T12:00:00.000000Z"
    },
    "telefonos": [
      {
        "idTelefono": 1,
        "idCliente": 123,
        "number": "987654321",
        "description": "Principal",
        "created_at": "2025-11-09T12:00:00.000000Z",
        "updated_at": "2025-11-09T12:00:00.000000Z"
      }
    ],
    "fotosFachada": [
      {
        "idFotoFachada": 456,
        "idCliente": 123,
        "foto": "/storage/images/fotosFachada/123_456.jpg",
        "created_at": "2025-11-09T12:00:00.000000Z",
        "updated_at": "2025-11-09T12:00:00.000000Z"
      },
      {
        "idFotoFachada": 457,
        "idCliente": 123,
        "foto": "/storage/images/fotosFachada/123_457.jpg",
        "created_at": "2025-11-09T12:00:00.000000Z",
        "updated_at": "2025-11-09T12:00:00.000000Z"
      }
    ]
  }
}
```

### Respuesta 422 (errores de validación)
```json
{
  "success": false,
  "message": "Errores de validación",
  "errors": {
    "fotosFachada": ["The fotosFachada must be an array.", "The fotosFachada must not have more than 3 items."],
    "fotosFachada.0": ["The fotosFachada.0 must be an image.", "The fotosFachada.0 may not be greater than 2048 kilobytes."],
    "fotoFachada": ["The fotoFachada must be an image.", "The fotoFachada may not be greater than 2048 kilobytes."],
    "coordenadas.latitud": ["The coordenadas.latitud must be between -90 and 90."],
    "coordenadas.longitud": ["The coordenadas.longitud must be between -180 and 180."]
  }
}
```

### Respuesta 409 (conflictos)
```json
{
  "success": false,
  "message": "El DNI ya está registrado"
}
```

o

```json
{
  "success": false,
  "message": "Algunos números de teléfono ya están registrados",
  "existing_phones": ["987654321"]
}
```

### Respuesta 500 (error interno)
```json
{
  "success": false,
  "message": "Error al crear el cliente"
}
```

## Notas adicionales
- Se permite crear clientes no mayoristas con `ruc` que empieza con `20`. No se fuerza el tipo de cliente por el prefijo del RUC.
- Para servir archivos desde `storage`, asegúrate de tener el enlace simbólico creado:
  - `GET /create-storage-link` (ruta de utilidad incluida) o `php artisan storage:link`.
- Los listados y el detalle (`GET /api/customers` y `GET /api/customers/{id}`) retornan teléfonos, y pueden ampliarse en el futuro para incluir `fotosFachada` si se requiere.

## Ejemplos de requests (JSON)

- Crear sin imágenes (JSON):
```json
{
  "tipoCliente": "Minorista",
  "nombre": "Juan",
  "apellidos": "Pérez",
  "dni": "12345678",
  "direccion": "Calle Falsa 123, Ciudad",
  "telefonos": [{"description": "Principal", "number": "987654321"}]
}
```

- Crear con múltiples imágenes (multipart/form-data, representado como objeto JSON conceptual):
```json
{
  "tipoCliente": "Minorista",
  "nombre": "Juan",
  "apellidos": "Pérez",
  "dni": "12345678",
  "direccion": "Calle Falsa 123, Ciudad",
  "telefonos": [{"description": "Principal", "number": "987654321"}],
  "fotosFachada": ["<archivo: imagen1.png>", "<archivo: imagen2.jpg>"]
}
```

- Compatibilidad con una sola imagen (multipart/form-data, conceptual):
```json
{
  "tipoCliente": "Minorista",
  "nombre": "Juan",
  "apellidos": "Pérez",
  "dni": "12345678",
  "direccion": "Calle Falsa 123, Ciudad",
  "telefonos": [{"description": "Principal", "number": "987654321"}],
  "fotoFachada": "<archivo: imagen.png>"
}
```

## Actualizar un cliente

- Endpoint: `PUT /api/customers/{id}` o `PATCH /api/customers/{id}`
- Content-Type: `application/json` (sin imágenes) o `multipart/form-data` (con imágenes)
- Comportamiento de teléfonos: si envías `telefonos`, se realiza reemplazo total (se borran los existentes y se crean los nuevos). Si no envías `telefonos`, no se tocan.

### Campos admitidos (todos opcionales)
- `tipoCliente` (`Minorista | Mayorista | Independiente`)
- `nombre` (string, min: 2, max: 100)
- `apellidos` (string, min: 2, max: 100)
- `dni` (string, validado por regla interna; unicidad ignorando el propio cliente)
- `ruc` (string, opcional; validado por regla interna; puede ser `null`)
- `razonSocial` (string, opcional; min: 5, max: 200; puede ser `null`)
- `direccion` (string, min: 10, max: 500)
- `telefonos` (array para reemplazo total)
  - `telefonos.*.description` (string, max: 50)
  - `telefonos.*.number` (string, validado por regla interna; unicidad contra otros clientes)
- `fotosEliminar` (array de IDs `idFotoFachada` que pertenezcan al cliente)
- `fotosFachada` (arreglo de imágenes a agregar; `image`, máx. 3 en total por cliente)
- `fotoFachada` (compatibilidad: única imagen a agregar)
 - `coordenadas` (objeto o `null`). Si se envía objeto, debe incluir:
   - `latitud` (number, rango [-90, 90])
   - `longitud` (number, rango [-180, 180])

#### Validación y comportamiento de `coordenadas`
- Si no se envía, las coordenadas no cambian.
- Si se envía como objeto, se valida rango y se guarda.
- Si se envía como `null`, se borran las coordenadas del cliente.

### Reglas de imágenes de fachada
- Límite: como resultado de eliminar y agregar, el total no puede superar 3.
- Borrado: valida que cada `idFotoFachada` pertenezca al cliente; elimina archivo físico y registro.
- Agregado: crea registro, mueve archivo a `public/storage/images/fotosFachada/` con nombre `idCliente_idFotoFachada.ext`, y guarda URL `/storage/images/fotosFachada/...`.

### Respuestas
- `200 OK`: cliente actualizado exitosamente.
- `404 Not Found`: cliente no existe.
- `422 Unprocessable Entity`: errores de validación (incluye exceder el límite de 3 imágenes).
- `409 Conflict`: conflictos de unicidad (`dni` o `telefonos.*.number`).
- `500 Internal Server Error`: error inesperado.

### Ejemplo de request (JSON)
```json
{
  "nombre": "Juan Mod",
  "direccion": "Calle Nueva 456, Ciudad",
  "telefonos": [
    { "description": "Principal", "number": "987654321" },
    { "description": "Trabajo", "number": "912345678" }
  ]
}
```

### Ejemplo conceptual (multipart/form-data con imágenes y eliminación)
```json
{
  "fotosEliminar": [456],
  "fotosFachada": ["<archivo: imagen1.jpg>", "<archivo: imagen2.png>"]
}
```

### Respuesta 200
```json
{
  "success": true,
  "message": "Cliente actualizado exitosamente",
  "data": {
    "cliente": {
      "idCliente": 123,
      "tipoCliente": "Minorista",
      "nombre": "Juan Mod",
      "apellidos": "Pérez",
      "dni": "12345678",
      "ruc": null,
      "razon_social": null,
      "direccion": "Calle Nueva 456, Ciudad",
      "coordenadas": null,
      "created_at": "2025-11-09T12:00:00.000000Z",
      "updated_at": "2025-11-11T12:00:00.000000Z"
    },
    "telefonos": [
      { "idTelefono": 1, "idCliente": 123, "number": "987654321", "description": "Principal" },
      { "idTelefono": 2, "idCliente": 123, "number": "912345678", "description": "Trabajo" }
    ],
    "fotosFachada": [
      { "idFotoFachada": 458, "idCliente": 123, "foto": "/storage/images/fotosFachada/123_458.jpg" }
    ]
  }
}
```

## Eliminar un cliente

- Endpoint: `DELETE /api/customers/{id}`

### Comportamiento
- Elimina el registro del cliente.
- Elimina todos los teléfonos asociados.
- Elimina todas las fotos de fachada asociadas.
- Borra los archivos físicos en `public/storage/images/fotosFachada/` correspondientes a cada foto.

### Respuestas
- `200 OK`: cliente eliminado exitosamente.
- `404 Not Found`: cliente no existe.
- `400 Bad Request`: ID inválido (debe ser `integer`, `min:1`).
- `500 Internal Server Error`: error inesperado durante la eliminación.

### Ejemplo de respuesta 200
```json
{
  "success": true,
  "message": "Cliente eliminado exitosamente"
}
```

### Ejemplo de respuesta 404
```json
{
  "success": false,
  "message": "Cliente no encontrado"
}
```

### Notas
- Las rutas de las fotos se almacenan como URLs de `Storage::url`, por ejemplo: `/storage/images/fotosFachada/123_456.jpg`.
- Para servir archivos desde `storage`, asegúrate de tener el enlace simbólico creado (`php artisan storage:link`).
- Las coordenadas se almacenan en base de datos como `POINT` (MySQL/MariaDB) o como texto en entornos de prueba SQLite, pero la API siempre expone y acepta el formato JSON `{ "latitud": number, "longitud": number }`.