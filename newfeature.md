En la tabla Customer, agregarle la columna coordenadas para guardar las coordenadas de la dirección del cliente, Latitud y Longitud.

Tienes que utilizar el paquete grimzy/laravel-mysql-spatial para guardar las coordenadas.
Esta columna es opcional.

Al hacer GET /api/customers tiene que devolver el cliente y la coordenada
{
	"id": 123,
	"nombre": "Juan Perez",
	"email": "juan@example.com",
	"telefono": "987654321",
	"direccion": "Calle Falsa 123",
	"coordenadas": {
		"latitud": -34.603722,
		"longitud": -58.381592
	}
}

Se tiene que poder actualizar la coordenada del cliente.
Para actualizar la coordenada, se tiene que hacer un PUT /api/customers/{id} con el siguiente body:
{
	"coordenadas": {
		"latitud": -34.603722,
		"longitud": -58.381592
	}
}

