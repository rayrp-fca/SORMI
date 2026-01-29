<?php
// login_check.php - Ejemplo de cómo verificar contraseñas desde ambas tablas
function verificarPassword($expediente, $password_ingresada) {
    global $pdo;
    
    // Buscar en tabla alternativa primero
    $stmt_alt = $pdo->prepare("
        SELECT a.id, a.expediente, a.nombres, a.apellidos, 
               alt.password_texto_plano, alt.fecha_cambio
        FROM alumnos a
        INNER JOIN alumnos_password_alternativa alt ON a.id = alt.alumno_id
        WHERE a.expediente = ?
        ORDER BY alt.fecha_cambio DESC
        LIMIT 1
    ");
    
    $stmt_alt->execute([$expediente]);
    $resultado_alt = $stmt_alt->fetch();
    
    if ($resultado_alt) {
        // Verificar contra tabla alternativa (texto plano)
        if ($password_ingresada === $resultado_alt['password_texto_plano']) {
            return [
                'valido' => true,
                'usuario' => $resultado_alt,
                'fuente' => 'alternativa'
            ];
        }
    }
    
    // Si no está en tabla alternativa, buscar en tabla original
    $stmt_orig = $pdo->prepare("
        SELECT id, expediente, nombres, apellidos, password_hash 
        FROM alumnos 
        WHERE expediente = ?
    ");
    
    $stmt_orig->execute([$expediente]);
    $resultado_orig = $stmt_orig->fetch();
    
    if ($resultado_orig) {
        // Verificar contra tabla original
        // Nota: En este caso, password_hash contiene texto plano temporalmente
        if ($password_ingresada === $resultado_orig['password_hash']) {
            return [
                'valido' => true,
                'usuario' => $resultado_orig,
                'fuente' => 'original'
            ];
        }
    }
    
    return ['valido' => false];
}
?>