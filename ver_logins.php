[file name]: ver_logins.php
[file content begin]
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros de Ingreso - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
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
            margin-bottom: 30px;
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
        }

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        h1 {
            color: rgb(11, 128, 124);
            text-align: center;
            margin-bottom: 30px;
        }

        h2 {
            color: rgb(11, 128, 124);
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .table-container {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: rgb(11, 128, 124);
            color: white;
            font-weight: bold;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .btn {
            display: inline-block;
            background-color: rgb(11, 128, 124);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            margin: 10px 5px;
            border: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn:hover {
            background-color: rgb(9, 108, 104);
        }

        .btn-delete {
            background-color: #dc3545;
        }

        .btn-delete:hover {
            background-color: #c82333;
        }

        .btn-back {
            background-color: #6c757d;
        }

        .btn-back:hover {
            background-color: #5a6268;
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 5px;
            font-weight: bold;
        }

        .filter-group input, .filter-group select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .stats {
            display: flex;
            justify-content: space-between;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: rgb(11, 128, 124);
        }

        .stat-label {
            font-size: 14px;
            color: #666;
        }

        .warning {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }

        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }

        .pagination a {
            color: rgb(11, 128, 124);
            padding: 8px 16px;
            text-decoration: none;
            border: 1px solid #ddd;
            margin: 0 4px;
        }

        .pagination a.active {
            background-color: rgb(11, 128, 124);
            color: white;
        }

        .pagination a:hover:not(.active) {
            background-color: #ddd;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .stats {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="logos">
            <img src="img/logo_universidad.jpeg" alt="Logo Universidad" class="logo-img">
            <img src="img/sormi1.png" alt="Sormi" class="logo-img">
            <img src="img/logo_FCA.jpeg" alt="Logo FCA" class="logo-img">
        </div>
        <h1>Registros de Ingreso - Tabla de Respaldo</h1>
    </div>
    
    <div class="container">
        <div class="warning">
            <i class="fas fa-exclamation-triangle"></i> 
            <strong>Advertencia de Seguridad:</strong> Esta tabla almacena contraseñas en texto plano. 
            Asegúrese de proteger adecuadamente el acceso a esta página.
        </div>
        
        <?php
        session_start();
        
        // Verificar permisos (opcional)
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
            echo '<div style="background-color: #f8d7da; color: #721c24; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-circle"></i> Acceso restringido. Solo administradores pueden ver esta página.
                  </div>';
            echo '<a href="login.php" class="btn btn-back">Volver al Login</a>';
            exit();
        }
        
        include('conexion.php');
        
        // Obtener parámetros de filtro
        $expediente_filter = isset($_GET['expediente']) ? $_GET['expediente'] : '';
        $fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
        $fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
        
        // Configurar paginación
        $registros_por_pagina = 20;
        $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
        $offset = ($pagina - 1) * $registros_por_pagina;
        
        // Construir consulta con filtros
        $where = "WHERE 1=1";
        $params = [];
        $types = "";
        
        if (!empty($expediente_filter)) {
            $where .= " AND expediente LIKE ?";
            $params[] = "%$expediente_filter%";
            $types .= "s";
        }
        
        if (!empty($fecha_desde)) {
            $where .= " AND DATE(fecha_login) >= ?";
            $params[] = $fecha_desde;
            $types .= "s";
        }
        
        if (!empty($fecha_hasta)) {
            $where .= " AND DATE(fecha_login) <= ?";
            $params[] = $fecha_hasta;
            $types .= "s";
        }
        
        // Obtener total de registros para paginación
        $sql_count = "SELECT COUNT(*) as total FROM tabla_respaldo $where";
        $stmt_count = $conn->prepare($sql_count);
        
        if (!empty($params)) {
            $stmt_count->bind_param($types, ...$params);
        }
        
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        $total_registros = $result_count->fetch_assoc()['total'];
        $total_paginas = ceil($total_registros / $registros_por_pagina);
        $stmt_count->close();
        
        // Obtener estadísticas
        $sql_stats = "SELECT 
                        COUNT(DISTINCT expediente) as usuarios_unicos,
                        COUNT(*) as total_logins,
                        MIN(fecha_login) as primer_login,
                        MAX(fecha_login) as ultimo_login
                      FROM tabla_respaldo";
        $result_stats = $conn->query($sql_stats);
        $stats = $result_stats->fetch_assoc();
        ?>
        
        <div class="stats">
            <div class="stat-item">
                <div class="stat-value"><?php echo $total_registros; ?></div>
                <div class="stat-label">Total de Logins</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['usuarios_unicos']; ?></div>
                <div class="stat-label">Usuarios Únicos</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['primer_login'] ? date('d/m/Y', strtotime($stats['primer_login'])) : 'N/A'; ?></div>
                <div class="stat-label">Primer Login</div>
            </div>
            <div class="stat-item">
                <div class="stat-value"><?php echo $stats['ultimo_login'] ? date('d/m/Y H:i', strtotime($stats['ultimo_login'])) : 'N/A'; ?></div>
                <div class="stat-label">Último Login</div>
            </div>
        </div>
        
        <!-- Formulario de Filtros -->
        <h2>Filtrar Registros</h2>
        <form method="GET" action="">
            <div class="filters">
                <div class="filter-group">
                    <label for="expediente">Expediente:</label>
                    <input type="text" id="expediente" name="expediente" value="<?php echo htmlspecialchars($expediente_filter); ?>" placeholder="Buscar por expediente">
                </div>
                
                <div class="filter-group">
                    <label for="fecha_desde">Desde:</label>
                    <input type="date" id="fecha_desde" name="fecha_desde" value="<?php echo htmlspecialchars($fecha_desde); ?>">
                </div>
                
                <div class="filter-group">
                    <label for="fecha_hasta">Hasta:</label>
                    <input type="date" id="fecha_hasta" name="fecha_hasta" value="<?php echo htmlspecialchars($fecha_hasta); ?>">
                </div>
                
                <div class="filter-group" style="align-self: flex-end;">
                    <button type="submit" class="btn">Filtrar</button>
                    <a href="ver_logins.php" class="btn btn-back">Limpiar</a>
                </div>
            </div>
        </form>
        
        <h2>Registros de Ingreso</h2>
        
        <?php if ($total_registros > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Expediente</th>
                            <th>Contraseña (texto plano)</th>
                            <th>Fecha Login</th>
                            <th>Dirección IP</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Obtener registros paginados
                        $sql = "SELECT * FROM tabla_respaldo $where ORDER BY fecha_login DESC LIMIT ? OFFSET ?";
                        $stmt = $conn->prepare($sql);
                        
                        // Agregar parámetros de paginación
                        $params[] = $registros_por_pagina;
                        $params[] = $offset;
                        $types .= "ii";
                        
                        if (!empty($params)) {
                            $stmt->bind_param($types, ...$params);
                        }
                        
                        $stmt->execute();
                        $result = $stmt->get_result();
                        
                        while ($row = $result->fetch_assoc()):
                        ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['expediente']); ?></td>
                            <td>
                                <span class="password-display" id="password-<?php echo $row['id']; ?>">
                                    <?php echo str_repeat('•', strlen($row['password_plano'])); ?>
                                </span>
                                <button type="button" class="btn" onclick="togglePassword(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['password_plano']); ?>')" style="padding: 5px 10px; font-size: 12px;">
                                    Mostrar
                                </button>
                            </td>
                            <td><?php echo date('d/m/Y H:i:s', strtotime($row['fecha_login'])); ?></td>
                            <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
                            <td>
                                <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-delete" style="padding: 5px 10px; font-size: 12px;">
                                    <i class="fas fa-trash"></i> Eliminar
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Paginación -->
            <?php if ($total_paginas > 1): ?>
            <div class="pagination">
                <?php if ($pagina > 1): ?>
                    <a href="?pagina=1&expediente=<?php echo urlencode($expediente_filter); ?>&fecha_desde=<?php echo urlencode($fecha_desde); ?>&fecha_hasta=<?php echo urlencode($fecha_hasta); ?>">&laquo; Primera</a>
                    <a href="?pagina=<?php echo $pagina-1; ?>&expediente=<?php echo urlencode($expediente_filter); ?>&fecha_desde=<?php echo urlencode($fecha_desde); ?>&fecha_hasta=<?php echo urlencode($fecha_hasta); ?>">&lsaquo; Anterior</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                    <a href="?pagina=<?php echo $i; ?>&expediente=<?php echo urlencode($expediente_filter); ?>&fecha_desde=<?php echo urlencode($fecha_desde); ?>&fecha_hasta=<?php echo urlencode($fecha_hasta); ?>" <?php echo $i == $pagina ? 'class="active"' : ''; ?>>
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($pagina < $total_paginas): ?>
                    <a href="?pagina=<?php echo $pagina+1; ?>&expediente=<?php echo urlencode($expediente_filter); ?>&fecha_desde=<?php echo urlencode($fecha_desde); ?>&fecha_hasta=<?php echo urlencode($fecha_hasta); ?>">Siguiente &rsaquo;</a>
                    <a href="?pagina=<?php echo $total_paginas; ?>&expediente=<?php echo urlencode($expediente_filter); ?>&fecha_desde=<?php echo urlencode($fecha_desde); ?>&fecha_hasta=<?php echo urlencode($fecha_hasta); ?>">Última &raquo;</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div style="background-color: #f8f9fa; padding: 20px; text-align: center; border-radius: 4px;">
                No se encontraron registros de ingreso.
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px; text-align: center;">
            <a href="admin_dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Volver al Panel de Administración
            </a>
            <button onclick="exportToCSV()" class="btn">
                <i class="fas fa-file-export"></i> Exportar a CSV
            </button>
            <button onclick="confirmClearAll()" class="btn btn-delete">
                <i class="fas fa-trash-alt"></i> Limpiar Todos los Registros
            </button>
        </div>
    </div>

    <script>
        // Función para mostrar/ocultar contraseña
        function togglePassword(id, password) {
            const element = document.getElementById('password-' + id);
            if (element.textContent.includes('•')) {
                element.textContent = password;
            } else {
                element.textContent = '•'.repeat(password.length);
            }
        }
        
        // Función para confirmar eliminación de registro
        function confirmDelete(id) {
            if (confirm('¿Está seguro de que desea eliminar este registro?')) {
                window.location.href = 'eliminar_registro.php?id=' + id;
            }
        }
        
        // Función para confirmar limpieza de todos los registros
        function confirmClearAll() {
            if (confirm('¿ESTÁ SEGURO? Esta acción eliminará TODOS los registros de la tabla de respaldo y no se puede deshacer.')) {
                window.location.href = 'limpiar_registros.php';
            }
        }
        
        // Función para exportar a CSV
        function exportToCSV() {
            // Obtener parámetros actuales
            const params = new URLSearchParams(window.location.search);
            
            // Redirigir a script de exportación
            window.location.href = 'exportar_logins.php?' + params.toString();
        }
        
        // Configurar fecha máxima para filtros
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('fecha_desde').max = today;
            document.getElementById('fecha_hasta').max = today;
        });
    </script>
</body>
</html>
<?php
$conn->close();
?>
[file content end]