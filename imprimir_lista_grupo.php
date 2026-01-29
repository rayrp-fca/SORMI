<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['es_admin']) || $_SESSION['es_admin'] !== true) {
    header("Location: admin_login.php");
    exit();
}

$grupo = $_GET['grupo'] ?? '';
$tipo = $_GET['tipo'] ?? 'ingles';

try {
    // Determinar la columna del grupo según el tipo
    $columna_grupo = '';
    switch ($tipo) {
        case 'taller': $columna_grupo = 'grupo_taller'; break;
        case 'deporte': $columna_grupo = 'grupo_deportes'; break;
        default: $columna_grupo = 'grupo'; break;
    }

    // Obtener alumnos del grupo
    $stmt = $conn->prepare("
        SELECT expediente, nombres, apellidos, semestre, nivel_ingles 
        FROM alumnos 
        WHERE $columna_grupo = ? 
        ORDER BY nombres, apellidos
    ");
    $stmt->execute([$grupo]);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Determinar nombre del grupo para mostrar
    $nombre_grupo = ($tipo == 'ingles') ? "$grupo" : $grupo;
    
    // Determinar tipo de grupo para mostrar
    switch ($tipo) {
        case 'taller': $tipo_grupo = 'Taller'; break;
        case 'deporte': $tipo_grupo = 'Deporte'; break;
        default: $tipo_grupo = 'Inglés'; break;
    }
} catch(PDOException $e) {
    die("Error al obtener datos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista del Grupo <?php echo htmlspecialchars($nombre_grupo); ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
        .header { display: flex; justify-content: center; align-items: center; margin-bottom: 20px; }
        .logo { height: 80px; margin: 0 20px; }
        h1, h2 { text-align: center; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        @page { size: auto; margin: 5mm; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            .header { margin-top: 0; }
        }
    </style>
</head>
<body>
    <div class="header">
        <img src="img/logo_universidad.jpeg" alt="UAQ" class="logo">
        <img src="img/logo_fca.jpeg" alt="FCA" class="logo">
    </div>
    
    <h1>Universidad Autónoma de Querétaro</h1>
    <h1>Facultad de Contaduría y Administración</h1>
    <h2>Lista del Grupo <?php echo htmlspecialchars($nombre_grupo); ?> (<?php echo $tipo_grupo; ?>)</h2>
    
    <p><strong>Total de alumnos:</strong> <?php echo count($alumnos); ?></p>

    <p><strong>Listas provisionales en espera de las oficiales proporcionadas de Portal UAQ</strong></p>
    
    <?php if (!empty($alumnos)): ?>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Expediente</th>
                <th>Nombre Completo</th>
                <th>Semestre</th>
                <th>
                    <?php 
                    if ($tipo == 'deporte') {
                        echo 'Nivel de Deporte';
                    } elseif ($tipo == 'taller') {
                        echo 'Nivel de Taller';
                    } else {
                        echo 'Nivel Inglés';
                    }
                    ?>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($alumnos as $i => $alumno): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td><?php echo htmlspecialchars($alumno['expediente']); ?></td>
                <td><?php echo htmlspecialchars($alumno['apellidos'] . ' ' . $alumno['nombres']); ?></td>
                <td><?php echo htmlspecialchars($alumno['semestre']); ?></td>
                <td>
                    <?php  
                        if ($tipo == 'deporte') {
                            echo htmlspecialchars($alumno['semestre'] ?? 'N/A');
                        } elseif ($tipo == 'taller') {
                            echo htmlspecialchars($alumno['semestre'] ?? 'N/A');
                        } else {
                            echo htmlspecialchars($alumno['nivel_ingles'] ?? 'N/A');
                        }
                    ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No hay alumnos registrados en este grupo.</p>
    <?php endif; ?>
    
    <div class="no-print" style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()">Imprimir</button>
        <a href="generar_listas.php" class="btn-cerrar" style="text-decoration: none;">
            <button>Cerrar</button>
        </a>
    </div>
    <script>
        window.onload = function() {
            window.print();
            window.onafterprint = function() {
                setTimeout(function() {
                    window.close();
                }, 500);
            };
        };
    </script>
</body>
</html>