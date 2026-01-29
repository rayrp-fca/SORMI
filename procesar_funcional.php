<?php
require 'conexion.php';

// Validar que todos los campos requeridos están presentes
$required_fields = ['expediente', 'apellidos', 'nombres', 'email', 'password', 'carrera', 'semestre', 'ingles'];
foreach ($required_fields as $field) {
    if (empty($_POST[$field])) {
        header("Location: registro.php?error=Faltan campos obligatorios");
        exit();
    }
}

// Validar formato de expediente (6 dígitos exactos)
if (!preg_match('/^\d{6}$/', $_POST['expediente'])) {
    header("Location: registro.php?error=El expediente debe contener exactamente 6 dígitos numéricos");
    exit();
}

// Validar formato de email
if (!preg_match('/^[a-zA-Z0-9._-]+@alumnos\.uaq\.mx$/', $_POST['email'])) {
    header("Location: registro.php?error=El correo electrónico debe ser del dominio @alumnos.uaq.mx");
    exit();
}

// Validar contraseña (mínimo 8 caracteres)
if (strlen($_POST['password']) < 8) {
    header("Location: registro.php?error=La contraseña debe tener al menos 8 caracteres");
    exit();
}

// Validar semestre según carrera
$carrera = $_POST['carrera'];
$semestre = (int)$_POST['semestre'];
$max_semestres = 9; // Valor por defecto

if (strpos($carrera, "Actuaría") !== false || 
    strpos($carrera, "Gestión y Desarrollo") !== false || 
    strpos($carrera, "Negocios y Comercio Internacional") !== false) {
    $max_semestres = 8;
}

if ($semestre < 1 || $semestre > $max_semestres) {
    header("Location: registro.php?error=Semestre no válido para la carrera seleccionada");
    exit();
}

// Validar nivel de inglés según semestre
$nivel_ingles = (int)$_POST['ingles'];
if ($semestre <= 2 && $nivel_ingles == 0) {
    header("Location: registro.php?error=Para semestres 1 y 2 el nivel de inglés debe ser 0");
    exit();
} elseif ($semestre > 2 && ($nivel_ingles < 0 || $nivel_ingles > $max_semestres)) {
    header("Location: registro.php?error=Nivel de inglés no válido");
    exit();
}

// Verificar duplicados
try {
    // Verificar expediente duplicado
    $stmt = $conn->prepare("SELECT COUNT(*) FROM alumnos WHERE expediente = ?");
    $stmt->execute([$_POST['expediente']]);
    if ($stmt->fetchColumn() > 0) {
        header("Location: registro.php?error=El número de expediente ya está registrado");
        exit();
    }
    
    // Verificar email duplicado
    $stmt = $conn->prepare("SELECT COUNT(*) FROM alumnos WHERE email = ?");
    $stmt->execute([$_POST['email']]);
    if ($stmt->fetchColumn() > 0) {
        header("Location: registro.php?error=El correo electrónico ya está registrado");
        exit();
    }
    
    // Hash de la contraseña
    $password_hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Insertar nuevo registro
    $stmt = $conn->prepare("INSERT INTO alumnos (expediente, apellidos, nombres, email, password_hash, carrera, semestre, nivel_ingles) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $_POST['expediente'],
        $_POST['apellidos'],
        $_POST['nombres'],
        $_POST['email'],
        $password_hash,
        $carrera,
        $semestre,
        $nivel_ingles
    ]);
    
    header("Location: registro.php?exito=1");
    exit();
    
} catch(PDOException $e) {
    header("Location: registro.php?error=Error en la base de datos: " . urlencode($e->getMessage()));
    exit();
}
?>