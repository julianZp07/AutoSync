<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - AutoSync</title>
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

        .register-container {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            padding: 60px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
            justify-content: center;
        }

        .logo-image {
            width: 60px;
            height: 60px;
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
            text-align: center;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 40px;
            font-size: 15px;
            text-align: center;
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

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="tel"] {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            transition: all 0.3s;
            outline: none;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        input[type="tel"]:focus {
            border-color: #1a365d;
            box-shadow: 0 0 0 3px rgba(26, 54, 93, 0.1);
        }

        .btn-register {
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

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(26, 54, 93, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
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

        .login-link {
            text-align: center;
            margin-top: 24px;
            color: #718096;
            font-size: 14px;
        }

        .login-link a {
            color: #1a365d;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            color: #e53e3e;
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

        .password-requirements {
            font-size: 12px;
            color: #718096;
            margin-top: 8px;
            line-height: 1.6;
        }
    </style>
</head>

<body>
    <div class="register-container">
        <div class="logo">
            <img src="<?php echo url('imgs/logo.png'); ?>" alt="AutoSync Logo" class="logo-image">
            <div class="logo-text">AutoSync</div>
        </div>

        <h1>Crear Cuenta</h1>
        <p class="subtitle">Regístrate para acceder al sistema</p>

        <div id="alertBox" class="alert"></div>

        <form id="registerForm">
            <div class="form-group">
                <label for="nombre">Nombre Completo *</label>
                <input type="text" id="nombre" name="nombre" required>
            </div>

            <div class="form-group">
                <label for="email">Correo Electrónico *</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="telefono">Teléfono (Opcional)</label>
                <input type="tel" id="telefono" name="telefono">
            </div>

            <div class="form-group">
                <label for="password">Contraseña *</label>
                <input type="password" id="password" name="password" required minlength="6">
                <div class="password-requirements">
                    Mínimo 6 caracteres
                </div>
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirmar Contraseña *</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="6">
            </div>

            <button type="submit" class="btn-register" id="registerButton">
                Registrarse
                <span class="loading-spinner" id="loadingSpinner"></span>
            </button>
        </form>

        <div class="login-link">
            ¿Ya tienes cuenta? <a href="<?php echo url('login'); ?>">Inicia sesión aquí</a>
        </div>
    </div>

    <script>
        const BASE_URL = '<?php echo defined("APP_URL") ? APP_URL : ""; ?>';
        const API_URL = BASE_URL + '/controllers/cauth.php';

        const registerForm = document.getElementById('registerForm');
        const registerButton = document.getElementById('registerButton');
        const loadingSpinner = document.getElementById('loadingSpinner');
        const alertBox = document.getElementById('alertBox');

        function showAlert(message, type = 'error') {
            alertBox.textContent = message;
            alertBox.className = `alert alert-${type}`;
            alertBox.style.display = 'block';

            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 5000);
        }

        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            // Validar que las contraseñas coincidan
            const password = document.getElementById('password').value;
            const passwordConfirm = document.getElementById('password_confirm').value;

            if (password !== passwordConfirm) {
                showAlert('Las contraseñas no coinciden', 'error');
                return;
            }

            // Deshabilitar botón y mostrar loading
            registerButton.disabled = true;
            loadingSpinner.style.display = 'inline-block';

            const formData = new FormData(registerForm);

            try {
                const response = await fetch(`${API_URL}?action=register`, {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();
                console.log('Respuesta:', data);

                if (data.success) {
                    showAlert('¡Registro exitoso! Redirigiendo al login...', 'success');

                    setTimeout(() => {
                        window.location.href = BASE_URL + '/login';
                    }, 2000);
                } else {
                    showAlert(data.message || 'Error al registrarse', 'error');
                    registerButton.disabled = false;
                    loadingSpinner.style.display = 'none';
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error de conexión: ' + error.message, 'error');
                registerButton.disabled = false;
                loadingSpinner.style.display = 'none';
            }
        });

        document.getElementById('nombre').focus();
    </script>
</body>

</html>