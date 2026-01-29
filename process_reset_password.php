<?php
session_start();

// ============================================
// CONFIGURACIÓN DE BASE DE DATOS - MODIFICA ESTOS VALORES
// ============================================
$host = 'localhost';          // Servidor MySQL
$dbname = 'uaq_alumnos';       // Nombre de tu base de datos
$username = 'root';           // Usuario MySQL (root por defecto en XAMPP)
$password_db = 'AdminFca24.';            // Contraseña MySQL (vacía por defecto en XAMPP)
// ============================================

// Obtener datos del formulario
$expediente = $_POST['expediente'] ?? '';
$confirm_expediente = $_POST['confirm_expediente'] ?? '';
$new_password = $_POST['new_password'] ?? '';

// Validaciones básicas
if (empty($expediente) || empty($confirm_expediente) || empty($new_password)) {
    header('Location: reset_password.php?error=Todos los campos son requeridos');
    exit();
}

// Validar que los expedientes coincidan
if ($expediente !== $confirm_expediente) {
    header('Location: reset_password.php?error=Los números de expediente no coinciden');
    exit();
}

// Validar formato de expediente (6 dígitos)
if (!preg_match('/^\d{6}$/', $expediente)) {
    header('Location: reset_password.php?error=El número de expediente debe tener 6 dígitos');
    exit();
}

// Validar fortaleza de la contraseña
if (strlen($new_password) < 8) {
    header('Location: reset_password.php?error=La contraseña debe tener al menos 8 caracteres');
    exit();
}

if (!preg_match('/[A-Z]/', $new_password)) {
    header('Location: reset_password.php?error=La contraseña debe contener al menos una letra mayúscula');
    exit();
}

if (!preg_match('/[a-z]/', $new_password)) {
    header('Location: reset_password.php?error=La contraseña debe contener al menos una letra minúscula');
    exit();
}

if (!preg_match('/\d/', $new_password)) {
    header('Location: reset_password.php?error=La contraseña debe contener al menos un número');
    exit();
}

try {
    // Conexión a la base de datos
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password_db);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Verificar si el expediente existe en alguna de las tablas
    $stmt = $conn->prepare("SELECT expediente FROM alumnos WHERE expediente = :expediente 
                           UNION 
                           SELECT expediente FROM alumnos_respaldo WHERE expediente = :expediente2");
    $stmt->bindParam(':expediente', $expediente);
    $stmt->bindParam(':expediente2', $expediente);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        header('Location: reset_password.php?error=No se encontró una cuenta con ese número de expediente');
        exit();
    }
    
    // Verificar si el expediente existe en alumnos_respaldo
    $stmt = $conn->prepare("SELECT id FROM alumnos_respaldo WHERE expediente = :expediente");
    $stmt->bindParam(':expediente', $expediente);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Actualizar contraseña en alumnos_respaldo
        $stmt = $conn->prepare("UPDATE alumnos_respaldo SET clave = :password WHERE expediente = :expediente");
        $stmt->bindParam(':password', $new_password); // Texto plano
        $stmt->bindParam(':expediente', $expediente);
        $stmt->execute();
        
        $action = 'actualizada';
    } else {
        // El expediente no existe en alumnos_respaldo, verificar si existe en alumnos
        $stmt = $conn->prepare("SELECT id FROM alumnos WHERE expediente = :expediente");
        $stmt->bindParam(':expediente', $expediente);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            // Insertar registro en alumnos_respaldo con la nueva contraseña
            $stmt = $conn->prepare("INSERT INTO alumnos_respaldo 
                (expediente, apellidos, nombres, email, clave, carrera, semestre, nivel_ingles, fecha_registro)
                SELECT expediente, apellidos, nombres, email, :password, carrera, semestre, nivel_ingles, fecha_registro
                FROM alumnos 
                WHERE expediente = :expediente");
            $stmt->bindParam(':password', $new_password);
            $stmt->bindParam(':expediente', $expediente);
            $stmt->execute();
            
            $action = 'creada en el sistema de respaldo';
        } else {
            header('Location: reset_password.php?error=Error inesperado. Por favor contacte al administrador');
            exit();
        }
    }
    
    // Registrar el cambio de contraseña en un log (opcional - si la tabla existe)
    try {
        $stmt = $conn->prepare("INSERT INTO password_change_log (expediente, changed_at, source_table) 
                               VALUES (:expediente, NOW(), 'alumnos_respaldo')");
        $stmt->bindParam(':expediente', $expediente);
        $stmt->execute();
    } catch(Exception $e) {
        // Si la tabla no existe, continuar sin problema
        error_log("Nota: Tabla password_change_log no existe - " . $e->getMessage());
    }
    
    // Mostrar mensaje de éxito
    header('Location: login.php?success=Contraseña ' . $action . ' exitosamente. Ahora puede iniciar sesión con su nueva contraseña.');
    exit();
    
} catch(PDOException $e) {
    error_log("Error en process_reset_password.php: " . $e->getMessage());
    header('Location: reset_password.php?error=Error del sistema al procesar la solicitud: ' . htmlspecialchars($e->getMessage()));
    exit();
} catch(Exception $e) {
    error_log("Error en process_reset_password.php: " . $e->getMessage());
    header('Location: reset_password.php?error=Ocurrió un error inesperado');
    exit();
}
?>