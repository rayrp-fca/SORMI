<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

// Inicializar todas las variables
$error = null;
$grupos_ingles = [];
$grupos_talleres = [];
$grupos_deportes = [];
$alumnos = [];
$tipo_grupo = '';
$grupo_seleccionado = null;

try {
    // Obtener todos los grupos únicos de inglés directamente de la tabla alumnos
    $stmt = $conn->query("
        SELECT grupo as nombre, COUNT(*) as alumnos_count
        FROM alumnos 
        WHERE grupo IS NOT NULL AND grupo != ''
        GROUP BY grupo
        ORDER BY grupo
    ");
    $grupos_ingles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener grupos únicos de talleres
    $stmt = $conn->query("SELECT DISTINCT grupo_taller FROM alumnos WHERE grupo_taller IS NOT NULL AND grupo_taller != '' ORDER BY grupo_taller");
    $grupos_talleres = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // Obtener grupos únicos de deportes
    $stmt = $conn->query("SELECT DISTINCT grupo_deportes FROM alumnos WHERE grupo_deportes IS NOT NULL AND grupo_deportes != '' ORDER BY grupo_deportes");
    $grupos_deportes = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // Si se selecciona un grupo, obtener sus alumnos
    if (isset($_GET['grupo_id']) && isset($_GET['tipo'])) {
        $grupo_id = $_GET['grupo_id'];
        $tipo_grupo = $_GET['tipo'];
        
        if ($tipo_grupo == 'ingles') {
            // Alumnos de inglés (usando nombres y apellidos por separado)
            $stmt = $conn->prepare("
                SELECT id, expediente, nombres, apellidos, email, semestre, nivel_ingles
                FROM alumnos
                WHERE grupo = ?
                ORDER BY nombres, apellidos
            ");
            $stmt->execute([$grupo_id]);
            $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Detalles del grupo de inglés
            $grupo_seleccionado = [
                'nombre' => $grupo_id,
                'dias' => 'Por definir',
                'horario_completo' => 'Por definir',
                'maestro' => 'Por definir',
                'tipo' => 'Inglés'
            ];
            
        } elseif ($tipo_grupo == 'taller') {
            // Alumnos de taller
            $stmt = $conn->prepare("
                SELECT id, expediente, nombres, apellidos, email, semestre, nivel_ingles
                FROM alumnos
                WHERE grupo_taller = ?
                ORDER BY nombres, apellidos
            ");
            $stmt->execute([$grupo_id]);
            $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $grupo_seleccionado = [
                'nombre' => $grupo_id,
                'dias' => 'Por definir',
                'horario_completo' => 'Por definir',
                'maestro' => 'Por definir',
                'tipo' => 'Taller'
            ];
            
        } elseif ($tipo_grupo == 'deporte') {
            // Alumnos de deporte
            $stmt = $conn->prepare("
                SELECT id, expediente, nombres, apellidos, email, semestre, nivel_ingles
                FROM alumnos
                WHERE grupo_deportes = ?
                ORDER BY nombres, apellidos
            ");
            $stmt->execute([$grupo_id]);
            $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $grupo_seleccionado = [
                'nombre' => $grupo_id,
                'dias' => 'Por definir',
                'horario_completo' => 'Por definir',
                'maestro' => 'Por definir',
                'tipo' => 'Deporte'
            ];
        }
    }
} catch(PDOException $e) {
    $error = "Error al obtener datos: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupos y Alumnos</title>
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
        
        .print-btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            margin-bottom: 1rem;
        }
        
        .print-btn:hover {
            background-color: var(--dark-color);
        }
        
        .grupos-container {
            display: flex;
            gap: 2rem;
        }
        
        .grupos-list {
            flex: 1;
        }
        
        .alumnos-list {
            flex: 2;
        }
        
        .grupo-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 1rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .grupo-card:hover {
            transform: translateY(-2px);
        }
        
        .grupo-card.active {
            border-left: 4px solid var(--secondary-color);
        }
        
        .grupo-nombre {
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .grupo-info {
            font-size: 0.9rem;
            color: #555;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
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
        
        .tabs {
            display: flex;
            margin-bottom: 1rem;
            border-bottom: 1px solid #ddd;
        }
        
        .tab {
            padding: 0.5rem 1rem;
            cursor: pointer;
            border-bottom: 3px solid transparent;
        }
        
        .tab.active {
            border-bottom-color: var(--secondary-color);
            font-weight: bold;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .error-message {
            color: var(--danger-color);
            background-color: #fadbd8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid var(--danger-color);
        }
        
        .info-message {
            color: #2980b9;
            background-color: #d6eaf8;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid #2980b9;
        }
        
        .grupo-detalles {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .grupo-detalles p {
            margin: 0.5rem 0;
        }
        
        @media print {
            .no-print {
                display: none;
            }
            
            body {
                font-size: 12pt;
                background: white;
            }
            
            .header, .sidebar {
                display: none;
            }
            
            .main-content {
                margin-left: 0;
                padding: 0;
            }
            
            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
            
            .print-btn {
                display: none;
            }
            
            .tabs, .tab {
                display: none;
            }
            
            .tab-content {
                display: block !important;
            }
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
        <a href="admin_grupos.php" class="nav-link active">
            <i class="fas fa-users"></i> Grupos y Alumnos
        </a>
        <a href="admin_usuarios.php" class="nav-link">
            <i class="fas fa-users-cog"></i> Administradores
        </a>
    </div>
    
    <div class="main-content">
        <h1>Grupos y Alumnos</h1>
        
        <?php if (!empty($error)): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" data-tab="ingles">Grupos de Inglés</div>
            <div class="tab" data-tab="talleres">Talleres</div>
            <div class="tab" data-tab="deportes">Deportes</div>
        </div>
        
        <div class="tab-content active" id="tab-ingles">
            <div class="grupos-container">
                <div class="grupos-list">
                    <h2>Grupos de Inglés</h2>
                    <?php if (!empty($grupos_ingles)): ?>
                        <?php foreach ($grupos_ingles as $grupo): ?>
                            <a href="?grupo_id=<?php echo urlencode($grupo['nombre']); ?>&tipo=ingles">
                                <div class="grupo-card <?php echo (isset($_GET['grupo_id']) && $_GET['grupo_id'] == $grupo['nombre'] && isset($_GET['tipo']) && $_GET['tipo'] == 'ingles') ? 'active' : ''; ?>">
                                    <div class="grupo-nombre">Grupo <?php echo htmlspecialchars($grupo['nombre']); ?></div>
                                    <div class="grupo-info">
                                        <div>Alumnos: <?php echo $grupo['alumnos_count']; ?></div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="info-message">
                            <i class="fas fa-info-circle"></i> No hay grupos de inglés registrados.
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_GET['grupo_id']) && isset($_GET['tipo']) && $_GET['tipo'] == 'ingles'): ?>
                <div class="alumnos-list">
                    <h2>Alumnos en Grupo <?php echo htmlspecialchars($grupo_seleccionado['nombre'] ?? ''); ?></h2>
                    
                    <div class="grupo-detalles">
                        <p><strong>Tipo:</strong> Inglés</p>
                    </div>
                    
                    <button class="print-btn no-print" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir Lista
                    </button>
                    
                    <table class="card">
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Semestre</th>
                                <th>Nivel Inglés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($alumnos)): ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alumno['expediente'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars(($alumno['nombres'] ?? '') . ' ' . ($alumno['apellidos'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['email'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['semestre'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['nivel_ingles'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">No hay alumnos registrados en este grupo</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="tab-content" id="tab-talleres">
            <div class="grupos-container">
                <div class="grupos-list">
                    <h2>Talleres</h2>
                    <?php if (!empty($grupos_talleres)): ?>
                        <?php foreach ($grupos_talleres as $grupo): ?>
                            <a href="?grupo_id=<?php echo urlencode($grupo); ?>&tipo=taller">
                                <div class="grupo-card <?php echo (isset($_GET['grupo_id']) && $_GET['grupo_id'] == $grupo && isset($_GET['tipo']) && $_GET['tipo'] == 'taller') ? 'active' : ''; ?>">
                                    <div class="grupo-nombre"><?php echo htmlspecialchars($grupo); ?></div>
                                    <div class="grupo-info">
                                        <div>Tipo: Taller</div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="info-message">
                            <i class="fas fa-info-circle"></i> No hay talleres registrados.
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_GET['grupo_id']) && isset($_GET['tipo']) && $_GET['tipo'] == 'taller'): ?>
                <div class="alumnos-list">
                    <h2>Alumnos en <?php echo htmlspecialchars($grupo_seleccionado['nombre'] ?? ''); ?></h2>
                    
                    <div class="grupo-detalles">
                        <p><strong>Tipo:</strong> Taller</p>
                    </div>
                    
                    <button class="print-btn no-print" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir Lista
                    </button>
                    
                    <table class="card">
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Semestre</th>
                                <th>Nivel Inglés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($alumnos)): ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alumno['expediente'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars(($alumno['nombres'] ?? '') . ' ' . ($alumno['apellidos'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['email'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['semestre'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['nivel_ingles'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">No hay alumnos registrados en este taller</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="tab-content" id="tab-deportes">
            <div class="grupos-container">
                <div class="grupos-list">
                    <h2>Deportes</h2>
                    <?php if (!empty($grupos_deportes)): ?>
                        <?php foreach ($grupos_deportes as $grupo): ?>
                            <a href="?grupo_id=<?php echo urlencode($grupo); ?>&tipo=deporte">
                                <div class="grupo-card <?php echo (isset($_GET['grupo_id']) && $_GET['grupo_id'] == $grupo && isset($_GET['tipo']) && $_GET['tipo'] == 'deporte') ? 'active' : ''; ?>">
                                    <div class="grupo-nombre"><?php echo htmlspecialchars($grupo); ?></div>
                                    <div class="grupo-info">
                                        <div>Tipo: Deporte</div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="info-message">
                            <i class="fas fa-info-circle"></i> No hay deportes registrados.
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_GET['grupo_id']) && isset($_GET['tipo']) && $_GET['tipo'] == 'deporte'): ?>
                <div class="alumnos-list">
                    <h2>Alumnos en <?php echo htmlspecialchars($grupo_seleccionado['nombre'] ?? ''); ?></h2>
                    
                    <div class="grupo-detalles">
                        <p><strong>Tipo:</strong> Deporte</p>
                    </div>
                    
                    <button class="print-btn no-print" onclick="window.print()">
                        <i class="fas fa-print"></i> Imprimir Lista
                    </button>
                    
                    <table class="card">
                        <thead>
                            <tr>
                                <th>Expediente</th>
                                <th>Nombre Completo</th>
                                <th>Email</th>
                                <th>Semestre</th>
                                <th>Nivel Inglés</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($alumnos)): ?>
                                <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alumno['expediente'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars(($alumno['nombres'] ?? '') . ' ' . ($alumno['apellidos'] ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['email'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['semestre'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['nivel_ingles'] ?? ''); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">No hay alumnos registrados en este deporte</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remove active class from all tabs and contents
                    document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                    
                    // Add active class to clicked tab and corresponding content
                    this.classList.add('active');
                    const tabId = this.getAttribute('data-tab');
                    document.getElementById(`tab-${tabId}`).classList.add('active');
                });
            });
        });
    </script>
</body>
</html>