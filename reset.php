<?php
session_start(); // MOVER AL PRINCIPIO, antes de cualquier HTML
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña - FCA UAQ</title>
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

        h2 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5rem;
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

        .warning-message {
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border: 1px solid #ffeaa7;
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
        }

        button:hover {
            background-color: rgb(9, 107, 104);
        }

        button:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: rgb(11, 128, 124);
            text-decoration: none;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        .password-requirements {
            background-color: #f8f9fa;
            border-left: 4px solid rgb(11, 128, 124);
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 0 4px 4px 0;
            font-size: 0.9rem;
        }

        .password-requirements h4 {
            margin-top: 0;
            color: rgb(11, 128, 124);
        }

        .password-requirements ul {
            margin: 0;
            padding-left: 20px;
        }

        .password-requirements li {
            margin-bottom: 5px;
        }

        .requirements-met {
            color: #28a745;
        }

        .requirements-not-met {
            color: #dc3545;
        }

        .match-status {
            font-size: 0.9rem;
            margin-top: 5px;
            padding: 3px 8px;
            border-radius: 3px;
            display: inline-block;
        }

        .match-success {
            background-color: #d4edda;
            color: #155724;
        }

        .match-error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .info-box {
            background-color: #e7f3fe;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 0 4px 4px 0;
        }

        .form-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .form-section:last-child {
            border-bottom: none;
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
        <h1>Restablecer Contraseña - FCA</h1>
    </div>
    
    <div class="container">
        <?php
        // Mostrar mensajes - YA NO necesitamos session_start() aquí
        if (isset($_GET['error'])) {
            echo '<div class="error-message">'.htmlspecialchars($_GET['error']).'</div>';
        }
        
        if (isset($_GET['success'])) {
            echo '<div class="success-message">'.htmlspecialchars($_GET['success']).'</div>';
        }
        
        if (isset($_GET['warning'])) {
            echo '<div class="warning-message">'.htmlspecialchars($_GET['warning']).'</div>';
        }
        ?>
        
        <form action="process_reset_password.php" method="POST" id="resetForm">
            <div class="form-section">
                <h2>Verificación de Expediente</h2>
                
                <div class="form-group">
                    <label for="expediente">Número de Expediente (6 dígitos):</label>
                    <input type="text" id="expediente" name="expediente" required 
                           maxlength="6" pattern="\d{6}" 
                           title="Ingrese su número de expediente de 6 dígitos"
                           placeholder="Ejemplo: 123456">
                    <div id="expedienteError" class="error"></div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_expediente">Confirmar Número de Expediente:</label>
                    <input type="text" id="confirm_expediente" name="confirm_expediente" required 
                           maxlength="6" pattern="\d{6}"
                           title="Confirme su número de expediente de 6 dígitos"
                           placeholder="Ingrese nuevamente su expediente">
                    <div id="expedienteMatch" class="match-status"></div>
                </div>
            </div>

            <div class="form-section">
                <h2>Nueva Contraseña</h2>
                
                <div class="password-requirements">
                    <h4>Requisitos de la contraseña:</h4>
                    <ul>
                        <li id="req-length" class="requirements-not-met">Mínimo 8 caracteres</li>
                        <li id="req-uppercase" class="requirements-not-met">Al menos una letra mayúscula</li>
                        <li id="req-lowercase" class="requirements-not-met">Al menos una letra minúscula</li>
                        <li id="req-number" class="requirements-not-met">Al menos un número</li>
                        <li id="req-match" class="requirements-not-met">Las contraseñas deben coincidir</li>
                    </ul>
                </div>
                
                <div class="form-group">
                    <label for="new_password">Nueva Contraseña:</label>
                    <div class="password-container">
                        <input type="password" id="new_password" name="new_password" required 
                               minlength="8" 
                               placeholder="Mínimo 8 caracteres con mayúsculas, minúsculas y números">
                        <i class="fas fa-eye toggle-password" id="toggleNewPassword"></i>
                    </div>
                    <div id="passwordStrength"></div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirmar Nueva Contraseña:</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" required 
                               minlength="8"
                               placeholder="Repita la nueva contraseña">
                        <i class="fas fa-eye toggle-password" id="toggleConfirmPassword"></i>
                    </div>
                    <div id="passwordMatch" class="match-status"></div>
                </div>
            </div>

            <button type="submit" id="submitBtn" disabled>Restablecer Contraseña</button>
        </form>
        
        <div class="back-link">
            <a href="login.php">← Volver al inicio de sesión</a>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Elementos del DOM
            const expedienteInput = document.getElementById('expediente');
            const confirmExpedienteInput = document.getElementById('confirm_expediente');
            const newPasswordInput = document.getElementById('new_password');
            const confirmPasswordInput = document.getElementById('confirm_password');
            const submitBtn = document.getElementById('submitBtn');
            const resetForm = document.getElementById('resetForm');
            
            // Elementos de requisitos
            const reqLength = document.getElementById('req-length');
            const reqUppercase = document.getElementById('req-uppercase');
            const reqLowercase = document.getElementById('req-lowercase');
            const reqNumber = document.getElementById('req-number');
            const reqMatch = document.getElementById('req-match');
            const passwordStrength = document.getElementById('passwordStrength');
            const expedienteMatch = document.getElementById('expedienteMatch');
            const passwordMatch = document.getElementById('passwordMatch');
            
            // Variables de validación
            let expedienteValid = false;
            let expedienteMatchValid = false;
            let passwordValid = false;
            let passwordMatchValid = false;
            
            // Función para validar expediente
            function validateExpediente(expediente) {
                return /^\d{6}$/.test(expediente);
            }
            
            // Función para validar fortaleza de contraseña
            function validatePasswordStrength(password) {
                const requirements = {
                    length: password.length >= 8,
                    uppercase: /[A-Z]/.test(password),
                    lowercase: /[a-z]/.test(password),
                    number: /\d/.test(password)
                };
                
                // Actualizar visualización de requisitos
                reqLength.className = requirements.length ? 'requirements-met' : 'requirements-not-met';
                reqUppercase.className = requirements.uppercase ? 'requirements-met' : 'requirements-not-met';
                reqLowercase.className = requirements.lowercase ? 'requirements-met' : 'requirements-not-met';
                reqNumber.className = requirements.number ? 'requirements-met' : 'requirements-not-met';
                
                // Calcular fortaleza
                let strength = 0;
                if (requirements.length) strength++;
                if (requirements.uppercase) strength++;
                if (requirements.lowercase) strength++;
                if (requirements.number) strength++;
                
                // Mostrar fortaleza
                let strengthText = '';
                let strengthColor = '';
                if (strength === 0) {
                    strengthText = 'Muy débil';
                    strengthColor = '#dc3545';
                } else if (strength <= 2) {
                    strengthText = 'Débil';
                    strengthColor = '#fd7e14';
                } else if (strength === 3) {
                    strengthText = 'Moderada';
                    strengthColor = '#ffc107';
                } else {
                    strengthText = 'Fuerte';
                    strengthColor = '#28a745';
                }
                
                passwordStrength.innerHTML = `<span style="color: ${strengthColor}; font-weight: bold;">Fortaleza: ${strengthText}</span>`;
                
                return requirements.length && requirements.uppercase && requirements.lowercase && requirements.number;
            }
            
            // Función para validar coincidencia de expedientes
            function validateExpedienteMatch() {
                const expediente = expedienteInput.value;
                const confirmExpediente = confirmExpedienteInput.value;
                
                if (expediente === '' || confirmExpediente === '') {
                    expedienteMatch.textContent = '';
                    expedienteMatch.className = 'match-status';
                    return false;
                }
                
                if (expediente === confirmExpediente) {
                    expedienteMatch.textContent = '✓ Expedientes coinciden';
                    expedienteMatch.className = 'match-status match-success';
                    return true;
                } else {
                    expedienteMatch.textContent = '✗ Los expedientes no coinciden';
                    expedienteMatch.className = 'match-status match-error';
                    return false;
                }
            }
            
            // Función para validar coincidencia de contraseñas
            function validatePasswordMatch() {
                const password = newPasswordInput.value;
                const confirmPassword = confirmPasswordInput.value;
                
                if (password === '' || confirmPassword === '') {
                    passwordMatch.textContent = '';
                    passwordMatch.className = 'match-status';
                    return false;
                }
                
                if (password === confirmPassword) {
                    passwordMatch.textContent = '✓ Contraseñas coinciden';
                    passwordMatch.className = 'match-status match-success';
                    reqMatch.className = 'requirements-met';
                    return true;
                } else {
                    passwordMatch.textContent = '✗ Las contraseñas no coinciden';
                    passwordMatch.className = 'match-status match-error';
                    reqMatch.className = 'requirements-not-met';
                    return false;
                }
            }
            
            // Función para habilitar/deshabilitar el botón de envío
            function updateSubmitButton() {
                const allValid = expedienteValid && expedienteMatchValid && passwordValid && passwordMatchValid;
                submitBtn.disabled = !allValid;
            }
            
            // Event listeners para expediente
            expedienteInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^\d]/g, '');
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
                
                expedienteValid = validateExpediente(this.value);
                expedienteMatchValid = validateExpedienteMatch();
                updateSubmitButton();
            });
            
            confirmExpedienteInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^\d]/g, '');
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
                
                expedienteMatchValid = validateExpedienteMatch();
                updateSubmitButton();
            });
            
            // Event listeners para contraseña
            newPasswordInput.addEventListener('input', function() {
                passwordValid = validatePasswordStrength(this.value);
                passwordMatchValid = validatePasswordMatch();
                updateSubmitButton();
            });
            
            confirmPasswordInput.addEventListener('input', function() {
                passwordMatchValid = validatePasswordMatch();
                updateSubmitButton();
            });
            
            // Toggle para mostrar/ocultar contraseñas
            const toggleNewPassword = document.getElementById('toggleNewPassword');
            const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
            
            toggleNewPassword.addEventListener('click', function() {
                const type = newPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                newPasswordInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            toggleConfirmPassword.addEventListener('click', function() {
                const type = confirmPasswordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                confirmPasswordInput.setAttribute('type', type);
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            // Validación del formulario antes de enviar
            resetForm.addEventListener('submit', function(e) {
                // Validación final antes de enviar
                expedienteValid = validateExpediente(expedienteInput.value);
                expedienteMatchValid = validateExpedienteMatch();
                passwordValid = validatePasswordStrength(newPasswordInput.value);
                passwordMatchValid = validatePasswordMatch();
                
                if (!expedienteValid) {
                    e.preventDefault();
                    alert('Por favor, ingrese un número de expediente válido de 6 dígitos.');
                    expedienteInput.focus();
                    return;
                }
                
                if (!expedienteMatchValid) {
                    e.preventDefault();
                    alert('Los números de expediente no coinciden. Por favor, verifique.');
                    confirmExpedienteInput.focus();
                    return;
                }
                
                if (!passwordValid) {
                    e.preventDefault();
                    alert('La contraseña no cumple con todos los requisitos de seguridad.');
                    newPasswordInput.focus();
                    return;
                }
                
                if (!passwordMatchValid) {
                    e.preventDefault();
                    alert('Las contraseñas no coinciden. Por favor, verifique.');
                    confirmPasswordInput.focus();
                    return;
                }
                
                // Confirmación final
                if (!confirm('¿Está seguro de que desea restablecer su contraseña? Esta acción actualizará su contraseña en el sistema.')) {
                    e.preventDefault();
                }
            });
            
            // Validación inicial
            validateExpedienteMatch();
            validatePasswordMatch();
        });
    </script>
</body>
</html>