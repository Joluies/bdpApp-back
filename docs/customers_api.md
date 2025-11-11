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
    "fotoFachada": ["The fotoFachada must be an image.", "The fotoFachada may not be greater than 2048 kilobytes."]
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

## Ejemplos `curl`

- Sin imágenes (JSON):
```
curl -X POST http://localhost:8000/api/customers/create \
  -H "Content-Type: application/json" \
  -d '{
    "tipoCliente": "Minorista",
    "nombre": "Juan",
    "apellidos": "Pérez",
    "dni": "12345678",
    "direccion": "Calle Falsa 123, Ciudad",
    "telefonos": [{"description": "Principal", "number": "987654321"}]
  }'
```

- Con múltiples imágenes (multipart/form-data):
```
curl -X POST http://localhost:8000/api/customers/create \
  -F 'tipoCliente=Minorista' \
  -F 'nombre=Juan' \
  -F 'apellidos=Pérez' \
  -F 'dni=12345678' \
  -F 'direccion=Calle Falsa 123, Ciudad' \
  -F 'telefonos[0][description]=Principal' \
  -F 'telefonos[0][number]=987654321' \
  -F 'fotosFachada[]=@/ruta/imagen1.png' \
  -F 'fotosFachada[]=@/ruta/imagen2.jpg'
```

- Compatibilidad con una sola imagen:
```
curl -X POST http://localhost:8000/api/customers/create \
  -F 'tipoCliente=Minorista' \
  -F 'nombre=Juan' \
  -F 'apellidos=Pérez' \
  -F 'dni=12345678' \
  -F 'direccion=Calle Falsa 123, Ciudad' \
  -F 'telefonos[0][description]=Principal' \
  -F 'telefonos[0][number]=987654321' \
  -F 'fotoFachada=@/ruta/imagen.png'
```