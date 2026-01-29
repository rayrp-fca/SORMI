<?php
// Iniciar sesión para validar CSRF - DEBE SER LO PRIMERO
session_start();

// Validar token CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header("Location: registrar.php?error=Token de seguridad inválido");
    exit();
}

require 'conexion.php';

// Configurar cabeceras de seguridad
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Sanitizar todos los inputs
$expediente = filter_input(INPUT_POST, 'expediente', FILTER_SANITIZE_NUMBER_INT);
$apellidos = filter_input(INPUT_POST, 'apellidos', FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW);
$nombres = filter_input(INPUT_POST, 'nombres', FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW);
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$password = $_POST['password']; // Contraseña en texto plano
$carrera = filter_input(INPUT_POST, 'carrera', FILTER_SANITIZE_STRING);
$semestre = filter_input(INPUT_POST, 'semestre', FILTER_VALIDATE_INT);
$ingles = filter_input(INPUT_POST, 'ingles', FILTER_VALIDATE_INT);

// Validar que todos los campos requeridos están presentes
$required_fields = [
    'expediente' => $expediente,
    'apellidos' => $apellidos,
    'nombres' => $nombres,
    'email' => $email,
    'password' => $password,
    'carrera' => $carrera,
    'semestre' => $semestre,
    'ingles' => $ingles
];

foreach ($required_fields as $field => $value) {
    if (empty($value) && $value !== 0) {
        header("Location: registrar.php?error=Faltan campos obligatorios");
        exit();
    }
}

// Validar formato de expediente (6 dígitos exactos)
if (!preg_match('/^\d{6}$/', $expediente)) {
    header("Location: registrar.php?error=El expediente debe contener exactamente 6 dígitos numéricos");
    exit();
}

// Validar formato de email institucional
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._-]+@alumnos\.uaq\.mx$/i', $email)) {
    header("Location: registrar.php?error=El correo electrónico debe ser del dominio @alumnos.uaq.mx");
    exit();
}

// Validar contraseña (mínimo 8 caracteres)
if (strlen($password) < 8) {
    header("Location: registrar.php?error=La contraseña debe tener al menos 8 caracteres");
    exit();
}

// Validar semestre según carrera
$max_semestres = 9; // Valor por defecto

$carreras8Semestres = [
    "Licenciatura en Actuaría",
    "Licenciatura en Gestión y Desarrollo de Empresas Sociales",
    "Licenciatura en Negocios y Comercio Internacional"
];

if (in_array($carrera, $carreras8Semestres)) {
    $max_semestres = 8;
}

if ($semestre < 1 || $semestre > $max_semestres) {
    header("Location: registrar.php?error=Semestre no válido para la carrera seleccionada");
    exit();
}

// Validar nivel de inglés según carrera - MODIFICADO
// Ahora TODOS los semestres pueden elegir cualquier nivel según su carrera
if ($ingles < 1 || $ingles > $max_semestres) {
    header("Location: registrar.php?error=Nivel de inglés no válido para tu carrera");
    exit();
}

// Verificar duplicados
try {
    // Verificar expediente duplicado en alumnos_respaldo
    $stmt = $conn->prepare("SELECT COUNT(*) FROM alumnos_respaldo WHERE expediente = ?");
    $stmt->execute([$expediente]);
    if ($stmt->fetchColumn() > 0) {
        header("Location: registrar.php?error=El número de expediente ya está registrado");
        exit();
    }
    
    // Verificar email duplicado en alumnos_respaldo
    $stmt = $conn->prepare("SELECT COUNT(*) FROM alumnos_respaldo WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetchColumn() > 0) {
        header("Location: registrar.php?error=El correo electrónico ya está registrado");
        exit();
    }
    
    // Insertar en la tabla alumnos_respaldo con campo 'clave' en texto plano
    $stmt = $conn->prepare("INSERT INTO alumnos_respaldo (expediente, apellidos, nombres, email, clave, carrera, semestre, nivel_ingles, fecha_registro) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    
    $stmt->execute([
        $expediente,
        $apellidos,
        $nombres,
        $email,
        $password, // Contraseña en texto plano en campo 'clave'
        $carrera,
        $semestre,
        $ingles
    ]);
    
    // Opcional: También insertar en la tabla principal alumnos si existe
    try {
        // Verificar si la tabla alumnos existe
        $stmt_check = $conn->query("SHOW TABLES LIKE 'alumnos'");
        if ($stmt_check->rowCount() > 0) {
            // Insertar en tabla alumnos con hash
            $stmt2 = $conn->prepare("INSERT INTO alumnos (expediente, apellidos, nombres, email, password_hash, carrera, semestre, nivel_ingles, fecha_registro) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $password_hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            
            $stmt2->execute([
                $expediente,
                $apellidos,
                $nombres,
                $email,
                $password_hash,
                $carrera,
                $semestre,
                $ingles
            ]);
        }
    } catch(PDOException $e2) {
        // Si falla la inserción en la tabla principal, solo registrar error
        error_log("Error al insertar en tabla alumnos: " . $e2->getMessage());
    }
    
    // Limpiar token CSRF después de uso exitoso
    unset($_SESSION['csrf_token']);
    
    // Redireccionar con éxito
    header("Location: registrar.php?exito=1");
    exit();
    
} catch(PDOException $e) {
    // Log del error con más detalles
    error_log("Error en registro alumnos_respaldo: " . $e->getMessage());
    error_log("Datos: expediente=$expediente, email=$email, carrera=$carrera, semestre=$semestre, ingles=$ingles");
    
    // Verificar si el error es por estructura de tabla
    if (strpos($e->getMessage(), 'Unknown column') !== false) {
        error_log("ERROR: La tabla alumnos_respaldo no tiene la estructura correcta");
        error_log("Asegúrate que existe el campo 'clave' VARCHAR(255)");
    }
    
    // Mensaje genérico al usuario
    header("Location: registrar.php?error=Ocurrió un error al procesar el registro. Por favor, intente nuevamente.");
    exit();
}

// Cerrar conexión
$conn = null;
?>