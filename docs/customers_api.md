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