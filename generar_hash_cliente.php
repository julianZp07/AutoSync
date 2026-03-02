<?php
$password = 'Cliente123!';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Hash para: Cliente123!</h2>";
echo "<p><strong>Hash generado:</strong></p>";
echo "<textarea style='width:100%; height:100px;'>$hash</textarea>";

// Verificar
if (password_verify($password, $hash)) {
    echo "<p style='color:green;'>✅ Hash verificado correctamente</p>";
}


// SQL para ACTUALIZAR si ya existe
echo "<h3>2) SQL para ACTUALIZAR si ya existe:</h3>";
echo "<textarea style='width:100%; height:80px;'>UPDATE usuarios SET password = '$hash' WHERE rol = 'cliente';</textarea>";
?>