Voy a usar un JSON para crear un cliente

Estas son las especificaciones del JSON para crear un cliente:
- `tipoCliente`: El tipo de cliente, puede ser "Minorista" , "Mayorista" o "Independiente".
- `nombre`: El nombre del cliente.
- `apellidos`: Los apellidos del cliente.
- `dni`: El número de identidad del cliente.
- `ruc`: El número de registro único del cliente. (opcional para Minorista e Independiente)
- `razonSocial`: La razón social del cliente. (opcional para Minorista e Independiente)
- `direccion`: La dirección del cliente.
- `telefonos`: Un array de objetos que contiene los números de teléfono del cliente [minimo 1]. Cada objeto tiene las siguientes propiedades:
    - `description`: La descripción del número de teléfono (por ejemplo, "Móvil Personal", "Oficina/Trabajo", "Móvil de Emergencia").
    - `number`: El número de teléfono.

{
    "tipoCliente": "Minorista",
    "nombre": "Javier",
    "apellidos": "Pérez Gómez",
    "dni": "78945612",
    "ruc": "10789456123",
    "razonSocial": "Javier Pérez Servicios E.I.R.L.",
    "direccion": "Av. Las Flores 123, San Martín de Porres",
    "telefonos": [
        {
            "description": "Móvil Personal",
            "number": "987654321"
        },
        {
            "description": "Móvil de Emergencia",
            "number": "999888777"
        }
    ]
}