<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva Contraseña - FCA UAQ</title>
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
            color:rgb(11, 128, 124);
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
        }

        .success-message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        button {
            background-color:rgb(11, 128, 124);
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
            display: block;
            width: 100%;
            margin-top: 20px;
        }

        button:hover {
            background-color:rgb(11, 128, 124);
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        .login-link a {
            color:rgb(11, 128, 124);
            text-decoration: none;
        }

        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>Establecer Nueva Contraseña - FCA</h1>
    </div>
    
    <div class="container">
        <?php
        session_start();
        
        // Verificar que se haya pasado el expediente y el código
        if (!isset($_GET['expediente']) ){
            header('Location: solicitar_codigo.php?error=Acceso no autorizado');
            exit();
        }
        
        // Mostrar mensaje de error si existe
        if (isset($_GET['error'])) {
            echo '<div class="error-message">'.htmlspecialchars($_GET['error']).'</div>';
        }
        ?>
        
        <form action="procesar_restablecimiento.php" method="POST">
            <input type="hidden" name="expediente" value="<?php echo htmlspecialchars($_GET['expediente']); ?>">
            
            <div class="form-group">
                <label for="codigo">Código de Verificación (6 dígitos):</label>
                <input type="text" id="codigo" name="codigo" required 
                       maxlength="6" pattern="\d{6}" 
                       title="Ingrese el código de 6 dígitos que recibió por correo">
            </div>
            
            <div class="form-group">
                <label for="nueva_password">Nueva Contraseña:</label>
                <div class="password-container">
                    <input type="password" id="nueva_password" name="nueva_password" required minlength="8">
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>
            
            <div class="form-group">
                <label for="confirmar_password">Confirmar Nueva Contraseña:</label>
                <div class="password-container">
                    <input type="password" id="confirmar_password" name="confirmar_password" required minlength="8">
                    <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                </div>
            </div>
            
            <button type="submit">Establecer Nueva Contraseña</button>
            
            <div class="login-link">
                <a href="login.php">Volver al inicio de sesión</a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            const password = document.getElementById('nueva_password');
            const confirmPassword = document.getElementById('confirmar_password');
            const codigoInput = document.getElementById('codigo');
            
            // Función para mostrar/ocultar contraseña
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            // Función para mostrar/ocultar confirmación de contraseña
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPassword.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            // Validación en tiempo real para el código (solo números)
            codigoInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^\d]/g, '');
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
            });
            
            // Validar que las contraseñas coincidan al enviar el formulario
            document.querySelector('form').addEventListener('submit', function(e) {
                if (password.value !== confirmPassword.value) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden. Por favor, verifica.');
                }
            });
        });
    </script>
</body>
</html>