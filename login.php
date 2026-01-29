<?php
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
        }

        .header {
            background-color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            margin-bottom: 20px;
        }

        .logo-img {
            height: 100px;
        }

        .container {
            max-width: 500px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }

        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #f5c6cb;
        }

        .success-message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
        }

        .info-message {
            background-color: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #bee5eb;
        }

        button {
            background-color: rgb(11, 128, 124);
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
            display: block;
            width: 100%;
            margin-top: 20px;
            transition: background-color 0.3s;
        }

        button:hover {
            background-color: rgb(8, 100, 97);
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

        .register-link a {
            color: rgb(11, 128, 124);
            text-decoration: none;
            font-weight: bold;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }

        .forgot-password a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
        }

        .forgot-password a:hover {
            text-decoration: underline;
            color: rgb(11, 128, 124);
        }

        .instructions {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 4px solid rgb(11, 128, 124);
            font-size: 14px;
        }

        .instructions h3 {
            margin-top: 0;
            color: rgb(11, 128, 124);
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            color: #666;
            font-size: 14px;
            border-top: 1px solid #eee;
        }

        @media (max-width: 768px) {
            .logos {
                flex-direction: column;
                gap: 15px;
            }
            
            .logo-img {
                height: 80px;
            }
            
            .container {
                margin: 10px;
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/sormi1.png" alt="Sormi" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>Inicio de Sesión - Facultad de Contaduría y Administración</h1>
    </div>
    
    <div class="container">
        <?php
        // Mostrar mensaje de error si existe
        if (isset($_GET['error'])) {
            echo '<div class="error-message"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($_GET['error']) . '</div>';
        }
        
        // Mostrar mensaje de éxito si existe (por ejemplo, después de registro)
        if (isset($_GET['exito'])) {
            echo '<div class="success-message"><i class="fas fa-check-circle"></i> ¡Registro exitoso! Por favor inicia sesión.</div>';
        }
        
        // Mostrar mensaje informativo
        if (isset($_GET['info'])) {
            echo '<div class="info-message"><i class="fas fa-info-circle"></i> ' . htmlspecialchars($_GET['info']) . '</div>';
        }
        
        // Mostrar mensaje si se está usando la base de datos de respaldo
        if (isset($_GET['respaldo'])) {
            echo '<div class="info-message"><i class="fas fa-database"></i> Sistema de autenticación usando base de datos de respaldo.</div>';
        }
        ?>
                
        <form action="validar_login.php" method="POST" id="loginForm">
            <div class="form-group">
                <label for="expediente">
                    <i class="fas fa-id-card"></i> Número de Expediente (6 dígitos):
                </label>
                <input type="text" id="expediente" name="expediente" required 
                       maxlength="6" pattern="\d{6}" 
                       title="Ingrese su número de expediente de 6 dígitos"
                       placeholder="Ej: 123456">
                <div id="expedienteError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Contraseña:
                </label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required 
                           placeholder="Ingresa tu contraseña">
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>
            
            <div class="forgot-password">
                <a href="reset.php">¿Olvidaste tu contraseña?</a>
            </div>
            
            <button type="submit" id="submitBtn">
                <i class="fas fa-sign-in-alt"></i> Iniciar Sesión
            </button>
            
            <div class="register-link">
                ¿No tienes cuenta? <a href="registrar.php">Regístrate aquí</a>
            </div>
        </form>
    </div>
    
    <div class="footer">
        <p>Facultad de Contaduría y Administración - Universidad Autónoma de Querétaro</p>
        <p>Sistema de Gestión de Alumnos</p>
        <p><i class="fas fa-shield-alt"></i> Sistema seguro - Tus datos están protegidos</p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');
            const expedienteInput = document.getElementById('expediente');
            const loginForm = document.getElementById('loginForm');
            const submitBtn = document.getElementById('submitBtn');
            
            // Función para mostrar/ocultar contraseña
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            // Validación en tiempo real para el expediente (solo números)
            expedienteInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^\d]/g, '');
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
            });
            
            // Validación del formulario antes de enviar
            loginForm.addEventListener('submit', function(e) {
                let isValid = true;
                let errorMessage = '';
                
                // Validar expediente
                const expediente = expedienteInput.value.trim();
                if (expediente.length !== 6 || !/^\d{6}$/.test(expediente)) {
                    isValid = false;
                    errorMessage = 'El expediente debe contener exactamente 6 dígitos';
                    expedienteInput.style.borderColor = '#dc3545';
                } else {
                    expedienteInput.style.borderColor = '#ddd';
                }
                
                // Validar contraseña
                const pass = password.value.trim();
                if (pass.length === 0) {
                    isValid = false;
                    errorMessage = errorMessage || 'La contraseña es requerida';
                    password.style.borderColor = '#dc3545';
                } else if (pass.length < 4) {
                    isValid = false;
                    errorMessage = 'La contraseña debe tener al menos 4 caracteres';
                    password.style.borderColor = '#dc3545';
                } else {
                    password.style.borderColor = '#ddd';
                }
                
                if (!isValid) {
                    e.preventDefault();
                    alert(errorMessage);
                } else {
                    // Deshabilitar botón para evitar múltiples clics
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Validando...';
                    submitBtn.style.backgroundColor = '#999';
                    
                    // El formulario se enviará normalmente
                }
            });
            
            // Restaurar borde normal cuando el usuario empiece a escribir
            expedienteInput.addEventListener('focus', function() {
                this.style.borderColor = '#ddd';
            });
            
            password.addEventListener('focus', function() {
                this.style.borderColor = '#ddd';
            });
            
            // Auto-focus en el campo de expediente
            expedienteInput.focus();
            
            // Limpiar mensajes de error después de 5 segundos
            setTimeout(function() {
                const errorMessages = document.querySelectorAll('.error-message, .success-message, .info-message');
                errorMessages.forEach(function(msg) {
                    msg.style.opacity = '0.7';
                });
            }, 5000);
        });
    </script>
</body>
</html>