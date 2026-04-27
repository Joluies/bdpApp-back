<?php
// Script para generar hashes bcrypt correctos de las contraseñas

// Generar hashes usando password_hash (compatible con Laravel)
$adminHash = password_hash('admin123', PASSWORD_BCRYPT, ['cost' => 12]);
$vendedorHash = password_hash('vendedor123', PASSWORD_BCRYPT, ['cost' => 12]);

echo "=== HASHES BCRYPT PARA LAS CONTRASEÑAS ===\n\n";
echo "admin123 hash:\n";
echo $adminHash . "\n\n";
echo "vendedor123 hash:\n";
echo $vendedorHash . "\n\n";

// Script SQL para actualizar
echo "=== SQL PARA ACTUALIZAR LAS CONTRASEÑAS ===\n\n";
echo "UPDATE `users` SET `password` = '" . $adminHash . "' WHERE `username` = 'admin';\n";
echo "UPDATE `users` SET `password` = '" . $vendedorHash . "' WHERE `username` = 'vendedor';\n";
?>
