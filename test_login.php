<?php
session_start();
require 'conexion.php';

// Función para limpiar datos
function limpiar($data) {
    return htmlspecialchars(trim($data));
}

// Procesar login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $expediente = limpiar($_POST['expediente']);
    $password = $_POST['password'];
    
    try {
        $stmt = $conn->prepare("SELECT * FROM alumnos WHERE expediente = ?");
        $stmt->execute([$expediente]);
        $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($alumno) {
            if (password_verify($password, $alumno['password_hash'])) {
                $_SESSION['alumno_prueba'] = $alumno['id'];
                $login_success = true;
            } else {
                $login_error = "Contraseña incorrecta";
            }
        } else {
            $login_error = "Expediente no encontrado";
        }
    } catch(PDOException $e) {
        $login_error = "Error en la base de datos: " . $e->getMessage();
    }
}

// Procesar registro de prueba
$registro_error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_prueba'])) {
    $expediente_prueba = 'TEST' . rand(1000, 9999);
    $password_prueba = 'password123';
    $password_hash = password_hash($password_prueba, PASSWORD_DEFAULT);
    
    try {
        $stmt = $conn->prepare("INSERT INTO alumnos 
            (expediente, apellidos, nombres, email, password_hash, carrera, semestre, nivel_ingles) 
            VALUES (?, 'Prueba', 'Usuario', 'test@alumnos.uaq.mx', ?, 'Licenciatura en Administración', 1, 0)");
        $stmt->execute([$expediente_prueba, $password_hash]);
        
        $registro_success = true;
    } catch(PDOException $e) {
        $registro_error = "Error al registrar: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Login - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        .test-container {
            max-width: 1000px;
            margin: 0 auto;
            display: flex;
            gap: 20px;
        }
        .test-section {
            flex: 1;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #003366;
            border-bottom: 2px solid #003366;
            padding-bottom: 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background-color: #003366;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-top: 10px;
        }
        button:hover {
            background-color: #004080;
        }
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
        }
        .success {
            background-color: #dff0d8;
            color: #3c763d;
            border: 1px solid #d6e9c6;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #ebccd1;
        }
        .debug-info {
            background-color: #f0f0f0;
            padding: 15px;
            margin-top: 20px;
            border-radius: 5px;
            font-family: monospace;
            font-size: 12px;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #003366;
            color: white;
        }
        tr:nth-child(even) {
            background-color: #f2f2f2;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <!-- Sección de Registro de Prueba -->
        <div class="test-section">
            <h2>1. Crear Usuario de Prueba</h2>
            
            <?php if (isset($registro_success)): ?>
                <div class="message success">
                    <p><strong>¡Usuario de prueba creado!</strong></p>
                    <p>Expediente: <strong><?php echo $expediente_prueba; ?></strong></p>
                    <p>Contraseña: <strong>password123</strong></p>
                </div>
            <?php elseif (!empty($registro_error)): ?>
                <div class="message error"><?php echo $registro_error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <p>Este botón creará un usuario de prueba con:</p>
                <ul>
                    <li>Expediente aleatorio (TESTXXXX)</li>
                    <li>Contraseña: <strong>password123</strong></li>
                    <li>Datos básicos predefinidos</li>
                </ul>
                <button type="submit" name="registrar_prueba">Crear Usuario de Prueba</button>
            </form>
            
            <div class="debug-info">
                <h3>Datos de prueba que se registrarán:</h3>
                <pre>Expediente: TESTXXXX (aleatorio)
Contraseña: password123 (hash: <?php echo isset($password_hash) ? $password_hash : 'Se generará al registrar'; ?>)
Apellidos: Prueba
Nombres: Usuario
Email: test@alumnos.uaq.mx
Carrera: Licenciatura en Administración
Semestre: 1
Nivel Inglés: 0</pre>
            </div>
        </div>
        
        <!-- Sección de Prueba de Login -->
        <div class="test-section">
            <h2>2. Probar Login</h2>
            
            <?php if (isset($login_success)): ?>
                <div class="message success">
                    <p><strong>¡Login exitoso!</strong></p>
                    <p>Expediente: <strong><?php echo $expediente; ?></strong></p>
                    <p>ID de sesión: <strong><?php echo session_id(); ?></strong></p>
                </div>
            <?php elseif (!empty($login_error)): ?>
                <div class="message error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="expediente">Expediente:</label>
                    <input type="text" id="expediente" name="expediente" 
                           value="<?php echo isset($expediente_prueba) ? $expediente_prueba : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password" value="password123" required>
                </div>
                
                <button type="submit" name="login">Probar Login</button>
            </form>
            
            <div class="debug-info">
                <h3>Información de depuración:</h3>
                <?php if (isset($alumno)): ?>
                    <p><strong>Usuario encontrado en DB:</strong></p>
                    <pre><?php print_r($alumno); ?></pre>
                    <p><strong>Verificación de contraseña:</strong></p>
                    <pre>Contraseña ingresada: <?php echo $password; ?>
Hash almacenado: <?php echo $alumno['password_hash']; ?>
Resultado password_verify(): <?php echo password_verify($password, $alumno['password_hash']) ? 'true' : 'false'; ?></pre>
                <?php else: ?>
                    <p>No se ha intentado hacer login aún o hubo un error.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Sección de Visualización de Datos -->
    <div class="test-section" style="margin-top: 20px; width: 100%;">
        <h2>3. Usuarios Registrados en la Base de Datos</h2>
        
        <?php
        try {
            $stmt = $conn->query("SELECT expediente, LEFT(password_hash, 20) as hash_sample, 
                                 LENGTH(password_hash) as hash_length, semestre, nivel_ingles 
                                 FROM alumnos ORDER BY id DESC LIMIT 10");
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($usuarios) {
                echo '<table>';
                echo '<tr><th>Expediente</th><th>Hash (primeros 20 chars)</th><th>Longitud Hash</th><th>Semestre</th><th>Inglés</th></tr>';
                foreach ($usuarios as $usuario) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($usuario['expediente']) . '</td>';
                    echo '<td>' . htmlspecialchars($usuario['hash_sample']) . '...</td>';
                    echo '<td>' . $usuario['hash_length'] . '</td>';
                    echo '<td>' . $usuario['semestre'] . '</td>';
                    echo '<td>' . $usuario['nivel_ingles'] . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p>No hay usuarios registrados en la base de datos.</p>';
            }
        } catch(PDOException $e) {
            echo '<div class="message error">Error al leer la base de datos: ' . $e->getMessage() . '</div>';
        }
        ?>
        
        <div class="debug-info">
            <h3>Información importante:</h3>
            <ul>
                <li>El hash de contraseña debería comenzar con <code>$2y$10$</code> (indicando bcrypt)</li>
                <li>La longitud del hash debería ser de 60 caracteres</li>
                <li>Nunca deberías ver la contraseña en texto plano</li>
                <li>Los usuarios TESTXXXX son para pruebas y pueden eliminarse después</li>
            </ul>
        </div>
    </div>
</body>
</html>