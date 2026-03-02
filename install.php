<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalador AutoSync</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            padding: 2rem;
            min-height: 100vh;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #1a365d;
            margin-bottom: 0.5rem;
            font-size: 2rem;
        }
        .subtitle {
            color: #718096;
            margin-bottom: 2rem;
        }
        .check-item {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 8px;
            border-left: 4px solid #e2e8f0;
        }
        .check-item.success {
            background: #f0fff4;
            border-color: #38a169;
        }
        .check-item.error {
            background: #fff5f5;
            border-color: #e53e3e;
        }
        .check-item.warning {
            background: #fffaf0;
            border-color: #dd6b20;
        }
        .check-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
        }
        .icon.success { background: #38a169; color: white; }
        .icon.error { background: #e53e3e; color: white; }
        .icon.warning { background: #dd6b20; color: white; }
        .check-description {
            color: #4a5568;
            font-size: 0.875rem;
        }
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin-top: 1rem;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .section {
            margin-bottom: 2rem;
        }
        .section-title {
            color: #2d3748;
            font-size: 1.25rem;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }
        .code {
            background: #f7fafc;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 AutoSync - Verificación de Instalación</h1>
        <p class="subtitle">Verifica que todo esté configurado correctamente</p>

        <?php
        $checks = [];
        $all_ok = true;

        // 1. Verificar PHP
        $php_version = phpversion();
        $php_ok = version_compare($php_version, '7.4', '>=');
        $checks[] = [
            'title' => 'Versión de PHP',
            'status' => $php_ok ? 'success' : 'error',
            'description' => $php_ok 
                ? "PHP $php_version ✓ (Mínimo requerido: 7.4)" 
                : "PHP $php_version ✗ (Se requiere PHP 7.4 o superior)"
        ];
        $all_ok = $all_ok && $php_ok;

        // 2. Verificar extensiones de PHP
        $extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
        foreach ($extensions as $ext) {
            $ext_loaded = extension_loaded($ext);
            $checks[] = [
                'title' => "Extensión PHP: $ext",
                'status' => $ext_loaded ? 'success' : 'error',
                'description' => $ext_loaded ? 'Instalada ✓' : 'NO instalada ✗'
            ];
            $all_ok = $all_ok && $ext_loaded;
        }

        // 3. Verificar archivos principales
        $files = [
            'index.php' => 'Punto de entrada',
            '.htaccess' => 'Configuración Apache',
            'config/config.php' => 'Configuración',
            'includes/functions.php' => 'Funciones auxiliares',
            'controllers/cauth.php' => 'Controlador de autenticación',
            'models/mauth.php' => 'Modelo de autenticación',
            'views/login.php' => 'Vista de login',
            'views/dashboard.php' => 'Vista de dashboard',
        ];

        foreach ($files as $file => $desc) {
            $exists = file_exists(__DIR__ . '/' . $file);
            $checks[] = [
                'title' => $desc,
                'status' => $exists ? 'success' : 'error',
                'description' => $exists ? "Archivo: <span class='code'>$file</span> ✓" : "Archivo: <span class='code'>$file</span> NO encontrado ✗"
            ];
            $all_ok = $all_ok && $exists;
        }

        // 4. Verificar permisos de escritura
        $writable_dirs = ['uploads', 'logs'];
        foreach ($writable_dirs as $dir) {
            $dir_path = __DIR__ . '/' . $dir;
            $exists = file_exists($dir_path);
            $writable = $exists && is_writable($dir_path);
            
            if (!$exists) {
                @mkdir($dir_path, 0755, true);
                $exists = file_exists($dir_path);
                $writable = $exists && is_writable($dir_path);
            }

            $checks[] = [
                'title' => "Permisos: /$dir",
                'status' => $writable ? 'success' : ($exists ? 'warning' : 'error'),
                'description' => $writable 
                    ? 'Escribible ✓' 
                    : ($exists ? 'Existe pero NO es escribible (puede causar problemas)' : 'No existe ✗')
            ];
        }

        // 5. Verificar mod_rewrite
        $mod_rewrite = function_exists('apache_get_modules') 
            ? in_array('mod_rewrite', apache_get_modules()) 
            : null;
        
        if ($mod_rewrite !== null) {
            $checks[] = [
                'title' => 'mod_rewrite de Apache',
                'status' => $mod_rewrite ? 'success' : 'error',
                'description' => $mod_rewrite 
                    ? 'Habilitado ✓' 
                    : 'NO habilitado ✗ (Las URLs amigables no funcionarán)'
            ];
            $all_ok = $all_ok && $mod_rewrite;
        } else {
            $checks[] = [
                'title' => 'mod_rewrite de Apache',
                'status' => 'warning',
                'description' => 'No se puede verificar (función apache_get_modules no disponible)'
            ];
        }

        // 6. Verificar conexión a base de datos
        if (file_exists(__DIR__ . '/config/config.php')) {
            require_once __DIR__ . '/config/config.php';
            
            try {
                $pdo = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                    DB_USER,
                    DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                
                $checks[] = [
                    'title' => 'Conexión a Base de Datos',
                    'status' => 'success',
                    'description' => 'Conectado a <span class="code">' . DB_NAME . '</span> ✓'
                ];

                // Verificar tabla usuarios
                $stmt = $pdo->query("SHOW TABLES LIKE 'usuarios'");
                $table_exists = $stmt->rowCount() > 0;
                
                $checks[] = [
                    'title' => 'Tabla de usuarios',
                    'status' => $table_exists ? 'success' : 'error',
                    'description' => $table_exists 
                        ? 'Tabla "usuarios" existe ✓' 
                        : 'Tabla "usuarios" NO existe ✗ (Ejecutar database/autosync.sql)'
                ];
                $all_ok = $all_ok && $table_exists;

            } catch (PDOException $e) {
                $checks[] = [
                    'title' => 'Conexión a Base de Datos',
                    'status' => 'error',
                    'description' => 'Error: ' . $e->getMessage() . ' ✗'
                ];
                $all_ok = false;
            }
        }

        // Mostrar resultados
        ?>

        <div class="section">
            <h2 class="section-title">Resultados de Verificación</h2>
            
            <?php foreach ($checks as $check): ?>
                <div class="check-item <?php echo $check['status']; ?>">
                    <div class="check-title">
                        <span class="icon <?php echo $check['status']; ?>">
                            <?php 
                                echo $check['status'] === 'success' ? '✓' : 
                                     ($check['status'] === 'error' ? '✗' : '!'); 
                            ?>
                        </span>
                        <?php echo $check['title']; ?>
                    </div>
                    <div class="check-description">
                        <?php echo $check['description']; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($all_ok): ?>
            <div class="check-item success">
                <div class="check-title">
                    <span class="icon success">✓</span>
                    ¡Todo listo!
                </div>
                <div class="check-description">
                    El sistema está correctamente configurado y listo para usar.
                </div>
            </div>
            <a href="/" class="btn">Ir al Login</a>
        <?php else: ?>
            <div class="check-item error">
                <div class="check-title">
                    <span class="icon error">✗</span>
                    Hay problemas que resolver
                </div>
                <div class="check-description">
                    Revisa los errores arriba y corrígelos antes de continuar.
                    Consulta la documentación en IMPLEMENTACION.md
                </div>
            </div>
        <?php endif; ?>

        <div class="section" style="margin-top: 2rem; padding-top: 2rem; border-top: 2px solid #e2e8f0;">
            <h2 class="section-title">Información del Sistema</h2>
            <div style="font-size: 0.875rem; color: #4a5568;">
                <p><strong>Servidor:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Desconocido'; ?></p>
                <p><strong>PHP:</strong> <?php echo phpversion(); ?></p>
                <p><strong>Ruta del sistema:</strong> <span class="code"><?php echo __DIR__; ?></span></p>
                <p><strong>URL base:</strong> <span class="code"><?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']); ?></span></p>
            </div>
        </div>
    </div>
</body>
</html>