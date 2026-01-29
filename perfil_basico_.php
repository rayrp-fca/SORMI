<?php
session_start();

// Verificar si el usuario está logueado
if (!isset($_SESSION['alumno_id'])) {
    header("Location: login.php");
    exit();
}

// Obtener datos del alumno desde la sesión
$alumno = [
    'expediente' => $_SESSION['expediente'],
    'apellidos' => $_SESSION['apellidos'],
    'nombres' => $_SESSION['nombres'],
    'email' => $_SESSION['email'],
    'carrera' => $_SESSION['carrera'],
    'semestre' => $_SESSION['semestre'],
    'nivel_ingles' => $_SESSION['nivel_ingles']
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - FCA UAQ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos base */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            background-color: #f4f4f4;
            color: #333;
            padding: 20px;
        }
        
        /* Encabezado */
        .header {
            background-color: #fff;
            padding: 20px 0;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-radius: 8px;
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
        
        h1 {
            color: rgb(5, 105, 110);
            text-align: center;
            margin-bottom: 10px;
            font-size: 24px;
        }
        
        /* Contenedor principal */
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        /* Encabezado del perfil */
        .profile-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .welcome-message {
            font-size: 18px;
            font-weight: bold;
            color: rgb(4, 115, 123);
        }
        
        .logout-btn {
            background-color: #d9534f;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.3s;
        }
        
        .logout-btn:hover {
            background-color: #c9302c;
        }
        
        /* Información del perfil */
        .profile-info {
            margin-top: 20px;
        }
        
        .info-row {
            display: flex;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .info-label {
            font-weight: bold;
            width: 200px;
            color: #555;
        }
        
        .info-value {
            flex: 1;
        }
        
        /* Mensajes */
        .success-message {
            background-color: #dff0d8;
            color: #3c763d;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 5px solid #3c763d;
        }
        
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            border-left: 5px solid #721c24;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .info-row {
                flex-direction: column;
                gap: 5px;
            }
            
            .info-label {
                width: 100%;
            }
            
            .logos {
                flex-direction: column;
                gap: 15px;
            }
        }
        
        /* Mensaje de horarios */
        .horario-mensaje {
            margin-top: 20px;
            padding: 10px;
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 4px;
            color: #856404;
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
        <h1>FCA - <?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></h1>
    </div>
    
    <div class="container">
        <?php
        if (isset($_GET['exito'])) {
            echo '<div class="success-message">'.htmlspecialchars($_GET['exito']).'</div>';
        }
        ?>
        
        <div class="profile-header">
            <div class="welcome-message">
                Mi perfil
            </div>
            <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
        </div>
        
        <div class="profile-info">
            <div class="info-row">
                <div class="info-label">Número de Expediente:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['expediente']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Nombre Completo:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Correo Electrónico:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['email']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Carrera:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['carrera']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Semestre:</div>
                <div class="info-value"><?php echo htmlspecialchars($alumno['semestre']); ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Nivel de Inglés:</div>
                <div class="info-value">Nivel <?php echo htmlspecialchars($alumno['nivel_ingles']); ?></div>
            </div>
        </div>
        
        <div class="horario-mensaje">
            <b><i><u><label for="horarios_cambios" style="color: #856404;">*Horarios sujetos a cambios sin previo aviso</label></u></i></b>
        </div>
    </div>
</body>
</html>