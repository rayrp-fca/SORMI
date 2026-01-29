<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$error = null;
$success = null;
$alumnos_sin_grupo = [];
$grupos_existentes = [];

try {
    // Obtener alumnos sin grupo asignado (grupo vacío o NULL)
    $stmt = $conn->query("
        SELECT id, expediente, nombres, apellidos, semestre, nivel_ingles 
        FROM alumnos 
        WHERE grupo IS NULL OR grupo = ''
        ORDER BY nombres, apellidos
    ");
    $alumnos_sin_grupo = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener grupos existentes (distintos de NULL y vacío)
    $stmt = $conn->query("
        SELECT DISTINCT grupo 
        FROM alumnos 
        WHERE grupo IS NOT NULL AND grupo != ''
        ORDER BY grupo
    ");
    $grupos_existentes = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Procesar el formulario si se envió
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $alumnos_asignados = $_POST['alumnos'] ?? [];
        $nuevo_grupo = trim($_POST['nuevo_grupo'] ?? '');

        if (empty($alumnos_asignados)) {
            $error = "No se seleccionaron alumnos para asignar.";
        } else {
            $conn->beginTransaction();
            
            try {
                foreach ($alumnos_asignados as $alumno_id => $grupo) {
                    // Si se seleccionó "Crear nuevo grupo" y se proporcionó un nombre
                    if ($grupo === 'NUEVO_GRUPO' && !empty($nuevo_grupo)) {
                        $grupo = $nuevo_grupo;
                    }
                    
                    // Actualizar el grupo del alumno
                    $stmt = $conn->prepare("UPDATE alumnos SET grupo = ? WHERE id = ?");
                    $stmt->execute([$grupo, $alumno_id]);
                }
                
                $conn->commit();
                $success = "Grupos asignados correctamente.";
                
                // Actualizar la lista de alumnos sin grupo
                $stmt = $conn->query("
                    SELECT id, expediente, nombres, apellidos, semestre, nivel_ingles 
                    FROM alumnos 
                    WHERE grupo IS NULL OR grupo = ''
                    ORDER BY nombres, apellidos
                ");
                $alumnos_sin_grupo = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
            } catch (PDOException $e) {
                $conn->rollBack();
                $error = "Error al asignar grupos: " . $e->getMessage();
            }
        }
    }
} catch (PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignar Grupos</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: rgb(44, 78, 80);
            --secondary-color: rgb(35, 168, 178);
            --light-color: #ecf0f1;
            --dark-color: rgb(28, 105, 109);
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
        }
        
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f6f8;
        }
        
        .header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .sidebar {
            background-color: var(--dark-color);
            color: white;
            width: 250px;
            height: 100vh;
            position: fixed;
            padding-top: 1rem;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 1rem;
        }
        
        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            border-bottom: 1px solid #eee;
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.25rem;
            color: var(--primary-color);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        th, td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }
        
        th {
            background-color: var(--light-color);
            font-weight: bold;
        }
        
        .error-message {
            color: var(--danger-color);
            background-color: #fadbd8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--danger-color);
        }
        
        .success-message {
            color: var(--success-color);
            background-color: #dff0d8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--success-color);
        }
        
        select {
            padding: 0.5rem;
            border-radius: 4px;
            border: 1px solid #ddd;
            width: 100%;
        }
        
        .submit-btn {
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            margin-top: 1rem;
            transition: background-color 0.3s;
        }
        
        .submit-btn:hover {
            background-color: var(--dark-color);
        }
        
        .logout-btn {
            color: white;
            text-decoration: none;
        }
        
        .nav-link {
            display: block;
            color: white;
            padding: 0.75rem 1rem;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .nav-link:hover {
            background-color: rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background-color: var(--secondary-color);
        }
        
        .nav-link i {
            margin-right: 0.5rem;
        }
        
        .back-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--secondary-color);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .back-btn:hover {
            background-color: var(--dark-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        input[type="text"] {
            padding: 0.5rem;
            border-radius: 4px;
            border: 1px solid #ddd;
            width: 100%;
            margin-top: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="header">
        <div>Panel de Administración</div>
        <div>
            <span>Bienvenido, <?php echo htmlspecialchars($_SESSION['admin_nombre'] ?? 'Administrador'); ?></span>
            <a href="admin_logout.php" class="logout-btn" style="margin-left: 1rem;">
                <i class="fas fa-sign-out-alt"></i> Salir
            </a>
        </div>
    </div>
    
    <div class="sidebar">
        <a href="admin_dashboard.php" class="nav-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="bitacora_alumnos.php" class="nav-link">
            <i class="fas fa-history"></i> Bitácora de Alumnos
        </a>
        <a href="alumnos_por_grupo.php" class="nav-link">
            <i class="fas fa-users"></i> Alumnos por Grupo
        </a>
        <a href="asignar_grupos.php" class="nav-link active">
            <i class="fas fa-users-cog"></i> Asignar Grupos
        </a>
        <a href="generar_listas.php" class="nav-link">
            <i class="fas fa-print"></i> Generar Listas
        </a>
        <a href="admin_usuarios.php" class="nav-link">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Asignar Grupos a Alumnos</h1>
        
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($alumnos_sin_grupo)): ?>
            <div class="card">
                <div class="card-header">Todos los alumnos tienen grupo asignado</div>
                <p>No hay alumnos sin grupo asignado en este momento.</p>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    Alumnos sin grupo asignado (<?php echo count($alumnos_sin_grupo); ?>)
                </div>
                
                <form method="POST">
                    <table>
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>Nombre Completo</th>
                                <th>Semestre</th>
                                <th>Nivel Inglés</th>
                                <th>Grupo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alumnos_sin_grupo as $alumno): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($alumno['expediente']); ?></td>
                                <td><?php echo htmlspecialchars($alumno['nombres'] . ' ' . htmlspecialchars($alumno['apellidos'])); ?></td>
                                <td><?php echo htmlspecialchars($alumno['semestre']); ?></td>
                                <td><?php echo htmlspecialchars($alumno['nivel_ingles'] ?? 'N/A'); ?></td>
                                <td>
                                    <select name="alumnos[<?php echo $alumno['id']; ?>]" required>
                                        <option value="">Seleccionar grupo</option>
                                        <?php foreach ($grupos_existentes as $grupo): ?>
                                            <option value="<?php echo htmlspecialchars($grupo); ?>"><?php echo htmlspecialchars($grupo); ?></option>
                                        <?php endforeach; ?>
                                        <option value="NUEVO_GRUPO">[Crear nuevo grupo]</option>
                                    </select>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div style="margin-top: 1rem;">
                        <label for="nuevo_grupo">Nombre para nuevo grupo (si aplica):</label>
                        <input type="text" id="nuevo_grupo" name="nuevo_grupo" placeholder="Ej: A1, B2, etc.">
                    </div>
                    
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-save"></i> Guardar Asignaciones
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Botón de regresar -->
    <a href="admin_dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Regresar
    </a>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Manejar selección de "Crear nuevo grupo"
            document.querySelectorAll('select[name^="alumnos"]').forEach(select => {
                select.addEventListener('change', function() {
                    if (this.value === 'NUEVO_GRUPO') {
                        const nuevoGrupo = prompt("Ingrese el nombre del nuevo grupo:");
                        if (nuevoGrupo) {
                            document.getElementById('nuevo_grupo').value = nuevoGrupo;
                            this.value = nuevoGrupo;
                        } else {
                            this.value = '';
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>