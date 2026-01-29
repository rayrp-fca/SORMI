<?php
session_start();
require 'conexion.php';

// Verificar permisos de administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Obtener parámetros de filtrado
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-d');
$accion = $_GET['accion'] ?? '';
$usuario_id = $_GET['usuario_id'] ?? '';

// Consulta base
$sql = "SELECT b.*, u.nombre as usuario_nombre 
        FROM bitacora b
        JOIN usuarios u ON b.usuario_id = u.id
        WHERE b.fecha_hora BETWEEN ? AND ? + INTERVAL 1 DAY";

$params = [$fecha_inicio, $fecha_fin];

// Aplicar filtros adicionales
if (!empty($accion)) {
    $sql .= " AND b.accion = ?";
    $params[] = $accion;
}

if (!empty($usuario_id)) {
    $sql .= " AND b.usuario_id = ?";
    $params[] = $usuario_id;
}

$sql .= " ORDER BY b.fecha_hora DESC";

// Ejecutar consulta
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$registros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de usuarios para el filtro
$stmt_usuarios = $conn->prepare("SELECT id, nombre FROM usuarios ORDER BY nombre");
$stmt_usuarios->execute();
$usuarios = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

// Acciones disponibles
$acciones_disponibles = [
    'INSERT' => 'Alta',
    'UPDATE' => 'Actualización',
    'DELETE' => 'Eliminación',
    'LOGIN' => 'Inicio de sesión',
    'LOGOUT' => 'Cierre de sesión',
    'HORARIO' => 'Selección de horario'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bitácora del Sistema</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <style>
        .filter-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .badge-insert {
            background-color: #28a745;
        }
        .badge-update {
            background-color: #ffc107;
            color: #212529;
        }
        .badge-delete {
            background-color: #dc3545;
        }
        .badge-login {
            background-color: #17a2b8;
        }
        .badge-horario {
            background-color: #6610f2;
        }
    </style>
</head>
<body>
    <div class="container-fluid mt-4">
        <h2 class="mb-4">Bitácora del Sistema</h2>
        
        <!-- Filtros -->
        <div class="card filter-card mb-4">
            <div class="card-body">
                <form method="get" class="row g-3">
                    <div class="col-md-3">
                        <label for="fecha_inicio" class="form-label">Fecha de inicio</label>
                        <input type="date" class="form-control" id="fecha_inicio" name="fecha_inicio" value="<?= htmlspecialchars($fecha_inicio) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="fecha_fin" class="form-label">Fecha de fin</label>
                        <input type="date" class="form-control" id="fecha_fin" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="accion" class="form-label">Acción</label>
                        <select class="form-select" id="accion" name="accion">
                            <option value="">Todas las acciones</option>
                            <?php foreach ($acciones_disponibles as $valor => $texto): ?>
                                <option value="<?= $valor ?>" <?= $accion == $valor ? 'selected' : '' ?>><?= $texto ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="usuario_id" class="form-label">Usuario</label>
                        <select class="form-select" id="usuario_id" name="usuario_id">
                            <option value="">Todos los usuarios</option>
                            <?php foreach ($usuarios as $u): ?>
                                <option value="<?= $u['id'] ?>" <?= $usuario_id == $u['id'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="bitacora.php" class="btn btn-secondary">Limpiar</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Tabla de registros -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tabla-bitacora" class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Fecha/Hora</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                                <th>Tabla</th>
                                <th>ID Registro</th>
                                <th>Detalles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registros as $registro): ?>
                                <tr>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i:s', strtotime($registro['fecha_hora']))) ?></td>
                                    <td><?= htmlspecialchars($registro['usuario_nombre']) ?></td>
                                    <td>
                                        <?php 
                                        $clase = '';
                                        switch($registro['accion']) {
                                            case 'INSERT': $clase = 'badge-insert'; break;
                                            case 'UPDATE': $clase = 'badge-update'; break;
                                            case 'DELETE': $clase = 'badge-delete'; break;
                                            case 'LOGIN': 
                                            case 'LOGOUT': $clase = 'badge-login'; break;
                                            case 'HORARIO': $clase = 'badge-horario'; break;
                                        }
                                        ?>
                                        <span class="badge <?= $clase ?>">
                                            <?= isset($acciones_disponibles[$registro['accion']]) ? 
                                               $acciones_disponibles[$registro['accion']] : 
                                               htmlspecialchars($registro['accion']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($registro['tabla_afectada']) ?></td>
                                    <td><?= $registro['registro_id'] ? htmlspecialchars($registro['registro_id']) : 'N/A' ?></td>
                                    <td>
                                        <?php if (!empty($registro['detalles'])): ?>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#detallesModal" 
                                                    data-detalles="<?= htmlspecialchars($registro['detalles']) ?>">
                                                Ver detalles
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para detalles -->
    <div class="modal fade" id="detallesModal" tabindex="-1" aria-labelledby="detallesModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detallesModalLabel">Detalles del registro</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <pre id="detallesContenido"></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tabla-bitacora').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.11.5/i18n/es-MX.json'
                },
                order: [[0, 'desc']]
            });
            
            // Mostrar detalles en el modal
            $('#detallesModal').on('show.bs.modal', function(event) {
                var button = $(event.relatedTarget);
                var detalles = button.data('detalles');
                var modal = $(this);
                modal.find('#detallesContenido').text(detalles);
            });
        });
    </script>
</body>
</html>