<?php
session_start();

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

// Obtener expediente y alumno_id del parámetro GET
$expediente = isset($_GET['expediente']) ? trim($_GET['expediente']) : '';
$alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : 0;

if (empty($expediente)) {
    die('Expediente no especificado');
}

// Función para obtener valor seguro de un array
function getSafeValue($array, $key, $default = 'N/A') {
    return isset($array[$key]) && $array[$key] !== '' ? $array[$key] : $default;
}

try {
    // Obtener información del alumno de la tabla alumnos_respaldo
    $stmt = $conn->prepare("
        SELECT 
            expediente,
            CONCAT(nombres, ' ', apellidos) as nombre_completo,
            email,
            carrera,
            semestre,
            grupo,
            grupo_taller,
            grupo_deportes,
            nivel_ingles
        FROM alumnos_respaldo 
        WHERE expediente = ?
    ");
    $stmt->execute([$expediente]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $from_respaldo = true; // Flag para saber de dónde viene la información
    
    if (!$alumno) {
        $from_respaldo = false;
        // Intentar buscar en la tabla alumnos también
        $stmt = $conn->prepare("
            SELECT 
                expediente,
                nombre_completo,
                correo as email,
                carrera,
                semestre,
                grupo,
                telefono
            FROM alumnos 
            WHERE expediente = ?
        ");
        $stmt->execute([$expediente]);
        $alumno = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$alumno) {
            die('Alumno no encontrado en el sistema');
        }
        
        // Para la tabla alumnos, intentar obtener grupos específicos de otra fuente si están disponibles
        // Primero intentar obtener de alumnos_respaldo por si acaso
        $stmt_respaldo = $conn->prepare("
            SELECT grupo, grupo_taller, grupo_deportes 
            FROM alumnos_respaldo 
            WHERE expediente = ?
        ");
        $stmt_respaldo->execute([$expediente]);
        $info_grupos = $stmt_respaldo->fetch(PDO::FETCH_ASSOC);
        
        if ($info_grupos) {
            $alumno['grupo'] = isset($info_grupos['grupo']) ? $info_grupos['grupo'] : $alumno['grupo'];
            $alumno['grupo_taller'] = $info_grupos['grupo_taller'];
            $alumno['grupo_deportes'] = $info_grupos['grupo_deportes'];
        } else {
            // Si no hay en respaldo, buscar en horarios seleccionados para inferir grupos
            $alumno['grupo_taller'] = null;
            $alumno['grupo_deportes'] = null;
        }
    }
    
    // Obtener información más detallada de los horarios seleccionados
    $stmt = $conn->prepare("
        SELECT 
            ah.*,
            h.*
        FROM alumno_horario ah
        INNER JOIN horarios h ON ah.horario_id = h.id
        WHERE ah.alumno_id = ?
        ORDER BY h.tipo, h.dias, h.hora_inicio
    ");
    $stmt->execute([$alumno_id]);
    $horarios_seleccionados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Si no hay horarios con alumno_id, intentar buscar por expediente
    if (empty($horarios_seleccionados) && !empty($expediente)) {
        // Primero obtener el alumno_id de la tabla alumnos
        $stmt = $conn->prepare("SELECT id FROM alumnos WHERE expediente = ?");
        $stmt->execute([$expediente]);
        $alumno_from_table = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($alumno_from_table && !empty($alumno_from_table['id'])) {
            $stmt = $conn->prepare("
                SELECT 
                    ah.*,
                    h.*
                FROM alumno_horario ah
                INNER JOIN horarios h ON ah.horario_id = h.id
                WHERE ah.alumno_id = ?
                ORDER BY h.tipo, h.dias, h.hora_inicio
            ");
            $stmt->execute([$alumno_from_table['id']]);
            $horarios_seleccionados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
    
    // Si aún no tenemos grupos específicos y tenemos horarios seleccionados,
    // podemos inferir los grupos de los horarios
    if (!empty($horarios_seleccionados)) {
        $grupos_ingles = [];
        $grupos_taller = [];
        $grupos_deportes = [];
        
        foreach ($horarios_seleccionados as $horario) {
            $tipo = getSafeValue($horario, 'tipo');
            $grupo = getSafeValue($horario, 'grupo');
            
            if ($tipo === 'ingles' && $grupo !== 'N/A') {
                $grupos_ingles[$grupo] = true;
            } elseif ($tipo === 'taller' && $grupo !== 'N/A') {
                $grupos_taller[$grupo] = true;
            } elseif ($tipo === 'deporte' && $grupo !== 'N/A') {
                $grupos_deportes[$grupo] = true;
            }
        }
        
        // Si no tenemos grupo de inglés del alumno, usar el más común de los horarios
        if ((empty($alumno['grupo']) || $alumno['grupo'] === 'N/A') && !empty($grupos_ingles)) {
            $alumno['grupo'] = array_key_first($grupos_ingles);
            $grupo_inferido['ingles'] = true;
        }
        
        // Tomar el primer grupo encontrado de cada tipo para taller y deportes
        if ((!isset($alumno['grupo_taller']) || $alumno['grupo_taller'] === null || $alumno['grupo_taller'] === 'N/A') && !empty($grupos_taller)) {
            $alumno['grupo_taller'] = array_key_first($grupos_taller);
            $grupo_inferido['taller'] = true;
        }
        
        if ((!isset($alumno['grupo_deportes']) || $alumno['grupo_deportes'] === null || $alumno['grupo_deportes'] === 'N/A') && !empty($grupos_deportes)) {
            $alumno['grupo_deportes'] = array_key_first($grupos_deportes);
            $grupo_inferido['deporte'] = true;
        }
    }
    
    // Obtener los últimos 10 movimientos de la bitácora
    $stmt = $conn->prepare("
        SELECT * FROM bitacora_alumnos 
        WHERE expediente = ? 
        ORDER BY fecha_registro DESC 
        LIMIT 10
    ");
    $stmt->execute([$expediente]);
    $movimientos_bitacora = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Para cada movimiento con horario_id, obtener información del horario
    foreach ($movimientos_bitacora as &$movimiento) {
        // Inicializar arrays
        $movimiento['horarios_relacionados'] = [];
        $movimiento['horario_principal'] = null;
        $movimiento['horario_anterior'] = null;
        $movimiento['horario_nuevo'] = null;
        
        // Obtener información del horario_id principal si existe
        if (!empty($movimiento['horario_id'])) {
            $stmt_horario = $conn->prepare("
                SELECT id, nombre, tipo, grupo, maestro, dias, 
                       hora_inicio, hora_fin, salon 
                FROM horarios 
                WHERE id = ?
            ");
            $stmt_horario->execute([$movimiento['horario_id']]);
            $movimiento['horario_principal'] = $stmt_horario->fetch(PDO::FETCH_ASSOC);
            
            if ($movimiento['horario_principal']) {
                $movimiento['horarios_relacionados'][$movimiento['horario_id']] = $movimiento['horario_principal'];
            }
        }
        
        // Extraer IDs de horarios de los detalles con mejor detección
        $patrones = [
            '/horario ID (\d+)/i',
            '/ID (\d+)/i',
            '/horario (\d+)/i',
            '/horario: (\d+)/i',
            '/cambio.*?(\d+).*?(\d+)/i',
            '/de.*?(\d+).*?a.*?(\d+)/i',
            '/cambi[oó] de.*?(\d+).*?(\d+)/i'
        ];
        
        $ids_encontrados = [];
        
        foreach ($patrones as $patron) {
            if (preg_match_all($patron, $movimiento['detalles'], $matches)) {
                foreach ($matches[1] as $horario_id) {
                    if (is_numeric($horario_id) && !in_array($horario_id, $ids_encontrados)) {
                        $ids_encontrados[] = $horario_id;
                    }
                }
                
                // Para patrones que buscan dos números
                if (isset($matches[2])) {
                    foreach ($matches[2] as $horario_id) {
                        if (is_numeric($horario_id) && !in_array($horario_id, $ids_encontrados)) {
                            $ids_encontrados[] = $horario_id;
                        }
                    }
                }
            }
        }
        
        // También buscar números que puedan ser IDs
        if (preg_match_all('/\b(\d{2,})\b/', $movimiento['detalles'], $numeros)) {
            foreach ($numeros[1] as $numero) {
                if (is_numeric($numero) && !in_array($numero, $ids_encontrados) && $numero > 10 && $numero < 10000) {
                    $ids_encontrados[] = $numero;
                }
            }
        }
        
        // Obtener información de los horarios encontrados
        foreach ($ids_encontrados as $horario_id) {
            // Evitar duplicados
            if (isset($movimiento['horarios_relacionados'][$horario_id])) {
                continue;
            }
            
            $stmt_horario = $conn->prepare("SELECT id, nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
            $stmt_horario->execute([$horario_id]);
            $horario_info = $stmt_horario->fetch(PDO::FETCH_ASSOC);
            if ($horario_info) {
                $movimiento['horarios_relacionados'][$horario_id] = $horario_info;
            }
        }
        
        // Determinar qué horarios son anteriores y cuáles nuevos basado en el contexto
        $es_cambio = (stripos($movimiento['accion'], 'cambio') !== false || stripos($movimiento['detalles'], 'cambio') !== false);
        
        if ($es_cambio && count($movimiento['horarios_relacionados']) >= 2) {
            $ids = array_keys($movimiento['horarios_relacionados']);
            
            // Intentar determinar orden basado en patrones específicos
            $anterior_id = null;
            $nuevo_id = null;
            
            // Patrón "de X a Y" - IMPORTANTE: X es el ANTERIOR, Y es el NUEVO
            if (preg_match('/de.*?(\d+).*?a.*?(\d+)/i', $movimiento['detalles'], $match)) {
                $anterior_id = $match[1];  // Primer número después de "de"
                $nuevo_id = $match[2];     // Segundo número después de "a"
            }
            // Patrón "cambió de X por Y" - X es ANTERIOR, Y es NUEVO
            elseif (preg_match('/cambi[oó] de.*?(\d+).*?por.*?(\d+)/i', $movimiento['detalles'], $match)) {
                $anterior_id = $match[1];  // Primer número después de "de"
                $nuevo_id = $match[2];     // Segundo número después de "por"
            }
            // Patrón general de cambio con dos números
            elseif (preg_match('/cambio.*?(\d+).*?(\d+)/i', $movimiento['detalles'], $match)) {
                // En este caso, asumimos que el orden en el texto es correcto
                // Primer número mencionado es probablemente el anterior
                $anterior_id = $match[1];
                $nuevo_id = $match[2];
            }
            
            // DEBUG: Mostrar qué IDs se encontraron
            $movimiento['debug_ids'] = [
                'encontrados' => $ids,
                'anterior_id' => $anterior_id,
                'nuevo_id' => $nuevo_id,
                'detalles' => $movimiento['detalles']
            ];
            
            // Si encontramos IDs específicos en los patrones
            if ($anterior_id && $nuevo_id && 
                isset($movimiento['horarios_relacionados'][$anterior_id]) && 
                isset($movimiento['horarios_relacionados'][$nuevo_id])) {
                
                $movimiento['horario_anterior'] = $movimiento['horarios_relacionados'][$anterior_id];
                $movimiento['horario_nuevo'] = $movimiento['horarios_relacionados'][$nuevo_id];
                
                // Para un cambio, el horario principal debería ser el NUEVO
                if (!$movimiento['horario_principal'] || 
                    $movimiento['horario_principal']['id'] == $anterior_id) {
                    $movimiento['horario_principal'] = $movimiento['horario_nuevo'];
                }
            } 
            // Si no, usar lógica por defecto
            elseif (count($ids) >= 2) {
                // Para cambio, intentar determinar basado en el orden en el texto
                // Buscar el orden en que aparecen los números en el texto
                $texto = $movimiento['detalles'];
                $posiciones = [];
                
                foreach ($ids as $id) {
                    $pos = strpos($texto, (string)$id);
                    if ($pos !== false) {
                        $posiciones[$id] = $pos;
                    }
                }
                
                // Ordenar por posición en el texto
                asort($posiciones);
                $ids_ordenados = array_keys($posiciones);
                
                if (count($ids_ordenados) >= 2) {
                    // El que aparece primero en el texto es probablemente el ANTERIOR
                    // El que aparece después es el NUEVO
                    $movimiento['horario_anterior'] = $movimiento['horarios_relacionados'][$ids_ordenados[0]];
                    $movimiento['horario_nuevo'] = $movimiento['horarios_relacionados'][$ids_ordenados[1]];
                    
                    // El horario principal debería ser el NUEVO
                    $movimiento['horario_principal'] = $movimiento['horario_nuevo'];
                } else {
                    // Fallback: asumir que el ID más bajo es el anterior
                    sort($ids);
                    $movimiento['horario_anterior'] = $movimiento['horarios_relacionados'][$ids[0]];
                    $movimiento['horario_nuevo'] = $movimiento['horarios_relacionados'][$ids[1]];
                    $movimiento['horario_principal'] = $movimiento['horario_nuevo'];
                }
            }
            
            // Si después de todo esto no tenemos horario principal, usar el nuevo
            if (!$movimiento['horario_principal'] && $movimiento['horario_nuevo']) {
                $movimiento['horario_principal'] = $movimiento['horario_nuevo'];
            }
        }
        
        // Si no es un cambio pero hay horarios relacionados, determinar cuál mostrar como principal
        if (!$es_cambio && !empty($movimiento['horarios_relacionados']) && !$movimiento['horario_principal']) {
            $ids = array_keys($movimiento['horarios_relacionados']);
            // Para acciones que no son cambio, mostrar el primer horario encontrado como principal
            $movimiento['horario_principal'] = reset($movimiento['horarios_relacionados']);
        }
    }
    
} catch(PDOException $e) {
    die("Error al obtener datos: " . $e->getMessage());
}

// Función para traducir tipo
function traducirTipo($tipo) {
    $traducciones = [
        'ingles' => 'Inglés',
        'taller' => 'Taller',
        'deporte' => 'Deporte'
    ];
    return isset($tipo) ? ($traducciones[$tipo] ?? ucfirst($tipo)) : 'N/A';
}

// Función para traducir nivel de inglés
function traducirNivelIngles($nivel) {
    $niveles = [
        1 => 'Básico',
        2 => 'Intermedio',
        3 => 'Avanzado'
    ];
    return isset($nivel) ? ($niveles[$nivel] ?? "Nivel $nivel") : 'No especificado';
}

// Función para formatear hora
function formatearHora($hora) {
    if (empty($hora)) return 'N/A';
    return date('H:i', strtotime($hora));
}

// Obtener información del grupo basada en el tipo de horario
function obtenerGrupoPorTipo($alumno, $tipo) {
    if (empty($alumno)) return 'N/A';
    
    switch ($tipo) {
        case 'ingles':
            return getSafeValue($alumno, 'grupo', 'N/A');
        case 'taller':
            return getSafeValue($alumno, 'grupo_taller', 'N/A');
        case 'deporte':
            return getSafeValue($alumno, 'grupo_deportes', 'N/A');
        default:
            return getSafeValue($alumno, 'grupo', 'N/A');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Alumno - <?php echo htmlspecialchars(getSafeValue($alumno, 'nombre_completo')); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos para impresión */
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body {
                margin: 0;
                padding: 0;
                font-size: 12px;
            }
            .container {
                width: 100%;
                margin: 0;
                padding: 10px;
                box-shadow: none;
            }
            .header {
                margin-bottom: 10px;
            }
            table {
                page-break-inside: auto;
            }
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            .page-break {
                page-break-before: always;
            }
        }
        
        @media screen {
            .print-only {
                display: none;
            }
        }
        
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f4f4f4;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #067a83;
            padding-bottom: 15px;
        }
        
        .logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 40px;
            margin-bottom: 20px;
        }
        
        .logo-img {
            height: 80px;
            object-fit: contain;
        }
        
        h1 {
            color: #067a83;
            font-size: 24px;
            margin: 10px 0;
        }
        
        h2 {
            color: #333;
            font-size: 20px;
            margin: 20px 0 10px 0;
            padding-bottom: 5px;
            border-bottom: 1px solid #eee;
        }
        
        h3 {
            color: #555;
            font-size: 16px;
            margin: 15px 0 5px 0;
        }
        
        .info-alumno {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            margin: 8px 0;
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 180px;
            color: #067a83;
        }
        
        .info-value {
            font-weight: normal;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 14px;
        }
        
        th {
            background-color: #067a83;
            color: white;
            padding: 10px;
            text-align: left;
            border: 1px solid #05696d;
        }
        
        td {
            padding: 8px 10px;
            border: 1px solid #ddd;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        .tipo-horario {
            background-color: #e9ecef;
            padding: 8px 15px;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
            display: inline-block;
        }
        
        .no-data {
            text-align: center;
            padding: 20px;
            color: #666;
            font-style: italic;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin: 10px 0;
        }
        
        .resumen {
            margin: 15px 0;
            padding: 15px;
            background-color: #e8f4f8;
            border-radius: 8px;
            border: 1px solid #b6e0ea;
        }
        
        .resumen-item {
            margin: 8px 0;
            padding: 5px 0;
        }
        
        .tipo-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .tipo-ingles {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .tipo-taller {
            background-color: #d4edda;
            color: #155724;
        }
        
        .tipo-deporte {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .movimiento-detalle {
            margin: 10px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #067a83;
        }
        
        .horario-comparacion {
            display: flex;
            justify-content: space-between;
            margin: 15px 0;
        }
        
        .horario-anterior, .horario-nuevo {
            flex: 1;
            padding: 15px;
            border-radius: 8px;
        }
        
        .horario-anterior {
            background-color: #ffe6e6;
            border: 1px solid #ffcccc;
            margin-right: 10px;
        }
        
        .horario-nuevo {
            background-color: #e6ffe6;
            border: 1px solid #ccffcc;
            margin-left: 10px;
        }
        
        .comparacion-label {
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
            font-size: 14px;
        }
        
        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 20px;
            font-weight: 500;
            text-align: center;
            white-space: nowrap;
            vertical-align: middle;
            border: 1px solid transparent;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }
        
        .btn-primary {
            color: #fff;
            background-color: #067a83;
            border-color: #067a83;
        }
        
        .btn-primary:hover {
            background-color: #05696d;
            border-color: #05696d;
        }
        
        .btn-secondary {
            color: #fff;
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
            border-color: #5a6268;
        }
        
        .btn-success {
            color: #fff;
            background-color: #28a745;
            border-color: #28a745;
        }
        
        .btn-success:hover {
            background-color: #218838;
            border-color: #218838;
        }
        
        .fecha-generacion {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: #666;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        
        .info-horario {
            margin: 5px 0;
            font-size: 13px;
        }
        
        .cupo-info {
            font-size: 11px;
            color: #666;
            margin-top: 2px;
        }
        
        .detalles-text {
            background-color: #fff;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
            margin: 10px 0;
            font-size: 13px;
        }
        
        .grupos-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin: 15px 0;
        }
        
        .grupo-card {
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        
        .grupo-label {
            font-weight: bold;
            color: #067a83;
            margin-bottom: 5px;
        }
        
        .grupo-value {
            font-size: 14px;
        }
        
        .grupo-source-info {
            font-size: 11px;
            color: #666;
            margin-top: 3px;
            font-style: italic;
        }
        
        .orden-info {
            font-size: 12px;
            color: #666;
            margin: 5px 0;
            font-style: italic;
        }
        
        .horario-principal {
            background-color: #f0f8ff;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #cce5ff;
            margin: 10px 0;
        }
        
        .debug-info {
            font-size: 10px;
            color: #999;
            background-color: #f5f5f5;
            padding: 5px;
            border-radius: 3px;
            margin-top: 5px;
            font-family: monospace;
            display: none; /* Ocultar en producción */
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Controles para imprimir y volver -->
        <div class="controls no-print">
            <a href="bitacora_alumnos.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Volver a Bitácora
            </a>
            <button onclick="window.print()" class="btn btn-success">
                <i class="fas fa-print"></i> Imprimir Reporte
            </button>
            <button onclick="descargarPDF()" class="btn btn-primary">
                <i class="fas fa-download"></i> Descargar como PDF
            </button>
        </div>
        
        <div class="header">
            <div class="logos">
                <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
                <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
            </div>
            <h1>Universidad Autónoma de Querétaro</h1>
            <h2>Facultad de Contaduría y Administración</h2>
            <h3>Reporte Completo de Alumno</h3>
        </div>
        
        <!-- Información del alumno -->
        <div class="info-alumno">
            <h2>Información del Alumno</h2>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Expediente:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'expediente')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nombre Completo:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'nombre_completo')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Carrera:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'carrera')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Semestre:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'semestre')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Correo Electrónico:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'email')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Nivel de Inglés:</span>
                    <span class="info-value"><?php echo traducirNivelIngles(getSafeValue($alumno, 'nivel_ingles')); ?></span>
                </div>
            </div>
            
            <!-- Grupos asignados -->
            <h3 style="margin-top: 20px;">Grupos Asignados</h3>
            <div class="grupos-container">
                <div class="grupo-card">
                    <div class="grupo-label">Grupo (Inglés):</div>
                    <div class="grupo-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'grupo')); ?></div>
                    <?php if (isset($grupo_inferido['ingles']) && $grupo_inferido['ingles']): ?>
                    <div class="grupo-source-info">Inferido de horarios seleccionados</div>
                    <?php endif; ?>
                </div>
                <div class="grupo-card">
                    <div class="grupo-label">Grupo de Taller:</div>
                    <div class="grupo-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'grupo_taller')); ?></div>
                    <?php if (isset($grupo_inferido['taller']) && $grupo_inferido['taller']): ?>
                    <div class="grupo-source-info">Inferido de horarios seleccionados</div>
                    <?php endif; ?>
                </div>
                <div class="grupo-card">
                    <div class="grupo-label">Grupo de Deportes:</div>
                    <div class="grupo-value"><?php echo htmlspecialchars(getSafeValue($alumno, 'grupo_deportes')); ?></div>
                    <?php if (isset($grupo_inferido['deporte']) && $grupo_inferido['deporte']): ?>
                    <div class="grupo-source-info">Inferido de horarios seleccionados</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <?php
        // Agrupar horarios por tipo
        $horarios_por_tipo = [];
        $total_horarios = 0;
        
        foreach ($horarios_seleccionados as $horario) {
            $tipo = getSafeValue($horario, 'tipo', 'ingles');
            if (!isset($horarios_por_tipo[$tipo])) {
                $horarios_por_tipo[$tipo] = [];
            }
            $horarios_por_tipo[$tipo][] = $horario;
            $total_horarios++;
        }
        ?>
        
        <div class="resumen">
            <h2>Resumen de Selecciones Actuales</h2>
            <div class="resumen-item"><strong>Total de horarios seleccionados:</strong> <?php echo $total_horarios; ?></div>
            <?php foreach ($horarios_por_tipo as $tipo => $horarios): ?>
                <div class="resumen-item">
                    <strong><?php echo traducirTipo($tipo); ?>:</strong> <?php echo count($horarios); ?> horarios
                </div>
            <?php endforeach; ?>
            
            <?php if ($total_horarios == 0): ?>
                <div class="resumen-item" style="color: #dc3545; font-weight: bold;">
                    <i class="fas fa-exclamation-triangle"></i> El alumno no tiene horarios seleccionados actualmente.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Horarios seleccionados actualmente -->
        <?php if (!empty($horarios_seleccionados)): ?>
            <h2>Horarios Seleccionados Actualmente</h2>
            
            <?php foreach ($horarios_por_tipo as $tipo => $horarios): ?>
                <div class="tipo-horario">
                    <span class="tipo-badge tipo-<?php echo $tipo; ?>"><?php echo traducirTipo($tipo); ?></span>
                    <span style="margin-left: 10px; font-size: 14px;">
                        (Grupo asignado: <?php echo obtenerGrupoPorTipo($alumno, $tipo); ?>)
                    </span>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Nombre del Curso</th>
                            <th>Grupo</th>
                            <th>Nivel</th>
                            <th>Maestro</th>
                            <th>Días</th>
                            <th>Horario</th>
                            <th>Salón</th>
                            <th>Cupo</th>
                            <th>Fecha Selección</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($horarios as $horario): ?>
                            <?php
                            $cupo_actual = getSafeValue($horario, 'cupo_actual', 0);
                            $cupo_maximo = getSafeValue($horario, 'cupo_maximo', 30);
                            $porcentaje_ocupado = ($cupo_maximo > 0) ? round(($cupo_actual / $cupo_maximo) * 100, 0) : 0;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'nombre', 'Sin nombre')); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'grupo')); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'nivel')); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'maestro')); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'dias')); ?></td>
                                <td><?php echo formatearHora($horario['hora_inicio']) . ' - ' . formatearHora($horario['hora_fin']); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($horario, 'salon')); ?></td>
                                <td>
                                    <?php echo $cupo_actual . '/' . $cupo_maximo; ?>
                                    <div class="cupo-info"><?php echo $porcentaje_ocupado; ?>% ocupado</div>
                                </td>
                                <td><?php echo !empty($horario['fecha_registro']) ? date('d/m/Y', strtotime($horario['fecha_registro'])) : 'N/A'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Historial de movimientos -->
        <h2>Historial de Movimientos (Últimos 10)</h2>
        
        <?php if (empty($movimientos_bitacora)): ?>
            <div class="no-data">No se encontraron movimientos para este alumno.</div>
        <?php else: ?>
            <?php foreach ($movimientos_bitacora as $movimiento): ?>
                <div class="movimiento-detalle">
                    <div class="info-item">
                        <span class="info-label">Fecha:</span>
                        <span><?php echo !empty($movimiento['fecha_registro']) ? date('d/m/Y H:i:s', strtotime($movimiento['fecha_registro'])) : 'N/A'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Acción:</span>
                        <span><?php echo htmlspecialchars(getSafeValue($movimiento, 'accion')); ?></span>
                    </div>
                    
                    <?php if (!empty($movimiento['detalles'])): ?>
                        <div class="info-item">
                            <span class="info-label">Detalles:</span>
                            <div class="detalles-text"><?php echo nl2br(htmlspecialchars($movimiento['detalles'])); ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php 
                    // Mostrar horario principal (debería ser el NUEVO en caso de cambio)
                    if ($movimiento['horario_principal']): 
                        $es_cambio = (stripos($movimiento['accion'], 'cambio') !== false || stripos($movimiento['detalles'], 'cambio') !== false);
                    ?>
                        <div class="info-item">
                            <span class="info-label">
                                <?php echo $es_cambio ? 'Horario Seleccionado (Nuevo):' : 'Horario Relacionado:'; ?>
                            </span>
                            <div class="horario-principal">
                                <div class="info-horario"><strong>ID:</strong> <?php echo $movimiento['horario_principal']['id']; ?></div>
                                <div class="info-horario"><strong>Nombre:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_principal'], 'nombre')); ?></div>
                                <div class="info-horario"><strong>Tipo:</strong> <span class="tipo-badge tipo-<?php echo getSafeValue($movimiento['horario_principal'], 'tipo'); ?>"><?php echo traducirTipo(getSafeValue($movimiento['horario_principal'], 'tipo')); ?></span></div>
                                <div class="info-horario"><strong>Grupo:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_principal'], 'grupo')); ?></div>
                                <div class="info-horario"><strong>Maestro:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_principal'], 'maestro')); ?></div>
                                <div class="info-horario"><strong>Días:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_principal'], 'dias')); ?></div>
                                <div class="info-horario"><strong>Horario:</strong> <?php echo formatearHora($movimiento['horario_principal']['hora_inicio']) . ' - ' . formatearHora($movimiento['horario_principal']['hora_fin']); ?></div>
                                <div class="info-horario"><strong>Salón:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_principal'], 'salon')); ?></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php 
                    // Mostrar comparación para cambios
                    if ($movimiento['horario_anterior'] && $movimiento['horario_nuevo']): 
                    ?>
                        <div class="info-item">
                            <span class="info-label">Comparación de Horarios:</span>
                            <div class="orden-info">
                                <i class="fas fa-info-circle"></i> Comparación entre el horario anterior y el nuevo seleccionado.
                            </div>
                            <div class="horario-comparacion">
                                <div class="horario-anterior">
                                    <div class="comparacion-label">Horario Anterior (ID: <?php echo $movimiento['horario_anterior']['id']; ?>):</div>
                                    <div class="info-horario"><strong>Nombre:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_anterior'], 'nombre')); ?></div>
                                    <div class="info-horario"><strong>Tipo:</strong> <span class="tipo-badge tipo-<?php echo getSafeValue($movimiento['horario_anterior'], 'tipo'); ?>"><?php echo traducirTipo(getSafeValue($movimiento['horario_anterior'], 'tipo')); ?></span></div>
                                    <div class="info-horario"><strong>Grupo:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_anterior'], 'grupo')); ?></div>
                                    <div class="info-horario"><strong>Maestro:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_anterior'], 'maestro')); ?></div>
                                    <div class="info-horario"><strong>Días:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_anterior'], 'dias')); ?></div>
                                    <div class="info-horario"><strong>Horario:</strong> <?php echo formatearHora($movimiento['horario_anterior']['hora_inicio']) . ' - ' . formatearHora($movimiento['horario_anterior']['hora_fin']); ?></div>
                                    <div class="info-horario"><strong>Salón:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_anterior'], 'salon')); ?></div>
                                </div>
                                <div class="horario-nuevo">
                                    <div class="comparacion-label">Horario Nuevo (ID: <?php echo $movimiento['horario_nuevo']['id']; ?>):</div>
                                    <div class="info-horario"><strong>Nombre:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_nuevo'], 'nombre')); ?></div>
                                    <div class="info-horario"><strong>Tipo:</strong> <span class="tipo-badge tipo-<?php echo getSafeValue($movimiento['horario_nuevo'], 'tipo'); ?>"><?php echo traducirTipo(getSafeValue($movimiento['horario_nuevo'], 'tipo')); ?></span></div>
                                    <div class="info-horario"><strong>Grupo:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_nuevo'], 'grupo')); ?></div>
                                    <div class="info-horario"><strong>Maestro:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_nuevo'], 'maestro')); ?></div>
                                    <div class="info-horario"><strong>Días:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_nuevo'], 'dias')); ?></div>
                                    <div class="info-horario"><strong>Horario:</strong> <?php echo formatearHora($movimiento['horario_nuevo']['hora_inicio']) . ' - ' . formatearHora($movimiento['horario_nuevo']['hora_fin']); ?></div>
                                    <div class="info-horario"><strong>Salón:</strong> <?php echo htmlspecialchars(getSafeValue($movimiento['horario_nuevo'], 'salon')); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php 
                    // Mostrar múltiples horarios si no es un cambio pero hay más de uno
                    elseif (!empty($movimiento['horarios_relacionados']) && count($movimiento['horarios_relacionados']) > 1): 
                        $es_cambio = (stripos($movimiento['accion'], 'cambio') !== false || stripos($movimiento['detalles'], 'cambio') !== false);
                    ?>
                        <div class="info-item">
                            <span class="info-label">Todos los Horarios Relacionados:</span>
                            <?php foreach ($movimiento['horarios_relacionados'] as $horario_id => $horario_info): ?>
                                <div style="margin-left: 20px; padding: 10px; background-color: #f0f0f0; border-radius: 5px; margin-top: 10px; border-left: 3px solid #067a83;">
                                    <div class="info-horario"><strong>ID:</strong> <?php echo $horario_id; ?></div>
                                    <div class="info-horario"><strong>Nombre:</strong> <?php echo htmlspecialchars(getSafeValue($horario_info, 'nombre')); ?></div>
                                    <div class="info-horario"><strong>Tipo:</strong> <span class="tipo-badge tipo-<?php echo getSafeValue($horario_info, 'tipo'); ?>"><?php echo traducirTipo(getSafeValue($horario_info, 'tipo')); ?></span></div>
                                    <div class="info-horario"><strong>Grupo:</strong> <?php echo htmlspecialchars(getSafeValue($horario_info, 'grupo')); ?></div>
                                    <div class="info-horario"><strong>Maestro:</strong> <?php echo htmlspecialchars(getSafeValue($horario_info, 'maestro')); ?></div>
                                    <div class="info-horario"><strong>Días:</strong> <?php echo htmlspecialchars(getSafeValue($horario_info, 'dias')); ?></div>
                                    <div class="info-horario"><strong>Horario:</strong> <?php echo formatearHora($horario_info['hora_inicio']) . ' - ' . formatearHora($horario_info['hora_fin']); ?></div>
                                    <div class="info-horario"><strong>Salón:</strong> <?php echo htmlspecialchars(getSafeValue($horario_info, 'salon')); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($movimiento['tipo_horario'])): ?>
                        <div class="info-item">
                            <span class="info-label">Tipo de Horario:</span>
                            <span><?php echo traducirTipo($movimiento['tipo_horario']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($movimiento['ip_registro'])): ?>
                        <div class="info-item">
                            <span class="info-label">Dirección IP:</span>
                            <span><?php echo htmlspecialchars($movimiento['ip_registro']); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Información de depuración (oculta por defecto) -->
                    <?php if (isset($movimiento['debug_ids'])): ?>
                        <div class="debug-info">
                            DEBUG: IDs encontrados: <?php echo implode(', ', $movimiento['debug_ids']['encontrados']); ?> |
                            Anterior: <?php echo $movimiento['debug_ids']['anterior_id'] ?: 'null'; ?> |
                            Nuevo: <?php echo $movimiento['debug_ids']['nuevo_id'] ?: 'null'; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <div class="fecha-generacion">
            Reporte generado el: <?php echo date('d/m/Y H:i:s'); ?>
        </div>
        
        <div class="footer">
            <p><strong>FCA UAQ - Sistema de Gestión de Horarios</strong></p>
            <p>Este documento es de uso exclusivo para fines administrativos</p>
            <p>Documento generado automáticamente por el sistema</p>
        </div>
    </div>
    
    <script>
        // Función para manejar la descarga como PDF (opcional)
        function descargarPDF() {
            // Podrías implementar la generación de PDF aquí si lo deseas
            // Por ahora, simplemente imprimimos
            alert('La funcionalidad de descarga PDF está en desarrollo. Por ahora, use el botón de imprimir y seleccione "Guardar como PDF" en el diálogo de impresión.');
            window.print();
        }
        
        // Mejorar la experiencia de impresión
        window.onbeforeprint = function() {
            // Agregar mensaje para impresión
            console.log('Preparando para imprimir...');
        };
        
        window.onafterprint = function() {
            console.log('Impresión completada');
        };
    </script>
</body>
</html>