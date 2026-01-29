<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Alumnos - FCA UAQ</title>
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
            max-width: 800px;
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
        input[type="email"],
        input[type="password"],
        select {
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

        .error {
            color: #d9534f;
            font-size: 14px;
            margin-top: 5px;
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
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/sormi1.png" alt="Sormi" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>Registro de Alumnos - FCA</h1>
    </div>
    
    <div class="container">
        <?php
        if (isset($_GET['exito'])) {
            echo '<div class="success-message">¡Registro exitoso! Los datos han sido guardados correctamente.</div>';
            //echo '<script>setTimeout(function() { window.location.href = "login.php"; }, 3000);</script>';
            header("Location: login.php");
            exit;
        } elseif (isset($_GET['error'])) {
            echo '<div class="error-message">Error: '.htmlspecialchars($_GET['error']).'</div>';
        }
        ?>
        
        <form id="registroForm" action="procesar.php" method="POST">
            <div class="form-group">
                <label for="expediente">Número de Expediente (6 dígitos):</label>
                <input type="text" id="expediente" name="expediente" required 
                       maxlength="6" pattern="\d{6}" 
                       title="Debe contener exactamente 6 dígitos numéricos">
                <div id="expedienteError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="apellidos">Apellidos:</label>
                <input type="text" id="apellidos" name="apellidos" required>
            </div>
            
            <div class="form-group">
                <label for="nombres">Nombre(s):</label>
                <input type="text" id="nombres" name="nombres" required>
            </div>
            
            <div class="form-group">
                <label for="email">Correo Electrónico (@alumnos.uaq.mx):</label>
                <input type="email" id="email" name="email" required>
                <div id="emailError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <div class="password-container">
                    <input type="password" id="password" name="password" required>
                    <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                </div>
                <div id="passwordError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="carrera">Carrera:</label>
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
                <label for="semestre">Semestre:</label>
                <select id="semestre" name="semestre" required>
                    <option value="">Seleccione su semestre</option>
                    <!-- Las opciones se generarán dinámicamente con JavaScript -->
                </select>
                <div id="semestreError" class="error"></div>
            </div>
            
            <div class="form-group">
                <label for="ingles">Nivel de Inglés (A cursar el proximo semestre Julio-Diciembre 2025):</label>
                <select id="ingles" name="ingles" required disabled>
                    <option value="">Seleccione un nivel</option>
                </select>
            </div>
            
            <button type="submit">Registrar</button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const carreraSelect = document.getElementById('carrera');
            const semestreSelect = document.getElementById('semestre');
            const inglesSelect = document.getElementById('ingles');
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
                // Eliminar cualquier carácter que no sea número
                this.value = this.value.replace(/[^\d]/g, '');
                
                // Limitar a 6 dígitos
                if (this.value.length > 6) {
                    this.value = this.value.substring(0, 6);
                }
                
                // Mostrar error si no tiene 6 dígitos
                if (this.value.length !== 6 && this.value.length > 0) {
                    document.getElementById('expedienteError').textContent = 'El expediente debe tener exactamente 6 dígitos';
                } else {
                    document.getElementById('expedienteError').textContent = '';
                }
            });
            
            // Función para actualizar las opciones de semestre según la carrera
            function actualizarSemestres() {
                const carrera = carreraSelect.value;
                let maxSemestres = 9; // Valor por defecto
                
                // Carreras con 8 semestres
                const carreras8Semestres = [
                    "Licenciatura en Actuaría",
                    "Licenciatura en Gestión y Desarrollo de Empresas Sociales",
                    "Licenciatura en Negocios y Comercio Internacional"
                ];
                
                if (carreras8Semestres.includes(carrera)) {
                    maxSemestres = 8;
                }
                
                // Generar opciones de semestre
                let options = '<option value="">Seleccione su semestre</option>';
                for (let i = 1; i <= maxSemestres; i++) {
                    options += `<option value="${i}">Semestre ${i}</option>`;
                }
                
                semestreSelect.innerHTML = options;
                actualizarNivelIngles();
            }
            
            // Actualizar semestres cuando cambia la carrera
            carreraSelect.addEventListener('change', actualizarSemestres);
            
            // Actualizar nivel de inglés cuando cambia el semestre
            semestreSelect.addEventListener('change', actualizarNivelIngles);
            
            function actualizarNivelIngles() {
                const carrera = carreraSelect.value;
                let maxSemestres = 9;
                
                // Determinar el máximo de semestres para esta carrera
                const carreras8Semestres = [
                    "Licenciatura en Actuaría",
                    "Licenciatura en Gestión y Desarrollo de Empresas Sociales",
                    "Licenciatura en Negocios y Comercio Internacional"
                ];
                
                if (carreras8Semestres.includes(carrera)) {
                    maxSemestres = 8;
                }
                
                // Generar opciones de nivel de inglés (del 1 al máximo de semestres)
                let options = '<option value="">Seleccione un nivel</option>';
                for (let i = 1; i <= maxSemestres; i++) {
                    options += `<option value="${i}">Nivel ${i}</option>`;
                }
                
                inglesSelect.innerHTML = options;
                inglesSelect.disabled = false;
            }
            
            // Inicializar los semestres al cargar la página
            actualizarSemestres();
            
            // Validaciones al enviar el formulario
            document.getElementById('registroForm').addEventListener('submit', function(e) {
                let isValid = true;
                
                // Validar expediente (6 dígitos exactos)
                const expediente = expedienteInput.value;
                if (!/^\d{6}$/.test(expediente)) {
                    document.getElementById('expedienteError').textContent = 'El expediente debe tener exactamente 6 dígitos numéricos';
                    isValid = false;
                } else {
                    document.getElementById('expedienteError').textContent = '';
                }
                
                // Validar correo electrónico
                const email = document.getElementById('email').value;
                if (!email.endsWith('@alumnos.uaq.mx')) {
                    document.getElementById('emailError').textContent = 'El correo electrónico debe ser del dominio @alumnos.uaq.mx';
                    isValid = false;
                } else {
                    document.getElementById('emailError').textContent = '';
                }
                
                // Validar contraseña (mínimo 8 caracteres)
                const passwordValue = password.value;
                if (passwordValue.length < 8) {
                    document.getElementById('passwordError').textContent = 'La contraseña debe tener al menos 8 caracteres';
                    isValid = false;
                } else {
                    document.getElementById('passwordError').textContent = '';
                }
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
        });
    </script>
</body>
</html>