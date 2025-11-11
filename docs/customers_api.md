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
- Los campos `ruc` y `razonSocial` pueden ser `null` para clientes `Minorista` o cuando corresponda.
- El arreglo `telefonos` siempre es un arreglo, puede ser vacío.
- La paginación devuelve `links` y `meta` estándar de Laravel.
- Filtros disponibles: `tipo` y `nombre`.

## Crear un cliente

- Endpoint: `POST /api/customers/create`
- Content-Type: `multipart/form-data`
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
  - `fotoFachada` (archivo, `image`, tamaño máximo 2MB)

### Observaciones sobre `fotoFachada`
- Se almacena físicamente en `public/storage/images/fotosFachada/`.
- El nombre del archivo sigue el formato: `idCliente_idFotoFachada.extensión`.
- La URL se devuelve utilizando `Storage::url`, con un formato como: `/storage/images/fotosFachada/123_456.jpg`.
- La lógica de guardado es idéntica a la de fotos de productos implementada en `productController`.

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

### Subir múltiples fotos de fachada
- Envía el request como `multipart/form-data` y adjunta varias imágenes usando el mismo campo de formulario.
- Ejemplo de estructura del formulario (conceptual):
  - Campos de texto como arriba (tipoCliente, nombre, apellidos, etc.).
  - `telefonos[0][description]`, `telefonos[0][number]`, etc.
  - `fotoFachada[]` (adjunta una o más imágenes, cada una `image`, máx. 2MB)
- Cada imagen será almacenada en `public/storage/images/fotosFachada/` y registrada con nombre `idCliente_idFotoFachada.extensión`.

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
    "fotoFachada": ["The fotoFachada must be an image."]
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
- Para servir archivos desde `storage`, asegúrate de tener el enlace simbólico creado:
  - `GET /create-storage-link` (ruta de utilidad incluida) o `php artisan storage:link`.
- Los listados y el detalle (`GET /api/customers` y `GET /api/customers/{id}`) retornan teléfonos, y pueden ampliarse en el futuro para incluir `fotosFachada` si se requiere.