<?php
session_start();
require_once 'database.php'; // Archivo de conexión a la base de datos

// Configuración
$usar_tabla_alternativa = true; // Cambiar a false para usar la tabla original

// Verificar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expediente = $_POST['expediente'] ?? '';
    $nueva_password = $_POST['nueva_password'] ?? '';
    $confirmar_password = $_POST['confirmar_password'] ?? '';
    $codigo = $_POST['codigo'] ?? '';
    
    // Validaciones básicas
    if (empty($expediente) || empty($nueva_password) || empty($confirmar_password) || empty($codigo)) {
        $error = "Todos los campos son obligatorios.";
    } elseif (!preg_match('/^[A-Z0-9]{6}$/i', $expediente)) {
        $error = "El expediente debe tener exactamente 6 caracteres alfanuméricos.";
    } elseif ($nueva_password !== $confirmar_password) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($nueva_password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif ($codigo !== $expediente) {
        $error = "El código de verificación debe ser igual al expediente.";
    } else {
        try {
            // Verificar que el expediente exista en la base de datos
            $stmt = $pdo->prepare("SELECT id, email, nombres, apellidos FROM alumnos WHERE expediente = ?");
            $stmt->execute([$expediente]);
            $usuario = $stmt->fetch();
            
            if ($usuario) {
                $alumno_id = $usuario['id'];
                $email = $usuario['email'];
                $nombre_completo = $usuario['nombres'] . ' ' . $usuario['apellidos'];
                
                if ($usar_tabla_alternativa) {
                    // ============================================
                    // OPCIÓN 1: Usar tabla alternativa (RECOMENDADO)
                    // ============================================
                    
                    // 1. Insertar en tabla alternativa
                    $stmt_alt = $pdo->prepare("
                        INSERT INTO alumnos_password_alternativa 
                        (alumno_id, expediente, password_texto_plano, cambiada_por) 
                        VALUES (?, ?, ?, ?)
                    ");
                    
                    if ($stmt_alt->execute([$alumno_id, $expediente, $nueva_password, 'restablecimiento'])) {
                        // 2. Opcional: También podemos actualizar la tabla original con un hash falso
                        // Para mantener compatibilidad con otros sistemas
                        //$hash_falso = 'contraseña_cambiada_via_alternativa_' . time();
                        //$stmt_update = $pdo->prepare("UPDATE alumnos SET password_hash = ? WHERE expediente = ?");
                        //$stmt_update->execute([$hash_falso, $expediente]);
                        
                        $mensaje = "Contraseña actualizada exitosamente en el sistema alternativo.";
                        $tipo_cambio = "alternativo";
                    } else {
                        $error = "Error al guardar en la tabla alternativa.";
                    }
                    
                } else {
                    // ============================================
                    // OPCIÓN 2: Actualizar tabla original (NO SEGURO)
                    // ============================================
                    $stmt = $pdo->prepare("UPDATE alumnos SET password_hash = ? WHERE expediente = ?");
                    
                    // Aquí está el problema: guardamos en texto plano
                    $password_texto_plano = $nueva_password;
                    
                    if ($stmt->execute([$password_texto_plano, $expediente])) {
                        $mensaje = "Contraseña actualizada exitosamente en la tabla original.";
                        $tipo_cambio = "original";
                    } else {
                        $error = "Error al actualizar la contraseña.";
                    }
                }
                
                // Si fue exitoso, registrar en log adicional
                if (isset($mensaje)) {
                    // Registrar el cambio en un archivo log (opcional)
                    $log_message = date('Y-m-d H:i:s') . " - Expediente: $expediente - Tipo: $tipo_cambio\n";
                    file_put_contents('password_changes.log', $log_message, FILE_APPEND);
                    
                    // Enviar email de notificación (opcional)
                    // $asunto = "Contraseña actualizada - Sistema de Alumnos";
                    // $mensaje_email = "Hola $nombre_completo,\n\n";
                    // $mensaje_email .= "Tu contraseña ha sido cambiada exitosamente.\n";
                    // $mensaje_email .= "Expediente: $expediente\n";
                    // $mensaje_email .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
                    // $mensaje_email .= "Tipo de cambio: $tipo_cambio\n\n";
                    // $mensaje_email .= "Si no realizaste este cambio, por favor contacta al administrador.\n";
                    // mail($email, $asunto, $mensaje_email);
                }
                
            } else {
                $error = "No se encontró ningún alumno con ese expediente.";
            }
        } catch (PDOException $e) {
            $error = "Error de base de datos: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f4f4f4; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
            padding: 20px;
        }
        .container { 
            max-width: 500px; 
            width: 100%;
            padding: 30px; 
            background: white; 
            border-radius: 10px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        h2 {
            text-align: center;
            color: #333;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        .form-group { 
            margin-bottom: 20px; 
        }
        label { 
            display: block; 
            margin-bottom: 8px; 
            font-weight: 600;
            color: #555;
        }
        input[type="text"], input[type="password"] {
            width: 100%; 
            padding: 12px 15px; 
            border: 2px solid #ddd; 
            border-radius: 6px;
            font-size: 16px;
            transition: border-color 0.3s;
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0,123,255,0.1);
        }
        button { 
            background: linear-gradient(to right, #007bff, #0056b3);
            color: white; 
            padding: 14px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 10px;
        }
        button:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,123,255,0.3);
        }
        .error { 
            color: #dc3545; 
            margin-bottom: 20px; 
            padding: 12px;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 6px;
            font-size: 14px;
        }
        .success { 
            color: #28a745; 
            margin-bottom: 20px; 
            padding: 12px;
            background-color: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 6px;
            font-size: 14px;
        }
        .info-box {
            background-color: #e7f3ff;
            border-left: 4px solid #007bff;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
            font-size: 14px;
        }
        .warning-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 4px;
            font-size: 14px;
        }
        .system-info {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 6px;
            font-size: 13px;
        }
        .system-info h4 {
            margin-top: 0;
            color: #495057;
            font-size: 14px;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            font-size: 14px;
        }
        .login-link a {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
        }
        .field-hint {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }
        .status-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 8px;
        }
        .status-active {
            background-color: #28a745;
        }
        .status-inactive {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>🔐 Restablecer Contraseña</h2>
        
        <div class="system-info">
            <h4>📊 Sistema Actual:</h4>
            <p>
                <span class="status-indicator <?php echo $usar_tabla_alternativa ? 'status-active' : 'status-inactive'; ?>"></span>
                <strong>Modo:</strong> <?php echo $usar_tabla_alternativa ? 'Tabla Alternativa' : 'Tabla Original'; ?>
            </p>
            <p><strong>Tabla destino:</strong> 
                <?php 
                if ($usar_tabla_alternativa) {
                    echo '<code>alumnos_password_alternativa</code>';
                } else {
                    echo '<code>alumnos</code> (password_hash)';
                }
                ?>
            </p>
            <p><small>Esta configuración evita modificar la tabla principal de alumnos.</small></p>
        </div>
        
        <div class="info-box">
            <h4>📋 Instrucciones:</h4>
            <ul>
                <li>Ingresa tu número de expediente (6 caracteres)</li>
                <li>El código de verificación debe ser el mismo expediente</li>
                <li>La nueva contraseña debe tener al menos 6 caracteres</li>
            </ul>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="error">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <?php if (isset($mensaje)): ?>
            <div class="success">✅ <?php echo htmlspecialchars($mensaje); ?></div>
            <div class="info-box">
                <strong>Información del cambio:</strong><br>
                Expediente: <strong><?php echo htmlspecialchars($expediente); ?></strong><br>
                Sistema: <strong><?php echo $tipo_cambio ?? 'alternativo'; ?></strong><br>
                Fecha: <?php echo date('d/m/Y H:i:s'); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="expediente">Número de Expediente:</label>
                <input type="text" id="expediente" name="expediente" required 
                       value="<?php echo isset($expediente) ? htmlspecialchars($expediente) : ''; ?>"
                       pattern="[A-Za-z0-9]{6}" 
                       title="6 caracteres alfanuméricos"
                       maxlength="6">
                <div class="field-hint">Ejemplo: A12345, B67890, etc.</div>
            </div>
            
            <div class="form-group">
                <label for="codigo">Código de Verificación:</label>
                <input type="text" id="codigo" name="codigo" required
                       pattern="[A-Za-z0-9]{6}"
                       title="Debe ser igual al expediente"
                       maxlength="6">
                <small>⚠️ Debe ser exactamente igual al expediente ingresado</small>
            </div>
            
            <div class="form-group">
                <label for="nueva_password">Nueva Contraseña:</label>
                <input type="password" id="nueva_password" name="nueva_password" required
                       minlength="6">
                <small>Mínimo 6 caracteres</small>
            </div>
            
            <div class="form-group">
                <label for="confirmar_password">Confirmar Contraseña:</label>
                <input type="password" id="confirmar_password" name="confirmar_password" required
                       minlength="6">
                <small>Vuelve a escribir la contraseña</small>
            </div>
            
            <button type="submit">🔄 Restablecer Contraseña</button>
        </form>
        
        <div class="login-link">
            ¿Recordaste tu contraseña? <a href="login.php">Iniciar sesión</a>
        </div>
        
        <div class="warning-box">
            <strong>📝 Notas importantes:</strong><br>
            1. Las contraseñas se guardan en la tabla <code>alumnos_password_alternativa</code><br>
            2. La tabla original <code>alumnos</code> mantiene su estructura intacta<br>
            3. Para el login, deberás modificar el sistema para consultar ambas tablas<br>
            4. Este es un sistema temporal para migración o pruebas
        </div>
    </div>

    <script>
        // Validación en tiempo real para expediente
        document.getElementById('expediente').addEventListener('input', function(e) {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
        
        // Validación en tiempo real para código
        document.getElementById('codigo').addEventListener('input', function(e) {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
        });
        
        // Validación de coincidencia de contraseñas
        const password = document.getElementById('nueva_password');
        const confirmPassword = document.getElementById('confirmar_password');
        
        function validatePasswords() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Las contraseñas no coinciden');
                confirmPassword.style.borderColor = '#dc3545';
            } else {
                confirmPassword.setCustomValidity('');
                confirmPassword.style.borderColor = '#28a745';
            }
        }
        
        password.addEventListener('change', validatePasswords);
        confirmPassword.addEventListener('keyup', validatePasswords);
        
        // Sugerir código igual al expediente
        document.getElementById('expediente').addEventListener('blur', function() {
            const expediente = this.value;
            const codigoInput = document.getElementById('codigo');
            if (expediente && !codigoInput.value) {
                codigoInput.value = expediente;
            }
        });
        
        // Mostrar/ocultar contraseña (opcional)
        function togglePasswordVisibility(fieldId) {
            const field = document.getElementById(fieldId);
            field.type = field.type === 'password' ? 'text' : 'password';
        }
    </script>
</body>
</html>