<?php
session_start();

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

// Función para obtener valor seguro
function getSafeValue($array, $key, $default = 'N/A') {
    return isset($array[$key]) ? $array[$key] : $default;
}

// Obtener parámetros de búsqueda/filtro
$filtro_expediente = isset($_GET['expediente']) ? trim($_GET['expediente']) : '';
$filtro_accion = isset($_GET['accion']) ? trim($_GET['accion']) : '';
$filtro_fecha_inicio = isset($_GET['fecha_inicio']) ? trim($_GET['fecha_inicio']) : '';
$filtro_fecha_fin = isset($_GET['fecha_fin']) ? trim($_GET['fecha_fin']) : '';

// Construir la consulta SQL con filtros
$sql = "SELECT * FROM bitacora_alumnos WHERE 1=1";
$params = [];

if (!empty($filtro_expediente)) {
    $sql .= " AND expediente LIKE ?";
    $params[] = '%' . $filtro_expediente . '%';
}

if (!empty($filtro_accion)) {
    $sql .= " AND accion = ?";
    $params[] = $filtro_accion;
}

if (!empty($filtro_fecha_inicio)) {
    $sql .= " AND fecha_registro >= ?";
    $params[] = $filtro_fecha_inicio;
}

if (!empty($filtro_fecha_fin)) {
    $sql .= " AND fecha_registro <= ?";
    $params[] = $filtro_fecha_fin . ' 23:59:59';
}

$sql .= " ORDER BY fecha_registro DESC";

