<?php
// Script para generar hashes bcrypt de contraseñas

// Incluir el archivo de autoload de Composer
require __DIR__ . '/vendor/autoload.php';

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Esto inicializa Illuminate
class Application extends \Illuminate\Container\Container
{
    public function isDownForMaintenance()
    {
        return false;
    }
}

// Alternativamente, usar la función nativa de PHP 7+
function generateBcryptHash($password, $cost = 12) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => $cost]);
}

// Generar hashes para las contraseñas
$password_admin = 'admin123';
$password_vendedor = 'vendedor123';

$hash_admin = generateBcryptHash($password_admin);
$hash_vendedor = generateBcryptHash($password_vendedor);

echo "=== HASHES DE CONTRASEÑAS GENERADOS ===\n\n";
echo "Usuario: admin\n";
echo "Contraseña: admin123\n";
echo "Hash: " . $hash_admin . "\n\n";

echo "Usuario: vendedor\n";
echo "Contraseña: vendedor123\n";
echo "Hash: " . $hash_vendedor . "\n\n";

echo "=== SQL PARA ACTUALIZAR LA BD ===\n\n";
echo "UPDATE `users` SET `password` = '" . $hash_admin . "' WHERE `username` = 'admin';\n";
echo "UPDATE `users` SET `password` = '" . $hash_vendedor . "' WHERE `username` = 'vendedor';\n";
?>
