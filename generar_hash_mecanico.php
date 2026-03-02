<?php
$password = 'Meca123!';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Hash para: Meca123!</h2>";
echo "<textarea style='width:100%; height:80px;'>$hash</textarea>";

echo "<h3>SQL para actualizar:</h3>";
echo "<textarea style='width:100%; height:80px;'>UPDATE usuarios SET password = '$hash' WHERE email = 'mecanico@autosync.com';</textarea>";

if (password_verify($password, $hash)) {
    echo "<p style='color:green;'>✅ Hash verificado correctamente</p>";
}
?>