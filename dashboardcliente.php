<?php
/**
 * Dashboard Cliente - AutoSync
 * Panel de control para clientes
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

// PERMITIR ACCESO A CLIENTES Y CLIENTENEW, PERO NO A ADMIN NI MECANICO
if ($_SESSION['user_role'] === 'admin') {
    registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'DENEGADO - admin redirigido de cliente');
    header('Location: ' . url('admin/dashboard'));
    exit();
}

if ($_SESSION['user_role'] === 'mecanico') {
    registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'DENEGADO - mecanico redirigido de cliente');
    header('Location: ' . url('mecanico/dashboard'));
    exit();
}
registrarAcceso($_SESSION['user_id'], $_SESSION['user_role'], $_SERVER['REQUEST_URI'], 'permitido');


?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Cuenta - AutoSync</title>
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
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            box-shadow: 4px 0 10px rgba(0, 0, 0, 0.1);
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
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 22px;
        }

        .logo-text {
            font-size: 24px;
            font-weight: bold;
        }

        .nav-menu {
            flex: 1;
            padding: 1.5rem 0;
        }

        .nav-item {
            padding: 0.875rem 1.5rem;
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
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-left: 3px solid white;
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
            width: 56px;
            height: 56px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 24px;
        }

        .user-details h4 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .user-details p {
            font-size: 12px;
            opacity: 0.8;
        }

        .btn-logout {
            width: 100%;
            padding: 12px;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.25);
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
        }

        .header h1 {
            font-size: 1.75rem;
            color: #1a365d;
        }

        .content {
            padding: 2rem;
        }

        .welcome-banner {
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            padding: 2.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            box-shadow: 0 8px 20px rgba(66, 153, 225, 0.3);
        }

        .welcome-banner h2 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .welcome-banner p {
            font-size: 1.1rem;
            opacity: 0.95;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #4299e1;
        }

        .summary-card h3 {
            color: #718096;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
        }

        .summary-card .value {
            color: #1a365d;
            font-size: 2rem;
            font-weight: bold;
        }

        .section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .section h3 {
            color: #1a365d;
            font-size: 1.25rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .vehicle-card {
            padding: 1.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }

        .vehicle-card:hover {
            border-color: #4299e1;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(66, 153, 225, 0.2);
        }

        .vehicle-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .vehicle-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1a365d;
            margin-bottom: 0.25rem;
        }

        .vehicle-plate {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: #4299e1;
            color: white;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .vehicle-info {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            color: #718096;
            font-size: 0.875rem;
        }

        .appointment-card {
            padding: 1.25rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 1rem;
            transition: all 0.3s;
        }

        .appointment-card:hover {
            border-color: #4299e1;
            background: #f0f9ff;
        }

        .appointment-date {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #3182ce;
            margin-bottom: 0.75rem;
        }

        .appointment-details {
            color: #4a5568;
            font-size: 0.875rem;
            line-height: 1.6;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .status-confirmed {
            background: #f0fff4;
            color: #22543d;
        }

        .status-pending {
            background: #fef5e7;
            color: #d97706;
        }

        .btn-primary {
            padding: 0.875rem 1.5rem;
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(66, 153, 225, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #718096;
        }

        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-state p {
            margin-bottom: 1.5rem;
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

            .summary-grid {
                grid-template-columns: 1fr;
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
                    <div class="logo-icon">🚗</div>
                    <div class="logo-text">AutoSync</div>
                </div>
            </div>

            <div class="nav-menu">
                <a href="#" class="nav-item active">
                    <span>🏠</span>
                    <span>Inicio</span>
                </a>
                <a href="#" class="nav-item">
                    <span>🚗</span>
                    <span>Mis Vehículos</span>
                </a>
                <a href="#" class="nav-item">
                    <span>📅</span>
                    <span>Mis Citas</span>
                </a>
                <a href="#" class="nav-item">
                    <span>🔧</span>
                    <span>Historial de Servicios</span>
                </a>
                <a href="#" class="nav-item">
                    <span>💳</span>
                    <span>Pagos y Facturas</span>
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
                <h1>Mi Cuenta</h1>
            </div>

            <div class="content">
                <div class="welcome-banner">
                    <h2>¡Hola,
                        <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                    </h2>
                    <p>Gestiona tus vehículos, citas y servicios de mantenimiento</p>
                </div>

                <div class="summary-grid">
                    <div class="summary-card">
                        <h3>Mis Vehículos</h3>
                        <div class="value">2</div>
                    </div>
                    <div class="summary-card">
                        <h3>Citas Programadas</h3>
                        <div class="value">1</div>
                    </div>
                    <div class="summary-card">
                        <h3>Servicios Realizados</h3>
                        <div class="value">8</div>
                    </div>
                </div>

                <div class="section">
                    <h3>🚗 Mis Vehículos</h3>

                    <div class="vehicle-card">
                        <div class="vehicle-header">
                            <div>
                                <div class="vehicle-title">Toyota Corolla 2020</div>
                                <div class="vehicle-plate">ABC-123</div>
                            </div>
                        </div>
                        <div class="vehicle-info">
                            <div><strong>Modelo:</strong> 2020</div>
                            <div><strong>Color:</strong> Blanco</div>
                            <div><strong>Kilometraje:</strong> 45,000 km</div>
                            <div><strong>Último servicio:</strong> Hace 2 meses</div>
                        </div>
                    </div>

                    <div class="vehicle-card">
                        <div class="vehicle-header">
                            <div>
                                <div class="vehicle-title">Honda Civic 2019</div>
                                <div class="vehicle-plate">XYZ-789</div>
                            </div>
                        </div>
                        <div class="vehicle-info">
                            <div><strong>Modelo:</strong> 2019</div>
                            <div><strong>Color:</strong> Negro</div>
                            <div><strong>Kilometraje:</strong> 62,000 km</div>
                            <div><strong>Último servicio:</strong> Hace 1 mes</div>
                        </div>
                    </div>

                    <button class="btn-primary" onclick="alert('Próximamente')">
                        ➕ Agregar Vehículo
                    </button>
                </div>

                <div class="section">
                    <h3>📅 Próximas Citas</h3>

                    <div class="appointment-card">
                        <div class="appointment-date">
                            📅 Lunes, 20 de Febrero - 10:00 AM
                            <span class="status-badge status-confirmed">Confirmada</span>
                        </div>
                        <div class="appointment-details">
                            <strong>Vehículo:</strong> Toyota Corolla 2020 (ABC-123)<br>
                            <strong>Servicio:</strong> Mantenimiento preventivo<br>
                            <strong>Duración estimada:</strong> 2 horas
                        </div>
                    </div>

                    <button class="btn-primary" onclick="alert('Próximamente')">
                        ➕ Agendar Nueva Cita
                    </button>
                </div>

                <div class="section">
                    <h3>🔧 Historial de Servicios Recientes</h3>

                    <div class="appointment-card">
                        <div class="appointment-date">
                            📅 15 de Enero, 2026
                        </div>
                        <div class="appointment-details">
                            <strong>Vehículo:</strong> Honda Civic 2019<br>
                            <strong>Servicio:</strong> Cambio de aceite y filtro<br>
                            <strong>Costo:</strong> $85,000<br>
                            <strong>Estado:</strong> <span class="status-badge status-confirmed">Completado</span>
                        </div>
                    </div>

                    <div class="appointment-card">
                        <div class="appointment-date">
                            📅 10 de Diciembre, 2025
                        </div>
                        <div class="appointment-details">
                            <strong>Vehículo:</strong> Toyota Corolla 2020<br>
                            <strong>Servicio:</strong> Revisión de frenos<br>
                            <strong>Costo:</strong> $120,000<br>
                            <strong>Estado:</strong> <span class="status-badge status-confirmed">Completado</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function logout() {
            window.location.href = '<?php echo url("logout"); ?>';
        }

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
        }, 300000);
    </script>
</body>

</html>