
<?php
session_start();

// Verificar si el usuario es administrador
if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: login.php");
    exit();
}

require 'conexion.php';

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
            if (is_int($value)) {
                $paramType = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $paramType = PDO::PARAM_BOOL;
            } elseif (is_null($value)) {
                $paramType = PDO::PARAM_NULL;
            }
            $stmt->bindValue($i + 1, $value, $paramType);
        }
    }
    
    $stmt->execute();
    $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

// Función para obtener detalles de horario
function obtenerDetallesHorario($conn, $id_horario) {
    if (empty($id_horario)) return null;
    
    try {
        $stmt = $conn->prepare("SELECT maestro, dias, horas FROM horarios WHERE id = ?");
        $stmt->execute([$id_horario]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        return null;
    }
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
            max-width: 800px;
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
        
        .modal-body pre {
            white-space: pre-wrap;
            word-wrap: break-word;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #dee2e6;
            font-family: 'Courier New', Courier, monospace;
            line-height: 1.5;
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
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i:s', strtotime($registro['fecha_registro']))); ?></td>
                            <td><?php echo htmlspecialchars($registro['expediente']); ?></td>
                            <td><?php echo htmlspecialchars($registro['nombre_completo']); ?></td>
                            <td>
                                <?php 
                                $badge_class = 'badge-primary';
                                if (strpos($registro['accion'], 'selección') !== false) {
                                    $badge_class = 'badge-success';
                                } elseif (strpos($registro['accion'], 'cambio') !== false) {
                                    $badge_class = 'badge-warning';
                                } elseif (strpos($registro['accion'], 'eliminación') !== false) {
                                    $badge_class = 'badge-danger';
                                } elseif (strpos($registro['accion'], 'PDF') !== false) {
                                    $badge_class = 'badge-info';
                                }
                                ?>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($registro['accion']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($registro['tipo_horario'])): ?>
                                    <span class="badge badge-secondary">
                                        <?php echo htmlspecialchars(ucfirst($registro['tipo_horario'])); ?>
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($registro['horario_id'] ?? '-'); ?></td>
                            <td class="detalles-cell">
                                <?php if (!empty($registro['detalles'])): ?>
                                    <?php
                                    $detalles_text = $registro['detalles'];
                                    $detalles_json = json_encode($detalles_text);
                                    
                                    // Procesar detalles para cambios de horario
                                    if (strpos($registro['accion'], 'cambio') !== false) {
                                        if (preg_match('/Cambio desde horario ID (\d+) a horario ID (\d+)/', $detalles_text, $matches)) {
                                            $old_id = (int)$matches[1];
                                            $new_id = (int)$matches[2];
                                            
                                            $old_horario = obtenerDetallesHorario($conn, $old_id);
                                            $new_horario = obtenerDetallesHorario($conn, $new_id);
                                            
                                            $detalles_text = "CAMBIO DE HORARIO\n\n";
                                            $detalles_text .= "HORARIO ANTERIOR (ID: $old_id):\n";
                                            $detalles_text .= $old_horario 
                                                ? "Maestro: " . $old_horario['maestro'] . "\n" .
                                                  "Días: " . $old_horario['dias'] . "\n" .
                                                  "Horas: " . $old_horario['horas']
                                                : "Información no disponible";
                                            
                                            $detalles_text .= "\n\nHORARIO NUEVO (ID: $new_id):\n";
                                            $detalles_text .= $new_horario 
                                                ? "Maestro: " . $new_horario['maestro'] . "\n" .
                                                  "Días: " . $new_horario['dias'] . "\n" .
                                                  "Horas: " . $new_horario['horas']
                                                : "Información no disponible";
                                            
                                            $detalles_json = json_encode($detalles_text);
                                        }
                                    }
                                    ?>
                                    <span class="ver-detalles" onclick="mostrarDetalles(<?php echo $detalles_json; ?>)">
                                        Ver detalles
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($registro['ip_registro'] ?? '-'); ?></td>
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
            <pre id="detallesContent"></pre>
        </div>
    </div>
</div>

<script>
    function mostrarDetalles(detalles) {
        document.getElementById('detallesContent').textContent = detalles;
        document.getElementById('detallesModal').style.display = 'block';
    }
    
    function cerrarModal() {
        document.getElementById('detallesModal').style.display = 'none';
    }
    
    // Cerrar modal al hacer clic fuera del contenido
    window.onclick = function(event) {
        const modal = document.getElementById('detallesModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
</script>
</body>
</html>