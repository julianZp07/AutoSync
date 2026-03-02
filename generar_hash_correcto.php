<?php
// Generar hash correcto para Admin123!
$password = 'Admin123!';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Hash generado para: Admin123!</h2>";
echo "<p><strong>Hash:</strong><br>";
echo "<textarea style='width:100%; height:100px;'>$hash</textarea></p>";

// Verificar que funciona
if (password_verify($password, $hash)) {
    echo "<p style='color:green; font-weight:bold;'>✅ Verificación exitosa: El hash es correcto</p>";
} else {
    echo "<p style='color:red; font-weight:bold;'>❌ Error: El hash no funciona</p>";
}

// Generar SQL para actualizar
echo "<h3>SQL para actualizar en phpMyAdmin:</h3>";
echo "<textarea style='width:100%; height:80px;'>UPDATE usuarios SET password = '$hash' WHERE email = 'admin@autosync.com';</textarea>";
?>