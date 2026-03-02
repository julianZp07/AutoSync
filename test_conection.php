<?php
$servername = "localhost";
$username = "root";  // Usuario por defecto
$password = "";      // Vacío por defecto en XAMPP
$dbname = "autosync";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
echo "Conexión exitosa a autosync. Usuarios: " . $conn->query("SELECT COUNT(*) FROM usuarios")->fetch_row()[0];

$conn->close();
?>
