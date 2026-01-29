<?php
// Iniciar sesión para tokens CSRF - DEBE SER LO PRIMERO
session_start();

// Generar token CSRF si no existe
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Registro oficial de alumnos FCA UAQ">
    <meta name="robots" content="noindex, nofollow">
    <title>Registro de Alumnos - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            color: #333;
            min-height: 100vh;
        }

        .header {
            background-color: #fff;
            padding: 25px 0 15px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-bottom: 4px solid rgb(11, 128, 124);
        }

        .logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 40px;
            margin-bottom: 25px;
            flex-wrap: wrap;
            padding: 0 20px;
        }

        .logo-img {
            height: 90px;
            width: auto;
            max-width: 180px;
            object-fit: contain;
            filter: drop-shadow(2px 2px 4px rgba(0,0,0,0.1));
            transition: transform 0.3s ease;
        }

        .logo-img:hover {
            transform: scale(1.05);
        }

        .container {
            max-width: 850px;
            margin: 30px auto;
            padding: 35px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            position: relative;
            overflow: hidden;
        }

        .container:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, rgb(11, 128, 124), rgb(9, 107, 104));
        }

        h1 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 35px;
            font-size: 2.2rem;
            position: relative;
            padding-bottom: 15px;
        }

        h1:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: rgb(11, 128, 124);
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #444;
            font-size: 15px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        select {
            width: 100%;
            padding: 14px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
            transition: all 0.3s ease;
            background-color: #f9f9f9;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus,
        select:focus {
            outline: none;
            border-color: rgb(11, 128, 124);
            box-shadow: 0 0 0 3px rgba(11, 128, 124, 0.2);
            background-color: #fff;
        }

        .password-container {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-container input {
            padding-right: 50px;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            background: transparent;
            border: none;
            cursor: pointer;
            color: #666;
            padding: 8px;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            transition: all 0.3s ease;
            z-index: 2;
        }

        .toggle-password:hover {
            background-color: rgba(11, 128, 124, 0.1);
            color: rgb(11, 128, 124);
        }

        .toggle-password:active {
            transform: scale(0.95);
        }

        .toggle-password i {
            transition: transform 0.3s ease;
        }

        .toggle-password.active i {
            transform: scale(1.1);
        }

        .password-strength {
            margin-top: 8px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .strength-bar {
            height: 5px;
            flex-grow: 1;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background-color 0.3s ease;
            border-radius: 3px;
        }

        .error {
            color: #e74c3c;
            font-size: 14px;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
            display: none;
        }

        .error-message {
            background-color: #ffeaea;
            color: #c0392b;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 5px solid #e74c3c;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        .success-message {
            background-color: #e8f7ef;
            color: #27ae60;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 5px solid #2ecc71;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        button[type="submit"] {
            background: linear-gradient(135deg, rgb(11, 128, 124), rgb(9, 107, 104));
            color: white;
            border: none;
            padding: 18px 25px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            border-radius: 10px;
            display: block;
            width: 100%;
            margin-top: 30px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(11, 128, 124, 0.3);
            position: relative;
            overflow: hidden;
        }

        button[type="submit"]:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(11, 128, 124, 0.4);
            background: linear-gradient(135deg, rgb(13, 140, 136), rgb(11, 128, 124));
        }

        button[type="submit"]:active {
            transform: translateY(1px);
        }

        button[type="submit"]:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .footer {
            text-align: center;
            padding: 25px;
            color: #666;
            font-size: 14px;
            margin-top: 30px;
            border-top: 1px solid #eee;
        }

        .footer p {
            margin: 5px 0;
        }

        .required {
            color: #e74c3c;
            font-weight: bold;
        }

        .info-text {
            font-size: 13px;
            color: #7f8c8d;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .info-text i {
            font-size: 12px;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .logos {
                gap: 20px;
            }
            
            .logo-img {
                height: 70px;
                max-width: 140px;
            }
            
            .container {
                padding: 25px;
                margin: 20px 15px;
            }
            
            h1 {
                font-size: 1.8rem;
            }
        }

        @media (max-width: 480px) {
            .logos {
                flex-direction: column;
                gap: 15px;
            }
            
            .logo-img {
                height: 60px;
                max-width: 120px;
            }
            
            h1 {
                font-size: 1.5rem;
            }
            
            input, select, button {
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad Autónoma de Querétaro" class="logo-img">
            <img src="img/sormi1.png" alt="Sormi - Sistema de Orientación" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo Facultad de Contaduría y Administración" class="logo-img">
        </div>
        <h1>Registro de Alumnos - FCA UAQ</h1>
    </div>
    
    <div class="container">
        <?php
        if (isset($_GET['exito'])) {
            echo '<div class="success-message"><i class="fas fa-check-circle"></i> ¡Registro exitoso! Los datos han sido guardados correctamente. Redirigiendo al login...</div>';
            echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 3000);</script>';
        } elseif (isset($_GET['error'])) {
            echo '<div class="error-message"><i class="fas fa-exclamation-triangle"></i> Error: '.htmlspecialchars($_GET['error']).'</div>';
        }
        ?>
        
        <form id="registroForm" action="procesar.php" method="POST">
            <!-- Token CSRF para protección -->
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            
            <div class="form-group">
                <label for="expediente">Número de Expediente <span class="required">*</span></label>
                <input type="text" id="expediente" name="expediente" required 
                       maxlength="6" pattern="\d{6}" 
                       title="Debe contener exactamente 6 dígitos numéricos"
                       placeholder="123456">
                <div class="info-text"><i class="fas fa-info-circle"></i> Ingresa tu número de expediente de 6 dígitos</div>
                <div id="expedienteError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="apellidos">Apellidos <span class="required">*</span></label>
                <input type="text" id="apellidos" name="apellidos" required
                       placeholder="Pérez González">
            </div>
            
            <div class="form-group">
                <label for="nombres">Nombre(s) <span class="required">*</span></label>
                <input type="text" id="nombres" name="nombres" required
                       placeholder="Juan Carlos">
            </div>
            
            <div class="form-group">
                <label for="email">Correo Electrónico Institucional <span class="required">*</span></label>
                <input type="email" id="email" name="email" required
                       placeholder="usuario@alumnos.uaq.mx">
                <div class="info-text"><i class="fas fa-info-circle"></i> Debe ser tu correo institucional @alumnos.uaq.mx</div>
                <div id="emailError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña <span class="required">*</span></label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required
                           minlength="8" placeholder="Mínimo 8 caracteres">
                    <button type="button" class="toggle-password" id="togglePassword" 
                            aria-label="Mostrar contraseña">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <div class="password-strength">
                    <span>Fortaleza:</span>
                    <div class="strength-bar">
                        <div class="strength-fill" id="strengthFill"></div>
                    </div>
                    <span id="strengthText">Débil</span>
                </div>
                <div class="info-text"><i class="fas fa-info-circle"></i> La contraseña debe tener al menos 8 caracteres</div>
                <div id="passwordError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="carrera">Carrera <span class="required">*</span></label>
                <select id="carrera" name="carrera" required>
                    <option value="">Seleccione una carrera</option>
                    <option value="Licenciatura en Actuaría">Licenciatura en Actuaría</option>
                    <option value="Licenciatura en Administración">Licenciatura en Administración</option>
                    <option value="Licenciatura en Administración Financiera">Licenciatura en Administración Financiera</option>
                    <option value="Licenciatura en Contador Público">Licenciatura en Contador Público</option>
                    <option value="Licenciatura en Economía Empresarial">Licenciatura en Economía Empresarial</option>
                    <option value="Licenciatura en Gestión y Desarrollo de Empresas Sociales">Licenciatura en Gestión y Desarrollo de Empresas Sociales</option>
                    <option value="Licenciatura del Turismo Cultural y Natural">Licenciatura del Turismo Cultural y Natural</option>
                    <option value="Licenciatura en Negocios y Comercio Internacional">Licenciatura en Negocios y Comercio Internacional</option>
                    <option value="Licenciatura en Negocios Turísticos">Licenciatura en Negocios Turísticos</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="semestre">Semestre <span class="required">*</span></label>
                <select id="semestre" name="semestre" required>
                    <option value="">Seleccione su semestre</option>
                </select>
                <div id="semestreError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="ingles">Nivel de Inglés a cursar (Julio-Diciembre 2025) <span class="required">*</span></label>
                <select id="ingles" name="ingles" required disabled>
                    <option value="">Seleccione un nivel</option>
                </select>
                <div class="info-text"><i class="fas fa-info-circle"></i> Selecciona el nivel que cursarás en el próximo periodo</div>
            </div>
            
            <button type="submit" id="submitBtn">Registrar</button>
        </form>
        
        <div class="footer">
            <p>© <?php echo date('Y'); ?> Facultad de Contaduría y Administración - UAQ</p>
            <p>Sistema de Registro Oficial | Todos los derechos reservados</p>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const carreraSelect = document.getElementById('carrera');
            const semestreSelect = document.getElementById('semestre');
            const inglesSelect = document.getElementById('ingles');
            const togglePassword = document.getElementById('togglePassword');
            const password = document.getElementById('password');
            const expedienteInput = document.getElementById('expediente');
            const submitBtn = document.getElementById('submitBtn');
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            // Función para mostrar/ocultar contraseña con animación
            togglePassword.addEventListener('click', function() {
                const isPassword = password.getAttribute('type') === 'password';
                password.setAttribute('type', isPassword ? 'text' : 'password');
                
                const icon = this.querySelector('i');
                if (isPassword) {
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                    this.setAttribute('aria-label', 'Ocultar contraseña');
                    this.classList.add('active');
                } else {
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                    this.setAttribute('aria-label', 'Mostrar contraseña');
                    this.classList.remove('active');
                }
                
                // Enfocar el campo de contraseña
                password.focus();
            });
            
            // Función para calcular fortaleza de contraseña
            function checkPasswordStrength(password) {
                let score = 0;
                
                // Longitud
                if (password.length >= 8) score += 1;
                if (password.length >= 12) score += 1;
                
                // Complejidad
                if (/[A-Z]/.test(password)) score += 1;
                if (/[a-z]/.test(password)) score += 1;
                if (/[0-9]/.test(password)) score += 1;
                if (/[^A-Za-z0-9]/.test(password)) score += 1;
                
                // Determinar fortaleza
                let strength, color, width;
                
                if (score <= 2) {
                    strength = "Débil";
                    color = "#e74c3c";
                    width = "33%";
                } else if (score <= 4) {
                    strength = "Media";
                    color = "#f39c12";
                    width = "66%";
                } else {
                    strength = "Fuerte";
                    color = "#27ae60";
                    width = "100%";
                }
                
                // Actualizar visualización
                strengthFill.style.width = width;
                strengthFill.style.backgroundColor = color;
                strengthText.textContent = strength;
                strengthText.style.color = color;
            }
            
            // Event listener para fortaleza de contraseña
            password.addEventListener('input', function() {
                checkPasswordStrength(this.value);
            });
            
            // Validación en tiempo real para el expediente
            expedienteInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^\d]/g, '');
                
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
                
                const errorElement = document.getElementById('expedienteError');
                if (this.value.length !== 6 && this.value.length > 0) {
                    errorElement.innerHTML = '<i class="fas fa-exclamation-circle"></i> Debe tener exactamente 6 dígitos';
                    errorElement.style.display = 'flex';
                } else {
                    errorElement.style.display = 'none';
                }
            });
            
            // Función para actualizar semestres
            function actualizarSemestres() {
                const carrera = carreraSelect.value;
                let maxSemestres = 9;
                
                const carreras8Semestres = [
                    "Licenciatura en Actuaría",
                    "Licenciatura en Gestión y Desarrollo de Empresas Sociales",
                    "Licenciatura en Negocios y Comercio Internacional"
                ];
                
                if (carreras8Semestres.includes(carrera)) {
                    maxSemestres = 8;
                }
                
                let options = '<option value="">Seleccione su semestre</option>';
                for (let i = 1; i <= maxSemestres; i++) {
                    options += `<option value="${i}">Semestre ${i}</option>`;
                }
                
                semestreSelect.innerHTML = options;
                actualizarNivelIngles();
            }
            
            // Función para actualizar nivel de inglés - MODIFICADA
            // Ahora TODOS los semestres (incluyendo 1 y 2) pueden elegir cualquier nivel
            function actualizarNivelIngles() {
                const carrera = carreraSelect.value;
                const semestre = parseInt(semestreSelect.value);
                
                // Primero verificar si hay un semestre seleccionado
                if (!semestre || isNaN(semestre)) {
                    inglesSelect.innerHTML = '<option value="">Seleccione un nivel</option>';
                    inglesSelect.disabled = true;
                    return;
                }
                
                // Determinar máximo de semestres según carrera
                let maxSemestres = 9;
                const carreras8Semestres = [
                    "Licenciatura en Actuaría",
                    "Licenciatura en Gestión y Desarrollo de Empresas Sociales",
                    "Licenciatura en Negocios y Comercio Internacional"
                ];
                
                if (carreras8Semestres.includes(carrera)) {
                    maxSemestres = 8;
                }
                
                // Crear opciones desde 1 hasta maxSemestres
                let options = '<option value="">Seleccione un nivel</option>';
                for (let i = 1; i <= maxSemestres; i++) {
                    options += `<option value="${i}">Nivel ${i}</option>`;
                }
                
                inglesSelect.innerHTML = options;
                inglesSelect.disabled = false;
            }
            
            // Event listeners
            carreraSelect.addEventListener('change', function() {
                actualizarSemestres();
                if (semestreSelect.value) {
                    actualizarNivelIngles();
                }
            });
            
            semestreSelect.addEventListener('change', actualizarNivelIngles);
            
            // Inicializar
            actualizarSemestres();
            
            // Validación al enviar
            document.getElementById('registroForm').addEventListener('submit', function(e) {
                e.preventDefault();
                let isValid = true;
                
                // Reset errores
                document.querySelectorAll('.error').forEach(el => {
                    el.style.display = 'none';
                });
                
                // Validar expediente
                const expediente = expedienteInput.value;
                if (!/^\d{6}$/.test(expediente)) {
                    document.getElementById('expedienteError').innerHTML = '<i class="fas fa-exclamation-circle"></i> El expediente debe tener 6 dígitos';
                    document.getElementById('expedienteError').style.display = 'flex';
                    expedienteInput.focus();
                    isValid = false;
                }
                
                // Validar correo
                const email = document.getElementById('email').value;
                if (!email.endsWith('@alumnos.uaq.mx')) {
                    document.getElementById('emailError').innerHTML = '<i class="fas fa-exclamation-circle"></i> Debe usar correo institucional @alumnos.uaq.mx';
                    document.getElementById('emailError').style.display = 'flex';
                    document.getElementById('email').focus();
                    isValid = false;
                }
                
                // Validar contraseña
                if (password.value.length < 8) {
                    document.getElementById('passwordError').innerHTML = '<i class="fas fa-exclamation-circle"></i> Mínimo 8 caracteres';
                    document.getElementById('passwordError').style.display = 'flex';
                    password.focus();
                    isValid = false;
                }
                
                // Validar nivel de inglés seleccionado
                if (inglesSelect.disabled || inglesSelect.value === "") {
                    document.getElementById('semestreError').innerHTML = '<i class="fas fa-exclamation-circle"></i> Por favor seleccione un nivel de inglés';
                    document.getElementById('semestreError').style.display = 'flex';
                    inglesSelect.focus();
                    isValid = false;
                }
                
                if (!isValid) {
                    // Animación de shake para errores
                    const errors = document.querySelectorAll('.error[style*="display: flex"]');
                    errors.forEach(error => {
                        error.parentElement.style.animation = 'shake 0.5s';
                        setTimeout(() => {
                            error.parentElement.style.animation = '';
                        }, 500);
                    });
                    return false;
                }
                
                // Deshabilitar botón para evitar doble envío
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando registro...';
                
                // Enviar formulario
                this.submit();
                
                return true;
            });
            
            // Añadir estilo para animación shake
            const style = document.createElement('style');
            style.textContent = `
                @keyframes shake {
                    0%, 100% { transform: translateX(0); }
                    10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
                    20%, 40%, 60%, 80% { transform: translateX(5px); }
                }
            `;
            document.head.appendChild(style);
            
            // Inicializar fortaleza de contraseña
            checkPasswordStrength(password.value);
        });
    </script>
</body>
</html>