<?php
/**
 * Script para Resetear Contraseñas - AutoSync
 * 
 * INSTRUCCIONES:
 * 1. Sube este archivo a la raíz de tu proyecto
 * 2. Accede a él desde el navegador: http://localhost/proyectoautosync/reset_passwords.php
 * 3. Las nuevas contraseñas serán:
 *    - admin@autosync.com -> admin123
 *    - supervisor@autosync.com -> supervisor123
 *    - mecanico@autosync.com -> mecanico123
 *    - recepcionista@autosync.com -> recepcionista123
 * 4. IMPORTANTE: Elimina este archivo después de usarlo por seguridad
 */

require_once __DIR__ . '/config/config.php';

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Reset de Contraseñas - AutoSync</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 16px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        h1 {
            color: #1a365d;
            margin-bottom: 10px;
        }
        .warning {
            background: #fff5f5;
            border: 2px solid #feb2b2;
            color: #c53030;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            font-weight: 500;
        }
        .success {
            background: #f0fff4;
            border: 2px solid #9ae6b4;
            color: #22543d;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .user-info {
            background: #f7fafc;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #1a365d;
        }
        .user-info strong { color: #1a365d; }
        .user-info code {
            background: #e2e8f0;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        button {
            background: linear-gradient(135deg, #e53e3e 0%, #dd6b20 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: all 0.3s;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(229, 62, 62, 0.4);
        }
        .btn-container { text-align: center; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🔐 Reset de Contraseñas</h1>
        <p style='color: #718096; margin-bottom: 20px;'>Script de recuperación de acceso</p>";

try {
    // Conectar a la base de datos
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Verificar si ya se ejecutó
    if (isset($_POST['reset'])) {

        // Definir usuarios y contraseñas
        $users = [
            ['email' => 'admin@autosync.com', 'password' => 'admin123'],
            ['email' => 'supervisor@autosync.com', 'password' => 'supervisor123'],
            ['email' => 'mecanico@autosync.com', 'password' => 'mecanico123'],
            ['email' => 'recepcionista@autosync.com', 'password' => 'recepcionista123']
        ];

        $updated = 0;

        echo "<div class='success'>✅ <strong>Proceso iniciado...</strong></div>";

        foreach ($users as $user) {
            $hashedPassword = password_hash($user['password'], PASSWORD_DEFAULT);

            $sql = "UPDATE usuarios SET password = :password WHERE email = :email";
            $stmt = $pdo->prepare($sql);

            if ($stmt->execute(['password' => $hashedPassword, 'email' => $user['email']])) {
                echo "<div class='user-info'>
                    ✓ Usuario actualizado:<br>
                    <strong>Email:</strong> <code>{$user['email']}</code><br>
                    <strong>Nueva contraseña:</strong> <code>{$user['password']}</code>
                </div>";
                $updated++;
            }
        }

        echo "<div class='success'>
            ✅ <strong>¡Proceso completado!</strong><br>
            Se actualizaron {$updated} usuarios correctamente.<br><br>
            <strong style='color: #c53030;'>⚠️ IMPORTANTE: Elimina este archivo ahora por seguridad.</strong>
        </div>";

        echo "<div class='btn-container'>
            <a href='" . url('login') . "' style='display: inline-block; background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%); color: white; text-decoration: none; padding: 15px 30px; border-radius: 8px; font-weight: 600; margin-top: 20px;'>
                Ir al Login
            </a>
        </div>";

    } else {
        // Mostrar formulario de confirmación
        echo "<div class='warning'>
            ⚠️ <strong>¡ATENCIÓN!</strong><br>
            Este script cambiará las contraseñas de TODOS los usuarios del sistema.
        </div>";

        echo "<h3 style='color: #1a365d; margin: 20px 0;'>Nuevas credenciales:</h3>";

        $newPasswords = [
            'admin@autosync.com' => 'admin123',
            'supervisor@autosync.com' => 'supervisor123',
            'mecanico@autosync.com' => 'mecanico123',
            'recepcionista@autosync.com' => 'recepcionista123'
        ];

        foreach ($newPasswords as $email => $password) {
            echo "<div class='user-info'>
                <strong>Email:</strong> <code>{$email}</code><br>
                <strong>Nueva contraseña:</strong> <code>{$password}</code>
            </div>";
        }

        echo "<form method='POST'>
            <div class='btn-container'>
                <button type='submit' name='reset' value='1'>
                    Resetear Contraseñas Ahora
                </button>
            </div>
        </form>";
    }

} catch (PDOException $e) {
    echo "<div class='warning'>
        ❌ <strong>Error de conexión:</strong><br>
        " . $e->getMessage() . "
    </div>";
}

echo "    </div>
</body>
</html>";
?>