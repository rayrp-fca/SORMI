<?php
session_start();

// Configuración de la base de datos
$host = 'localhost';
$dbname = 'uaq_alumnos';
$username = 'root';
$password = 'AdminFca24.';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Obtener datos del formulario
$expediente = $_POST['expediente'] ?? '';
$password_input = $_POST['password'] ?? '';

// Validar que el expediente sea numérico y de 6 dígitos
if (!preg_match('/^\d{6}$/', $expediente)) {
    header("Location: login_dual.php?error=Número de expediente inválido");
    exit();
}

// Buscar primero en la tabla principal 'alumnos'
$query = "SELECT * FROM alumnos WHERE expediente = :expediente";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':expediente', $expediente);
$stmt->execute();
$alumno = $stmt->fetch(PDO::FETCH_ASSOC);

$autenticado = false;
$tabla_origen = '';
$usuario_data = null;

if ($alumno) {
    // Buscar campo de contraseña en el registro (puede tener diferentes nombres)
    $password_field = encontrarCampoContrasena($alumno);
    
    if ($password_field && isset($alumno[$password_field])) {
        // Verificar contraseña
        if (verificarContrasena($password_input, $alumno[$password_field])) {
            $autenticado = true;
            $tabla_origen = 'alumnos';
            $usuario_data = $alumno;
        }
    }
}

// Si no se autenticó en 'alumnos', buscar en 'alumnos_password_alternativa'
if (!$autenticado) {
    // Primero obtener la estructura de la tabla alternativa
    $query = "SHOW COLUMNS FROM alumnos_password_alternativa";
    $stmt = $pdo->query($query);
    $columnas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Construir consulta dinámica
    $campos = [];
    foreach ($columnas as $col) {
        $campos[] = $col['Field'];
    }
    
    if (in_array('expediente', array_map('strtolower', $campos))) {
        // Buscar el campo expediente (puede tener diferentes casos)
        $campo_expediente = '';
        foreach ($campos as $campo) {
            if (strtolower($campo) === 'expediente') {
                $campo_expediente = $campo;
                break;
            }
        }
        
        $query = "SELECT * FROM alumnos_password_alternativa WHERE $campo_expediente = :expediente";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':expediente', $expediente);
        $stmt->execute();
        $alumno_alternativo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($alumno_alternativo) {
            // Buscar campo de contraseña en el registro alternativo
            $password_field = encontrarCampoContrasena($alumno_alternativo);
            
            if ($password_field && isset($alumno_alternativo[$password_field])) {
                // Verificar contraseña
                if (verificarContrasena($password_input, $alumno_alternativo[$password_field])) {
                    $autenticado = true;
                    $tabla_origen = 'alumnos_password_alternativa';
                    $usuario_data = $alumno_alternativo;
                }
            }
        }
    }
}

// Procesar autenticación exitosa
if ($autenticado && $usuario_data) {
    // Obtener campos del usuario (nombres pueden variar)
    $id = obtenerCampo($usuario_data, ['id', 'alumno_id', 'usuario_id', 'ID']);
    $nombre = obtenerCampo($usuario_data, ['nombre', 'name', 'Nombre', 'Name']);
    $apellidos = obtenerCampo($usuario_data, ['apellidos', 'apellido', 'lastname', 'apellido_paterno']);
    
    $_SESSION['usuario_id'] = $id;
    $_SESSION['expediente'] = $expediente;
    $_SESSION['nombre'] = $nombre;
    $_SESSION['apellidos'] = $apellidos;
    $_SESSION['tabla_origen'] = $tabla_origen;
    $_SESSION['usuario_data'] = $usuario_data; // Guardar todos los datos por si acaso
    
    // Redirigir al dashboard
    header("Location: perfil.php");
    exit();
} else {
    // Error de autenticación
    header("Location: login_dual.php?error=Usuario o contraseña incorrectos");
    exit();
}

// FUNCIONES AUXILIARES

/**
 * Busca el campo de contraseña en un array de datos
 */
function encontrarCampoContrasena($datos) {
    $posibles_nombres = [
        'password', 'Password', 'PASSWORD',
        'contrasena', 'contrasenia', 'contraseña', 'Contrasena', 'Contraseña',
        'pass', 'Pass', 'PASS',
        'clave', 'Clave', 'CLAVE',
        'pwd', 'Pwd', 'PWD'
    ];
    
    foreach ($posibles_nombres as $nombre) {
        if (isset($datos[$nombre])) {
            return $nombre;
        }
    }
    
    // También buscar por coincidencia parcial
    foreach (array_keys($datos) as $campo) {
        $campo_lower = strtolower($campo);
        if (strpos($campo_lower, 'pass') !== false || 
            strpos($campo_lower, 'contra') !== false ||
            strpos($campo_lower, 'pwd') !== false ||
            strpos($campo_lower, 'clave') !== false) {
            return $campo;
        }
    }
    
    return false;
}

/**
 * Verifica una contraseña, manejando tanto hash como texto plano
 */
function verificarContrasena($input, $hash_almacenado) {
    // Si es un hash de password_hash()
    if (password_verify($input, $hash_almacenado)) {
        return true;
    }
    
    // Si es texto plano
    if ($input === $hash_almacenado) {
        return true;
    }
    
    // Si el hash almacenado podría estar en otro formato (md5, sha1, etc.)
    if (md5($input) === $hash_almacenado) {
        return true;
    }
    
    if (sha1($input) === $hash_almacenado) {
        return true;
    }
    
    return false;
}

/**
 * Obtiene un campo del array usando posibles nombres alternativos
 */
function obtenerCampo($datos, $posibles_nombres) {
    foreach ($posibles_nombres as $nombre) {
        if (isset($datos[$nombre])) {
            return $datos[$nombre];
        }
    }
    return '';
}
?>