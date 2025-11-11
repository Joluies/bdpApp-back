Crea una tabla FotoFachada con los siguientes campos:
- idFotoFachada (int, primary key, auto increment)
- idCliente (int, foreign key)
- foto (string)
- created_at (timestamp)
- updated_at (timestamp)

La foto de la fachada se debe guardar en la carpeta public/storage/images/fotosFachada/
Cada foto debe tener un nombre único, por ejemplo: idCliente_idFotoFachada.jpg

La logica de guardado de la foto de la fachada debe ser identica a como se guarda la foto de los productos. [productController.php]

Luego, modificar el método store de la clase CustomerController para guardar la foto de la fachada.
Por último, agrega test para verificar que la foto de la fachada se guarda correctamente.

Reglas para guardar la foto de la fachada:
- El archivo debe ser una imagen (cualquier formato de imagen).
- El archivo debe tener un peso máximo de 2MB.