// Ejecutar consulta
try {
    $stmt = $conn->prepare($sql);
    
    if (!empty($params)) {
        foreach ($params as $i => $value) {
            $paramType = PDO::PARAM_STR;
            $stmt->bindValue($i + 1, $value, $paramType);
        }
    }
    
    $stmt->execute();
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Para cada registro, obtener información adicional de horarios si existe
    foreach ($registros as &$registro) {
        // Extraer IDs de horarios de los detalles
        if (!empty($registro['detalles'])) {
            // Buscar IDs de horarios en diferentes formatos
            $horario_ids = [];
            
            // Formato 1: "horario ID XXX"
            if (preg_match_all('/horario ID (\d+)/i', $registro['detalles'], $matches)) {
                $horario_ids = array_merge($horario_ids, $matches[1]);
            }
            
            // Formato 2: "ID: XXX" (para inglés)
            if (preg_match_all('/ID:\s*(\d+)/i', $registro['detalles'], $matches)) {
                $horario_ids = array_merge($horario_ids, $matches[1]);
            }
            
            // Formato 3: números entre paréntesis o corchetes
            if (preg_match_all('/[\[\(](\d+)[\]\)]/', $registro['detalles'], $matches)) {
                $horario_ids = array_merge($horario_ids, $matches[1]);
            }
            
            if (!empty($horario_ids)) {
                $registro['horarios_relacionados'] = [];
                foreach ($horario_ids as $horario_id) {
                    $stmt_horario = $conn->prepare("SELECT id, nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
                    $stmt_horario->execute([$horario_id]);
                    $horario_info = $stmt_horario->fetch(PDO::FETCH_ASSOC);
                    if ($horario_info) {
                        $registro['horarios_relacionados'][$horario_id] = $horario_info;
                    }
                }
            }
        }
        
        // También obtener información del horario_id directo si existe
        if (!empty($registro['horario_id'])) {
            $stmt_horario = $conn->prepare("SELECT id, nombre, tipo, grupo, maestro, dias, hora_inicio, hora_fin, salon FROM horarios WHERE id = ?");
            $stmt_horario->execute([$registro['horario_id']]);
            $registro['horario_directo'] = $stmt_horario->fetch(PDO::FETCH_ASSOC);
        }
    }
    
} catch(PDOException $e) {
    $error = "Error al obtener registros de bitácora: " . $e->getMessage();
}

// Obtener acciones únicas para el filtro
try {
    $stmt = $conn->query("SELECT DISTINCT accion FROM bitacora_alumnos ORDER BY accion");
    $acciones = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch(PDOException $e) {
    $error_acciones = "Error al obtener acciones: " . $e->getMessage();
}

// Función para traducir tipo de horario
function traducirTipo($tipo) {
    $traducciones = [
        'ingles' => 'Inglés',
        'taller' => 'Taller',
        'deporte' => 'Deporte'
    ];
    return isset($tipo) ? ($traducciones[$tipo] ?? ucfirst($tipo)) : 'N/A';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitácora de Movimientos de Alumnos - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #067a83;
            --primary-hover: #05696d;
            --secondary-color: #6c757d;
            --secondary-hover: #5a6268;
            --success-color: #28a745;
            --info-color: #17a2b8;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
        }
        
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
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .logos {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            margin-bottom: 20px;
        }
        
        .logo-img {
            height: 80px;
            object-fit: contain;
        }
        
        .container {
            max-width: 95%;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        h1 {
            color: var(--primary-color);
            text-align: center;
            margin: 0 0 30px;
            font-size: 1.8rem;
        }
        
        .header-content {
            display: flex;
            flex-direction: column;
            align-items: center;
            width: 100%;
        }

        .header-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-danger {
            color: #fff;
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        
        /* Filtros */
        .filtros-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid #dee2e6;
        }
        
        .filtros-title {
            font-weight: bold;
            margin-bottom: 15px;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filtros-form {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            margin-bottom: 0;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 1rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            outline: 0;
            box-shadow: 0 0 0 0.2rem rgba(6, 122, 131, 0.25);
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
            transition: all 0.15s ease-in-out;
            cursor: pointer;
            font-size: 1rem;
        }
        
        .btn-primary {
            color: #fff;
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-hover);
            border-color: var(--primary-hover);
        }
        
        .btn-secondary {
            color: #fff;
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-secondary:hover {
            background-color: var(--secondary-hover);
            border-color: var(--secondary-hover);
        }
        
        /* Tabla */
        .table-container {
            overflow-x: auto;
            margin-top: 20px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1000px;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background-color: var(--primary-color);
            color: white;
            position: sticky;
            top: 0;
            font-weight: 600;
        }
        
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        tr:hover {
            background-color: #f1f1f1;
        }
        
        /* Badges */
        .badge {
            display: inline-block;
            padding: 5px 10px;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 1;
            text-align: center;
            white-space: nowrap;
            vertical-align: baseline;
            border-radius: 10px;
        }
        
        .badge-primary {
            color: #fff;
            background-color: var(--primary-color);
        }
        
        .badge-secondary {
            color: #fff;
            background-color: var(--secondary-color);
        }
        
        .badge-success {
            color: #fff;
            background-color: var(--success-color);
        }
        
        .badge-info {
            color: #fff;
            background-color: var(--info-color);
        }
        
        .badge-warning {
            color: #212529;
            background-color: var(--warning-color);
        }
        
        .badge-danger {
            color: #fff;
            background-color: var(--danger-color);
        }
        
        /* Mensajes */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }
        
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .logos {
                flex-direction: column;
                gap: 15px;
            }
            
            .logo-img {
                height: 60px;
            }
            
            h1 {
                font-size: 1.4rem;
            }
            
            .container {
                padding: 15px;
            }
            
            .filtros-form {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 10px 12px;
                font-size: 0.9rem;
            }
        }
        
        /* Detalles */
        .detalles-cell {
            max-width: 300px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .ver-detalles {
            color: var(--primary-color);
            cursor: pointer;
            text-decoration: underline;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 2% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 900px;
            max-height: 90vh;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            overflow-y: auto;
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .modal-header h2 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.5rem;
        }
        
        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close:hover {
            color: #333;
        }
        
        .modal-body {
            padding: 10px 0;
        }
        
        .detalles-content {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            margin-bottom: 15px;
        }

        .detalles-row {
            display: flex;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }

        .detalles-label {
            font-weight: bold;
            min-width: 150px;
            color: var(--primary-color);
        }

        .detalles-value {
            flex: 1;
            word-break: break-word;
        }

        .detalles-json {
            background-color: #fff;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
            max-height: 300px;
            overflow-y: auto;
            font-family: monospace;
            font-size: 12px;
            white-space: pre-wrap;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .btn-download {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-download:hover {
            background-color: #218838;
        }

        .btn-close-modal {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .btn-close-modal:hover {
            background-color: var(--secondary-hover);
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
        
        .horario-info {
            margin: 10px 0;
            padding: 10px;
            background-color: #fff;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        
        /* Estilos para comparación de horarios */
        .horario-comparacion-contenedor {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin: 15px 0;
        }
        
        .horario-columna {
            flex: 1;
            min-width: 300px;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .horario-anterior-col {
            background-color: #ffe6e6;
            border: 2px solid #ff9999;
        }
        
        .horario-nuevo-col {
            background-color: #e6ffe6;
            border: 2px solid #99cc99;
        }
        
        .horario-actual-col {
            background-color: #e6f2ff;
            border: 2px solid #66a3ff;
        }
        
        .columna-titulo {
            font-weight: bold;
            font-size: 1.1rem;
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid rgba(0,0,0,0.1);
        }
        
        .titulo-anterior {
            color: #cc0000;
        }
        
        .titulo-nuevo {
            color: #006600;
        }
        
        .titulo-actual {
            color: #004080;
        }
        
        .info-horario {
            margin: 8px 0;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
        }
        
        .info-horario strong {
            min-width: 80px;
            color: #333;
        }
        
        .info-horario span {
            flex: 1;
        }
        
        .horario-id {
            display: inline-block;
            background-color: #333;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: bold;
            margin-left: 5px;
        }
        
        .fecha-cambio-container {
            background-color: #f0f8ff;
            border: 1px solid #cce5ff;
            border-radius: 5px;
            padding: 10px 15px;
            margin-top: 15px;
            text-align: center;
        }
        
        .fecha-cambio-titulo {
            font-weight: bold;
            color: #0066cc;
            margin-bottom: 5px;
        }
        
        .fecha-cambio-valor {
            font-size: 1.1rem;
            font-weight: bold;
            color: #004080;
        }
        
        .hora-info {
            display: inline-block;
            padding: 2px 6px;
            background-color: #e9ecef;
            border-radius: 3px;
            font-family: monospace;
            font-size: 12px;
        }
        
        .hora-original {
            background-color: #f8d7da;
            color: #721c24;
            margin-right: 5px;
        }
        
        .hora-convertida {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .info-conversion {
            font-size: 11px;
            color: #6c757d;
            margin-top: 2px;
            font-style: italic;
        }
        
        .accion-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin-left: 10px;
        }
        
        .accion-seleccion {
            background-color: #d4edda;
            color: #155724;
        }
        
        .accion-cambio {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .accion-eliminacion {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        @media (max-width: 768px) {
            .horario-comparacion-contenedor {
                flex-direction: column;
            }
            
            .horario-columna {
                min-width: 100%;
            }
        }
    </style>
</head>
<body>
<div class="header">
    <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <div class="header-content">
            <h1>Bitácora de Movimientos de Alumnos - FCA</h1>
            <div class="header-buttons">
                <a href="admin_dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Dashboard
                </a>
                <a href="admin_logout.php" class="btn btn-danger">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Filtros -->
        <div class="filtros-container">
            <div class="filtros-title">
                <i class="fas fa-filter"></i> Filtros de búsqueda
            </div>
            <form method="get" class="filtros-form">
                <div class="form-group">
                    <label for="expediente">Número de Expediente</label>
                    <input type="text" id="expediente" name="expediente" class="form-control" 
                           value="<?php echo htmlspecialchars($filtro_expediente); ?>" 
                           placeholder="Buscar por expediente">
                </div>
                
                <div class="form-group">
                    <label for="accion">Acción</label>
                    <select id="accion" name="accion" class="form-control">
                        <option value="">Todas las acciones</option>
                        <?php foreach ($acciones as $accion): ?>
                            <option value="<?php echo htmlspecialchars($accion); ?>" 
                                <?php echo $filtro_accion === $accion ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($accion); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="fecha_inicio">Fecha Inicio</label>
                    <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" 
                           value="<?php echo htmlspecialchars($filtro_fecha_inicio); ?>">
                </div>
                
                <div class="form-group">
                    <label for="fecha_fin">Fecha Fin</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" 
                           value="<?php echo htmlspecialchars($filtro_fecha_fin); ?>">
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="bitacora_alumnos.php" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Limpiar
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Tabla de registros -->
        <div class="table-container">
            <table id="bitacoraTable">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Expediente</th>
                        <th>Alumno</th>
                        <th>Acción</th>
                        <th>Tipo Horario</th>
                        <th>ID Horario</th>
                        <th>Detalles</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($registros)): ?>
                        <?php foreach ($registros as $registro): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(date('d/m/Y H:i:s', strtotime(getSafeValue($registro, 'fecha_registro')))); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($registro, 'expediente')); ?></td>
                                <td><?php echo htmlspecialchars(getSafeValue($registro, 'nombre_completo')); ?></td>
                                <td>
                                    <?php 
                                    $accion = getSafeValue($registro, 'accion');
                                    $badge_class = 'badge-primary';
                                    if (stripos($accion, 'selección') !== false || stripos($accion, 'seleccion') !== false) {
                                        $badge_class = 'badge-success';
                                    } elseif (stripos($accion, 'cambio') !== false) {
                                        $badge_class = 'badge-warning';
                                    } elseif (stripos($accion, 'eliminación') !== false || stripos($accion, 'eliminacion') !== false) {
                                        $badge_class = 'badge-danger';
                                    } elseif (stripos($accion, 'PDF') !== false) {
                                        $badge_class = 'badge-info';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo htmlspecialchars($accion); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($registro['tipo_horario'])): ?>
                                        <span class="badge badge-secondary">
                                            <?php echo htmlspecialchars(traducirTipo($registro['tipo_horario'])); ?>
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars(getSafeValue($registro, 'horario_id', '-')); ?></td>
                                <td class="detalles-cell">
                                    <?php if (!empty($registro['detalles'])): ?>
                                        <span class="ver-detalles" onclick="mostrarDetalles(<?php echo htmlspecialchars(json_encode($registro)); ?>)">
                                            Ver detalles
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars(getSafeValue($registro, 'ip_registro', '-')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 20px;">
                                No se encontraron registros en la bitácora
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal para detalles -->
    <div id="detallesModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Detalles del Registro</h2>
                <span class="close" onclick="cerrarModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div id="detallesContent" class="detalles-content">
                    <!-- Los detalles se cargarán aquí dinámicamente -->
                </div>
                <div class="modal-actions">
                    <button class="btn-download" onclick="verReporteCompleto()">
                        <i class="fas fa-file-alt"></i> Ver Reporte Completo
                    </button>
                    <button class="btn-close-modal" onclick="cerrarModal()">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        let registroActual = null;
        let expedienteActual = null;
        let alumnoIdActual = null;
        
        // Función para convertir hora UTC a CDMX (UTC-6)
        function convertirUTCaCDMX(horaUTC) {
            if (!horaUTC || horaUTC === 'N/A') return 'N/A';
            
            try {
                // Crear objeto Date con la hora UTC
                const [horas, minutos, segundos] = horaUTC.split(':');
                const fechaUTC = new Date();
                fechaUTC.setUTCHours(horas, minutos || 0, segundos || 0);
                
                // Convertir a CDMX (UTC-6)
                const fechaCDMX = new Date(fechaUTC.getTime() - (6 * 60 * 60 * 1000));
                
                // Formatear como HH:MM
                const horasCDMX = fechaCDMX.getUTCHours().toString().padStart(2, '0');
                const minutosCDMX = fechaCDMX.getUTCMinutes().toString().padStart(2, '0');
                
                return `${horasCDMX}:${minutosCDMX}`;
            } catch (e) {
                console.error('Error al convertir hora:', e, horaUTC);
                return horaUTC;
            }
        }
        
        function mostrarDetalles(registro) {
            registroActual = registro;
            expedienteActual = registro.expediente;
            alumnoIdActual = registro.alumno_id;
            
            const detallesContent = document.getElementById('detallesContent');
            
            let html = `
                <div class="detalles-row">
                    <div class="detalles-label">Fecha:</div>
                    <div class="detalles-value">${new Date(registro.fecha_registro).toLocaleString()}</div>
                </div>
                <div class="detalles-row">
                    <div class="detalles-label">Expediente:</div>
                    <div class="detalles-value">${registro.expediente || 'N/A'}</div>
                </div>
                <div class="detalles-row">
                    <div class="detalles-label">Alumno:</div>
                    <div class="detalles-value">${registro.nombre_completo || 'N/A'}</div>
                </div>
                <div class="detalles-row">
                    <div class="detalles-label">Acción:</div>
                    <div class="detalles-value">${registro.accion || 'N/A'}</div>
                </div>`;
            
            if (registro.tipo_horario) {
                let tipoClase = 'tipo-ingles';
                if (registro.tipo_horario === 'taller') tipoClase = 'tipo-taller';
                if (registro.tipo_horario === 'deporte') tipoClase = 'tipo-deporte';
                
                html += `
                <div class="detalles-row">
                    <div class="detalles-label">Tipo de Horario:</div>
                    <div class="detalles-value">
                        <span class="tipo-badge ${tipoClase}">${registro.tipo_horario}</span>
                    </div>
                </div>`;
            }
            
            if (registro.horario_id) {
                html += `
                <div class="detalles-row">
                    <div class="detalles-label">ID Horario:</div>
                    <div class="detalles-value">${registro.horario_id}</div>
                </div>`;
            }
            
            // Determinar el tipo de acción para mostrar la información adecuada
            const esCambio = registro.accion && (registro.accion.toLowerCase().includes('cambio') || 
                         registro.accion.toLowerCase().includes('modificación') ||
                         registro.accion.toLowerCase().includes('modificacion'));
            
            const esSeleccion = registro.accion && (registro.accion.toLowerCase().includes('selección') || 
                            registro.accion.toLowerCase().includes('seleccion'));
            
            const esEliminacion = registro.accion && (registro.accion.toLowerCase().includes('eliminación') || 
                              registro.accion.toLowerCase().includes('eliminacion'));
            
            // Mostrar información de horarios relacionados para todos los tipos de horarios
            if (registro.horarios_relacionados && Object.keys(registro.horarios_relacionados).length > 0) {
                const horarios = registro.horarios_relacionados;
                const ids = Object.keys(horarios);
                
                if (esCambio && ids.length >= 2) {
                    // Es un cambio de horario - mostrar comparación en dos columnas
                    const horarioAnterior = horarios[ids[0]];
                    const horarioNuevo = horarios[ids[1]];
                    
                    html += `
                    <div class="detalles-row">
                        <div class="detalles-label">Cambio de Horario:</div>
                        <div class="detalles-value">
                            <div class="horario-comparacion-contenedor">
                                <div class="horario-columna horario-anterior-col">
                                    <div class="columna-titulo titulo-anterior">HORARIO ANTERIOR</div>
                                    ${formatearHorarioComparacion(horarioAnterior)}
                                </div>
                                <div class="horario-columna horario-nuevo-col">
                                    <div class="columna-titulo titulo-nuevo">NUEVO HORARIO</div>
                                    ${formatearHorarioComparacion(horarioNuevo)}
                                </div>
                            </div>
                        </div>
                    </div>`;
                } else if (esSeleccion && ids.length > 0) {
                    // Es una selección de horario - mostrar el horario seleccionado
                    const horarioSeleccionado = horarios[ids[0]];
                    
                    html += `
                    <div class="detalles-row">
                        <div class="detalles-label">Horario Seleccionado:</div>
                        <div class="detalles-value">
                            <div class="horario-comparacion-contenedor">
                                <div class="horario-columna horario-actual-col">
                                    <div class="columna-titulo titulo-actual">HORARIO SELECCIONADO</div>
                                    ${formatearHorarioComparacion(horarioSeleccionado)}
                                </div>
                            </div>
                        </div>
                    </div>`;
                } else if (esEliminacion && ids.length > 0) {
                    // Es una eliminación de horario - mostrar el horario eliminado
                    const horarioEliminado = horarios[ids[0]];
                    
                    html += `
                    <div class="detalles-row">
                        <div class="detalles-label">Horario Eliminado:</div>
                        <div class="detalles-value">
                            <div class="horario-comparacion-contenedor">
                                <div class="horario-columna horario-anterior-col">
                                    <div class="columna-titulo titulo-anterior">HORARIO ELIMINADO</div>
                                    ${formatearHorarioComparacion(horarioEliminado)}
                                </div>
                            </div>
                        </div>
                    </div>`;
                } else {
                    // Otro tipo de movimiento con horarios
                    html += `
                    <div class="detalles-row">
                        <div class="detalles-label">Horarios Relacionados:</div>
                        <div class="detalles-value">`;
                    
                    for (const [id, horario] of Object.entries(horarios)) {
                        html += `
                        <div class="horario-info">
                            <div class="comparacion-label">Horario ID: ${id}</div>
                            ${formatearHorarioInfo(horario)}
                        </div>`;
                    }
                    
                    html += `</div></div>`;
                }
            }
            
            // Mostrar información del horario directo si no hay horarios relacionados
            if (registro.horario_directo && (!registro.horarios_relacionados || Object.keys(registro.horarios_relacionados).length === 0)) {
                html += `
                <div class="detalles-row">
                    <div class="detalles-label">Horario Actual:</div>
                    <div class="detalles-value">
                        <div class="horario-comparacion-contenedor">
                            <div class="horario-columna horario-actual-col">
                                <div class="columna-titulo titulo-actual">HORARIO ACTUAL</div>
                                ${formatearHorarioComparacion(registro.horario_directo)}
                            </div>
                        </div>
                    </div>
                </div>`;
            }
            
            if (registro.detalles) {
                html += `
                <div class="detalles-row">
                    <div class="detalles-label">Detalles Originales:</div>
                    <div class="detalles-value">
                        <div class="detalles-json">${registro.detalles}</div>
                    </div>
                </div>`;
                
                // Extraer y mostrar la fecha del cambio en horario de CDMX si está disponible en los detalles
                const fechaMatch = registro.detalles.match(/Fecha del cambio:\s*(\d{2}\/\d{2}\/\d{4}\s+\d{2}:\d{2}:\d{2})/i);
                if (fechaMatch) {
                    const fechaOriginal = fechaMatch[1];
                    try {
                        // Convertir a fecha local de CDMX
                        const [fechaPart, horaPart] = fechaOriginal.split(' ');
                        const [dia, mes, ano] = fechaPart.split('/');
                        const fechaObj = new Date(`${ano}-${mes}-${dia}T${horaPart}`);
                        
                        // Ajustar a horario de CDMX (UTC-6)
                        const fechaCDMX = new Date(fechaObj.getTime() - (6 * 60 * 60 * 1000));
                        
                        // Formatear en español
                        const opciones = {
                            timeZone: 'America/Mexico_City',
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit',
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                            hour12: false
                        };
                        
                        const fechaFormateada = fechaCDMX.toLocaleString('es-MX', opciones);
                        
                        html += `
                        <div class="detalles-row">
                            <div class="detalles-label">Fecha del cambio (CDMX):</div>
                            <div class="detalles-value">
                                <div class="fecha-cambio-container">
                                    <div class="fecha-cambio-titulo">Hora exacta del cambio</div>
                                    <div class="fecha-cambio-valor">${fechaFormateada}</div>
                                </div>
                            </div>
                        </div>`;
                    } catch (e) {
                        console.error('Error al formatear fecha:', e);
                    }
                }
            }
            
            if (registro.ip_registro) {
                html += `
                <div class="detalles-row">
                    <div class="detalles-label">Dirección IP:</div>
                    <div class="detalles-value">${registro.ip_registro}</div>
                </div>`;
            }
            
            detallesContent.innerHTML = html;
            document.getElementById('detallesModal').style.display = 'block';
        }
        
        function formatearHorarioInfo(horario) {
            if (!horario) return '';
            
            let tipoClase = 'tipo-ingles';
            if (horario.tipo === 'taller') tipoClase = 'tipo-taller';
            if (horario.tipo === 'deporte') tipoClase = 'tipo-deporte';
            
            const horaInicio = horario.hora_inicio || 'N/A';
            const horaFin = horario.hora_fin || 'N/A';
            
            const horaInicioFormateada = horaInicio !== 'N/A' ? 
                horaInicio.split(':')[0] + ':' + horaInicio.split(':')[1] : 'N/A';
            const horaFinFormateada = horaFin !== 'N/A' ? 
                horaFin.split(':')[0] + ':' + horaFin.split(':')[1] : 'N/A';
            
            return `
                <div class="info-horario"><strong>Nombre:</strong> <span>${horario.nombre || 'N/A'}</span></div>
                <div class="info-horario"><strong>Tipo:</strong> <span><span class="tipo-badge ${tipoClase}">${horario.tipo || 'N/A'}</span></span></div>
                <div class="info-horario"><strong>Grupo:</strong> <span>${horario.grupo || 'N/A'}</span></div>
                <div class="info-horario"><strong>Maestro:</strong> <span>${horario.maestro || 'N/A'}</span></div>
                <div class="info-horario"><strong>Días:</strong> <span>${horario.dias || 'N/A'}</span></div>
                <div class="info-horario"><strong>Horario:</strong> <span>${horaInicioFormateada} - ${horaFinFormateada}</span></div>
                <div class="info-horario"><strong>Salón:</strong> <span>${horario.salon || 'N/A'}</span></div>
            `;
        }
        
        function formatearHorarioComparacion(horario) {
            if (!horario) return '';
            
            let tipoClase = 'tipo-ingles';
            if (horario.tipo === 'taller') tipoClase = 'tipo-taller';
            if (horario.tipo === 'deporte') tipoClase = 'tipo-deporte';
            
            const horaInicio = horario.hora_inicio || 'N/A';
            const horaFin = horario.hora_fin || 'N/A';
            
            const horaInicioFormateada = horaInicio !== 'N/A' ? 
                horaInicio.split(':')[0] + ':' + horaInicio.split(':')[1] : 'N/A';
            const horaFinFormateada = horaFin !== 'N/A' ? 
                horaFin.split(':')[0] + ':' + horaFin.split(':')[1] : 'N/A';
            
            return `
                <div class="info-horario">
                    <strong>ID:</strong> 
                    <span><span class="horario-id">${horario.id}</span></span>
                </div>
                <div class="info-horario"><strong>Nombre:</strong> <span>${horario.nombre || 'N/A'}</span></div>
                <div class="info-horario"><strong>Tipo:</strong> <span><span class="tipo-badge ${tipoClase}">${horario.tipo || 'N/A'}</span></span></div>
                <div class="info-horario"><strong>Grupo:</strong> <span>${horario.grupo || 'N/A'}</span></div>
                <div class="info-horario"><strong>Maestro:</strong> <span>${horario.maestro || 'N/A'}</span></div>
                <div class="info-horario"><strong>Días:</strong> <span>${horario.dias || 'N/A'}</span></div>
                <div class="info-horario"><strong>Horario:</strong> <span>${horaInicioFormateada} - ${horaFinFormateada}</span></div>
                <div class="info-horario"><strong>Salón:</strong> <span>${horario.salon || 'N/A'}</span></div>
            `;
        }
        
        function verReporteCompleto() {
            if (!expedienteActual || !alumnoIdActual) {
                alert('No se ha seleccionado ningún alumno válido');
                return;
            }
            
            // Abrir en nueva pestaña sin forzar descarga
            window.open(`ver_reporte.php?expediente=${encodeURIComponent(expedienteActual)}&alumno_id=${alumnoIdActual}`, '_blank');
        }
        
        function cerrarModal() {
            document.getElementById('detallesModal').style.display = 'none';
            registroActual = null;
            expedienteActual = null;
            alumnoIdActual = null;
        }
        
        // Cerrar modal al hacer clic fuera del contenido
        window.onclick = function(event) {
            const modal = document.getElementById('detallesModal');
            if (event.target == modal) {
                cerrarModal();
            }
        }
    </script>
</body>
</html>