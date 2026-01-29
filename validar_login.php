<?php
session_start();
require 'conexion.php';

// Validar que se enviaron los datos
if (empty($_POST['expediente'])) {
    header("Location: login.php?error=El número de expediente es requerido");
    exit();
}

if (empty($_POST['password'])) {
    header("Location: login.php?error=La contraseña es requerida");
    exit();
}

// Validar formato de expediente (6 dígitos exactos)
if (!preg_match('/^\d{6}$/', $_POST['expediente'])) {
    header("Location: login.php?error=El expediente debe contener exactamente 6 dígitos");
    exit();
}

$expediente = $_POST['expediente'];
$password = $_POST['password'];

try {
    // Buscar al usuario por su expediente en la tabla alumnos_respaldo
    $stmt = $conn->prepare("SELECT * FROM alumnos_respaldo WHERE expediente = ?");
    $stmt->execute([$expediente]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Verificar si el usuario existe
    if ($alumno) {
        // Verificar la contraseña según el tipo de campo
        $login_success = false;
        
        // Opción 1: Si el campo de contraseña es password_hash (hash bcrypt)
        if (isset($alumno['password_hash']) && password_verify($password, $alumno['password_hash'])) {
            $login_success = true;
        }
        // Opción 2: Si el campo se llama diferente (ej: password)
        elseif (isset($alumno['password']) && password_verify($password, $alumno['password'])) {
            $login_success = true;
        }
        // Opción 3: Si la contraseña está en texto plano (NO RECOMENDADO)
        elseif (isset($alumno['clave']) && $password === $alumno['clave']) {
            $login_success = true;
        }
        // Opción 4: Si el campo tiene otro nombre común
        elseif (isset($alumno['pass']) && password_verify($password, $alumno['pass'])) {
            $login_success = true;
        }
        // Opción 5: Verificación directa de texto plano para cualquier campo que pueda ser la contraseña
        else {
            // Buscar campos que podrían contener la contraseña
            $possible_password_fields = ['clave', 'password', 'pass', 'contrasena', 'pwd'];
            foreach ($possible_password_fields as $field) {
                if (isset($alumno[$field])) {
                    // Primero intentar verificar como hash
                    if (password_verify($password, $alumno[$field])) {
                        $login_success = true;
                        break;
                    }
                    // Si no funciona como hash, intentar como texto plano
                    elseif ($password === $alumno[$field]) {
                        $login_success = true;
                        break;
                    }
                }
            }
        }
        
        if ($login_success) {
            // Guardar datos del alumno en la sesión
            // Usar valores por defecto si algunos campos no existen
            $_SESSION['alumno_id'] = $alumno['id'] ?? $alumno['ID'] ?? $alumno['id_alumno'] ?? '';
            $_SESSION['expediente'] = $alumno['expediente'] ?? $alumno['no_expediente'] ?? '';
            $_SESSION['nombres'] = $alumno['nombres'] ?? $alumno['nombre'] ?? $alumno['Nombres'] ?? '';
            $_SESSION['apellidos'] = $alumno['apellidos'] ?? $alumno['apellido'] ?? $alumno['Apellidos'] ?? '';
            $_SESSION['email'] = $alumno['email'] ?? $alumno['correo'] ?? $alumno['Email'] ?? '';
            $_SESSION['carrera'] = $alumno['carrera'] ?? $alumno['Carrera'] ?? '';
            $_SESSION['semestre'] = $alumno['semestre'] ?? $alumno['Semestre'] ?? '';
            $_SESSION['nivel_ingles'] = $alumno['nivel_ingles'] ?? $alumno['nivel_ingles'] ?? $alumno['ingles'] ?? '';
            
            // Redirigir al actualizar semestre
            header("Location: perfil.php"); //actualizar_semestre.php
            exit();
        } else {
            header("Location: login.php?error=Número de expediente o contraseña incorrectos");
            exit();
        }
    } else {
        header("Location: login.php?error=Número de expediente o contraseña incorrectos");
        exit();
    }
} catch(PDOException $e) {
    // Para depuración, puedes mostrar el error
    // error_log("Error en login: " . $e->getMessage());
    header("Location: login.php?error=Error en la base de datos");
    exit();
}
?>