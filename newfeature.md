Al momento de hacer GET a /api/customers/{id}, se debe agregar la foto de la fachada al objeto de respuesta.
{
    "data": {
        "idCliente": 7,
        "nombre": "Scott",
        "apellidos": "Palomino",
        "tipoCliente": "Minorista",
        "dni": "80705961",
        "ruc": null,
        "razonSocial": null,
        "direccion": "Sector 2 Grupo 16 Manzana G Lote 20",
        "telefonos": [
            {
                "idTelefono": 8,
                "numero": "987731753",
                "description": "Telefono de Oficina"
            }
        ],
		"fotosFachada": [
            {
                "idFotoFachada": 7,
                "idCliente": 7,
                "foto": "7_1700534463.jpg",
                "created_at": "2025-11-11T03:01:03.000000Z",
                "updated_at": "2025-11-11T03:01:03.000000Z"
            },
			{
                "idFotoFachada": 8,
                "idCliente": 7,
                "foto": "7_1700534463.jpg",
                "created_at": "2025-11-11T03:01:03.000000Z",
                "updated_at": "2025-11-11T03:01:03.000000Z"
            },
        ],
        "created_at": "2025-11-11T03:01:03.000000Z",
        "updated_at": "2025-11-11T03:01:03.000000Z"
    },
    "success": true
}