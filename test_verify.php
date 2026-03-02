<?php
// test_verify.php - Verificar contraseña

$password = 'password123';
$hash_bd = '$2y$10$KuNXZy9u1TiXbzlYq4xM/ejkp0FiVOG6qHTflEtbi4n5QziCTFW7K';

echo "<h2>Prueba de Verificación</h2>";
echo "<p><strong>Contraseña:</strong> $password</p>";
echo "<p><strong>Hash:</strong> $hash_bd</p>";

if (password_verify($password, $hash_bd)) {
    echo "<p style='color: green;'><strong>✓ COINCIDE</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ NO COINCIDE</strong></p>";
}

// Generar uno nuevo
$nuevo_hash = password_hash($password, PASSWORD_DEFAULT);
echo "<hr>";
echo "<h2>Nuevo Hash Generado:</h2>";
echo "<p><strong>Hash:</strong> $nuevo_hash</p>";

if (password_verify($password, $nuevo_hash)) {
    echo "<p style='color: green;'><strong>✓ ESTE SÍ FUNCIONA</strong></p>";
} else {
    echo "<p style='color: red;'><strong>✗ ERROR</strong></p>";
}

echo "<hr>";
echo "<h2>SQL para actualizar:</h2>";
echo "<textarea style='width: 100%; height: 100px;'>";
echo "UPDATE usuarios SET password = '$nuevo_hash' WHERE email = 'clientenew@autosync.com';";
echo "</textarea>";
?>