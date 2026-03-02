<?php
// Generar hash nuevo
$password = 'password123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Resultado del Hash:</h2>";
echo "<p><strong>Contraseña:</strong> $password</p>";
echo "<p><strong>Hash generado:</strong><br>$hash</p>";

// Verificar que funciona
if (password_verify($password, $hash)) {
    echo "<p style='color: green;'><strong>✓ VERIFICACIÓN CORRECTA</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ ERROR EN VERIFICACIÓN</strong></p>";
}

// Probar con el hash que está en la BD
$hash_bd = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
echo "<hr>";
echo "<h2>Verificando hash de la BD:</h2>";
echo "<p><strong>Hash actual en BD:</strong><br>$hash_bd</p>";

if (password_verify($password, $hash_bd)) {
    echo "<p style='color: green;'><strong>✓ EL HASH DE LA BD FUNCIONA CON 'password123'</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ EL HASH DE LA BD NO FUNCIONA</strong></p>";
}

// SQL para actualizar
echo "<hr>";
echo "<h2>SQL para actualizar:</h2>";
echo "<textarea style='width: 100%; height: 100px; font-family: monospace;'>";
echo "UPDATE usuarios SET password = '$hash' WHERE email = 'prueba@test.com';";
echo "</textarea>";
?>