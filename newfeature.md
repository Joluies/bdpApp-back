Crea un api para consultar todos los clientes.
El api base es:
GET /api/customers
Necesito recibir los datos de los clientes en formato JSON.
y su teléfonos tambien en formato JSON.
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
},

Y tambiem para buscar un cliente por id.
GET /api/customers/{id}
Necesito recibir los datos del cliente en formato JSON.
y su teléfonos tambien en formato JSON.
{
    "idCliente": 4,
    "nombre": "Scott",
    "apellidos": "Palomino",
    "tipoCliente": "Mayorista",
    "dni": "34503969",
    "ruc": "20706029597" // o null si es minorista,
    "razonSocial": "DrompsDev" // o null si es minorista,
    "direccion": "Sector 2 Grupo 16 Manzana G Lote 20",
    "telefonos": [
        {
            "idTelefono": 1,
            "numero": "987654321",
            "description": "Celular"
        } // puede ser uno o más
    ],
    "created_at": "2025-11-08T20:57:33.000000Z",
    "updated_at": "2025-11-08T20:57:33.000000Z"
}