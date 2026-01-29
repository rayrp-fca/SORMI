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

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

        .register-link a {
            color:rgb(11, 128, 124);
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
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
        <h1>Inicio de Sesión - FCA</h1>
    </div>
    
    <div class="container">
        <?php
        session_start();
        
        // Mostrar mensaje de error si existe
        if (isset($_GET['error'])) {
            echo '<div class="error-message">'.htmlspecialchars($_GET['error']).'</div>';
        }
        
        // Mostrar mensaje de éxito si existe (por ejemplo, después de registro)
        if (isset($_GET['exito'])) {
            echo '<div class="success-message">¡Registro exitoso! Por favor inicia sesión.</div>';
        }
        ?>
        
        <!-- Cambiado para apuntar al nuevo archivo de validación dual -->
        <form action="validar_login_dual.php" method="POST">
            <div class="form-group">
                <label for="expediente">Número de Expediente (6 dígitos):</label>
                <input type="text" id="expediente" name="expediente" required 
                       maxlength="6" pattern="\d{6}" 
                       title="Ingrese su número de expediente de 6 dígitos">
                <div id="expedienteError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required>
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
            </div>
            
            <button type="submit">Iniciar Sesión</button>
            
            <div class="register-link">
                ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');
            const expedienteInput = document.getElementById('expediente');
            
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
        });
    </script>
</body>
</html>