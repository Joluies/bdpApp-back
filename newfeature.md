Crea una tabla Teléfono

La tabla Telefono debe tener los siguientes campos:
- idTelefono
- idCliente
- number
- description

Un cliente puede tener varios teléfonos, por lo que la relación es de uno a muchos entre Cliente y Telefono.

El número del cliente es único, por lo que se debe agregar una restricción única en el campo number de la tabla Telefono.

Además, se debe agregar una restricción de clave externa en el campo idCliente de la tabla Telefono, referenciando el campo idCliente de la tabla Cliente.

Si borro el cliente, se borran sus números de teléfono.

