<?php
/**
 * Dashboard Mecánico - AutoSync
 * Panel de control para mecánicos
 */

// Verificar que la sesión esté iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . url('login'));
    exit();
}

// VERIFICAR QUE SEA MECÁNICO
if ($_SESSION['user_role'] !== 'mecanico') {
    registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'DENEGADO - intento acceso mecanico');
    // Redirigir según el rol
    switch ($_SESSION['user_role']) {
        case 'admin':
            header('Location: ' . url('dashboard'));
            break;
        case 'supervisor':
            header('Location: ' . url('supervisor/dashboard'));
            break;
        case 'recepcionista':
            header('Location: ' . url('recepcionista/dashboard'));
            break;
        default:
            session_unset();
            session_destroy();
            header('Location: ' . url('login'));
            break;
    }
    exit();
}
registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'acceso correcto a mecanico');

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mecánico - AutoSync</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
            background: #f7fafc;
            color: #2d3748;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #2d3748 0%, #1a202c 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
        }

        .logo {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo-content {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: #48bb78;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .logo-text {
            font-size: 22px;
            font-weight: bold;
        }

        .nav-menu {
            flex: 1;
            padding: 1.5rem 0;
        }

        .nav-item {
            padding: 0.75rem 1.5rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            cursor: pointer;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }

        .nav-item.active {
            background: rgba(72, 187, 120, 0.2);
            color: white;
            border-left: 3px solid #48bb78;
        }

        .user-info {
            padding: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 48px;
            height: 48px;
            background: #48bb78;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 18px;
        }

        .user-details h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .user-details p {
            font-size: 12px;
            opacity: 0.8;
        }

        .btn-logout {
            width: 100%;
            padding: 10px;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
        }

        .header {
            background: white;
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 1.5rem;
            color: #1a365d;
        }

        .mechanic-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 1rem;
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            color: white;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }

        .content {
            padding: 2rem;
        }

        .welcome-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .welcome-card h2 {
            color: #1a365d;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .welcome-card p {
            color: #718096;
            font-size: 1.1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-card h3 {
            color: #718096;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }

        .stat-card .stat-value {
            color: #1a365d;
            font-size: 2rem;
            font-weight: bold;
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #48bb78 0%, #38a169 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
            margin-bottom: 1rem;
        }

        .work-orders {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .work-orders h3 {
            color: #1a365d;
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .order-item {
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }

        .order-item:hover {
            border-color: #48bb78;
            background: #f0fff4;
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .order-title {
            font-weight: 600;
            color: #1a365d;
        }

        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-pending {
            background: #fef5e7;
            color: #d97706;
        }

        .status-progress {
            background: #dbeafe;
            color: #2563eb;
        }

        .order-details {
            color: #718096;
            font-size: 0.875rem;
        }

        .alert-success {
            background: #f0fff4;
            border-left: 4px solid #48bb78;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .alert-success p {
            color: #22543d;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }

            .main-content {
                margin-left: 70px;
            }

            .logo-text,
            .nav-item span:not(:first-child),
            .user-details {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <div class="logo-content">
                    <div class="logo-icon">🔧</div>
                    <div class="logo-text">AutoSync</div>
                </div>
            </div>

            <div class="nav-menu">
                <a href="#" class="nav-item active">
                    <span>📊</span>
                    <span>Mi Dashboard</span>
                </a>
                <a href="#" class="nav-item">
                    <span>🔧</span>
                    <span>Mis Órdenes</span>
                </a>
                <a href="#" class="nav-item">
                    <span>📋</span>
                    <span>Historial</span>
                </a>
                <a href="#" class="nav-item">
                    <span>🚗</span>
                    <span>Vehículos</span>
                </a>
                <a href="#" class="nav-item">
                    <span>📦</span>
                    <span>Inventario</span>
                </a>
                <a href="#" class="nav-item">
                    <span>👤</span>
                    <span>Mi Perfil</span>
                </a>
            </div>

            <div class="user-info">
                <div class="user-profile">
                    <div class="user-avatar">
                        <?php
                        $initial = substr($_SESSION['user_name'], 0, 1);
                        echo strtoupper($initial);
                        ?>
                    </div>
                    <div class="user-details">
                        <h4>
                            <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                        </h4>
                        <p>
                            <?php echo htmlspecialchars($_SESSION['user_email']); ?>
                        </p>
                    </div>
                </div>
                <button class="btn-logout" onclick="logout()">Cerrar Sesión</button>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="header">
                <h1>Dashboard Mecánico</h1>
                <div class="mechanic-badge">
                    <span>🔧</span>
                    <span>Mecánico</span>
                </div>
            </div>

            <div class="content">
                <div class="alert-success">
                    <p>👋 <strong>¡Bienvenido de vuelta!</strong> Tienes 3 órdenes de trabajo pendientes para hoy.</p>
                </div>

                <div class="welcome-card">
                    <h2>Hola,
                        <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                    </h2>
                    <p>Gestiona tus órdenes de trabajo y mantén el taller funcionando</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">⏳</div>
                        <h3>Órdenes Pendientes</h3>
                        <div class="stat-value">3</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">🔧</div>
                        <h3>En Proceso</h3>
                        <div class="stat-value">2</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">✅</div>
                        <h3>Completadas Hoy</h3>
                        <div class="stat-value">5</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon">📊</div>
                        <h3>Total del Mes</h3>
                        <div class="stat-value">42</div>
                    </div>
                </div>

                <div class="work-orders">
                    <h3>Mis Órdenes de Trabajo</h3>

                    <div class="order-item">
                        <div class="order-header">
                            <div class="order-title">🚗 Orden #1234 - Toyota Corolla 2020</div>
                            <span class="order-status status-progress">En Proceso</span>
                        </div>
                        <div class="order-details">
                            <p><strong>Cliente:</strong> María García</p>
                            <p><strong>Servicio:</strong> Cambio de aceite y filtro</p>
                            <p><strong>Estimado:</strong> 2 horas</p>
                        </div>
                    </div>

                    <div class="order-item">
                        <div class="order-header">
                            <div class="order-title">🚙 Orden #1235 - Honda Civic 2019</div>
                            <span class="order-status status-pending">Pendiente</span>
                        </div>
                        <div class="order-details">
                            <p><strong>Cliente:</strong> Carlos Rodríguez</p>
                            <p><strong>Servicio:</strong> Revisión de frenos</p>
                            <p><strong>Estimado:</strong> 3 horas</p>
                        </div>
                    </div>

                    <div class="order-item">
                        <div class="order-header">
                            <div class="order-title">🚗 Orden #1236 - Mazda 3 2021</div>
                            <span class="order-status status-pending">Pendiente</span>
                        </div>
                        <div class="order-details">
                            <p><strong>Cliente:</strong> Ana Martínez</p>
                            <p><strong>Servicio:</strong> Mantenimiento preventivo</p>
                            <p><strong>Estimado:</strong> 4 horas</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función de logout SIN confirmación
        function logout() {
            window.location.href = '<?php echo url("logout"); ?>';
        }

        // Verificar sesión cada 5 minutos
        setInterval(async () => {
            try {
                const response = await fetch('<?php echo url("controllers/cauth.php?action=check"); ?>');
                const data = await response.json();

                if (!data.success) {
                    alert('Tu sesión ha expirado. Serás redirigido al login.');
                    window.location.href = '<?php echo url("login"); ?>';
                }
            } catch (error) {
                console.error('Error checking session:', error);
            }
        }, 300000); // 5 minutos
    </script>
</body>

</html>