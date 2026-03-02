<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoSync - Inicio de Sesión</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            display: flex;
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 1000px;
            width: 100%;
        }

        .login-left {
            flex: 1;
            padding: 60px;
            background: white;
        }

        .login-right {
            flex: 1;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-right::before {
            content: '';
            position: absolute;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            top: -100px;
            right: -100px;
        }

        .login-right::after {
            content: '';
            position: absolute;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            bottom: -50px;
            left: -50px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #e53e3e 0%, #dd6b20 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 24px;
        }

        .logo-image {
            width: 80px;
            height: 80px;
            object-fit: contain;
        }

        .logo-text {
            font-size: 28px;
            font-weight: bold;
            color: #1a365d;
        }

        h1 {
            color: #1a365d;
            font-size: 32px;
            margin-bottom: 12px;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 40px;
            font-size: 15px;
        }

        .form-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #2d3748;
            font-weight: 500;
            font-size: 14px;
        }

        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }

        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #1a365d;
            box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1);
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #2d3748;
            font-size: 14px;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .forgot-password {
            color: #1a365d;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.2s;
        }

        .forgot-password:hover {
            color: #e53e3e;
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #1a365d 0%, #2d3748 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 12px rgba(26, 54, 93, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 54, 93, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .btn-register {
            width: 100%;
            padding: 16px;
            background: transparent;
            color: #1a365d;
            border: 2px solid #1a365d;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            margin-top: 12px;
        }

        .btn-register:hover {
            background: #1a365d;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 54, 93, 0.3);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .alert {
            padding: 14px 16px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            display: none;
        }

        .alert-error {
            background: #fff5f5;
            color: #c53030;
            border: 1px solid #feb2b2;
        }

        .alert-success {
            background: #f0fff4;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }

        .feature {
            margin-bottom: 32px;
            position: relative;
            z-index: 1;
        }

        .feature-icon {
            width: 56px;
            height: 56px;
            background: rgba(229, 62, 62, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 16px;
        }

        .feature h3 {
            font-size: 20px;
            margin-bottom: 8px;
        }

        .feature p {
            opacity: 0.9;
            line-height: 1.6;
        }

        .loading-spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            margin-left: 10px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .login-right {
                display: none;
            }

            .login-left {
                padding: 40px 30px;
            }
        }

        .icon-wrench {
            width: 28px;
            height: 28px;
            stroke: #e53e3e;
            fill: none;
            stroke-width: 2;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-left">
            <div class="logo">
                <img src="<?php echo url('imgs/logo.png'); ?>" alt="AutoSync Logo" class="logo-image">
                <div class="logo-text">AutoSync</div>
            </div>

            <h1>Bienvenido</h1>
            <p class="subtitle">Ingresa tus credenciales para acceder al sistema</p>

            <div id="alertBox" class="alert"></div>

            <form id="loginForm">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" placeholder="tu@email.com" required
                        autocomplete="email">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required
                        autocomplete="current-password">
                </div>

                <div class="remember-forgot">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="remember">
                        <span>Recordarme</span>
                    </label>
                    <a href="#" class="forgot-password" id="forgotPasswordLink">¿Olvidaste tu contraseña?</a>
                </div>

                <button type="submit" class="btn-login" id="loginButton">
                    Iniciar Sesión
                    <span class="loading-spinner" id="loadingSpinner"></span>
                </button>

                <a href="<?php echo url('register'); ?>" class="btn-register">
                    Registrarse
                </a>
            </form>
        </div>

        <div class="login-right">
            <div class="feature">
                <div class="feature-icon">
                    <svg class="icon-wrench" viewBox="0 0 24 24">
                        <path
                            d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" />
                    </svg>
                </div>
                <h3>Gestión Integral de Talleres</h3>
                <p>Administra citas, órdenes de trabajo, inventario y facturación desde una sola plataforma.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">
                    <svg class="icon-wrench" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                    </svg>
                </div>
                <h3>Seguridad Garantizada</h3>
                <p>Tus datos están protegidos con los más altos estándares de seguridad y encriptación.</p>
            </div>

            <div class="feature">
                <div class="feature-icon">
                    <svg class="icon-wrench" viewBox="0 0 24 24">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12" />
                    </svg>
                </div>
                <h3>Trazabilidad Total</h3>
                <p>Seguimiento completo de cada vehículo y servicio realizado en tu taller.</p>
            </div>
        </div>
    </div>

    <script>
        const BASE_URL = '<?php echo defined("APP_URL") ? APP_URL : ""; ?>';
        const API_URL = BASE_URL + '/controllers/cauth.php';

        console.log('BASE_URL:', BASE_URL);
        console.log('API_URL:', API_URL);

        const loginForm = document.getElementById('loginForm');
        const loginButton = document.getElementById('loginButton');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const alertBox = document.getElementById('alertBox');
        const forgotPasswordLink = document.getElementById('forgotPasswordLink');

        function showAlert(message, type = 'error') {
            alertBox.textContent = message;
            alertBox.className = `alert alert-${type}`;
            alertBox.style.display = 'block';

            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 5000);
        }

        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            console.log('Formulario enviado');

            loginButton.disabled = true;
            loadingSpinner.style.display = 'inline-block';

            const formData = new FormData(loginForm);

            console.log('Email:', formData.get('email'));
            console.log('URL completa:', `${API_URL}?action=login`);

            try {
                const response = await fetch(`${API_URL}?action=login`, {
                    method: 'POST',
                    body: formData
                });

                console.log('Respuesta status:', response.status);

                const data = await response.json();
                console.log('Datos recibidos:', data);

                if (data.success) {
                    showAlert('¡Inicio de sesión exitoso! Redirigiendo...', 'success');

                    setTimeout(() => {
                        window.location.href = BASE_URL + '/dashboard';
                    }, 1000);
                } else {
                    showAlert(data.message || 'Error al iniciar sesión', 'error');
                    loginButton.disabled = false;
                    loadingSpinner.style.display = 'none';
                }
            } catch (error) {
                console.error('Error completo:', error);
                showAlert('Error de conexión: ' + error.message, 'error');
                loginButton.disabled = false;
                loadingSpinner.style.display = 'none';
            }
        });

        forgotPasswordLink.addEventListener('click', async (e) => {
            e.preventDefault();

            const email = document.getElementById('email').value;

            if (!email) {
                showAlert('Por favor ingresa tu correo electrónico primero', 'error');
                document.getElementById('email').focus();
                return;
            }

            if (!confirm(`¿Deseas recibir instrucciones de recuperación en ${email}?`)) {
                return;
            }

            const formData = new FormData();
            formData.append('email', email);

            try {
                const response = await fetch(`${API_URL}?action=reset`, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                showAlert(data.message, data.success ? 'success' : 'error');
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error al procesar la solicitud', 'error');
            }
        });

        document.getElementById('email').focus();
    </script>
</body>

</html>