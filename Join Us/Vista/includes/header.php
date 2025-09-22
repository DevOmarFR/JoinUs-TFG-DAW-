<?php
/**
 * Componente Header - Join Us
 *
 * Este archivo implementa el encabezado común para todas las páginas de la aplicación.
 * Incluye la barra de navegación principal, menús de usuario, notificaciones y enlaces
 * a las principales funcionalidades de la aplicación.
 *
 * El header se adapta dinámicamente al estado de autenticación del usuario:
 * - Para usuarios no autenticados: muestra enlaces de inicio de sesión y registro
 * - Para usuarios autenticados: muestra menú completo con acceso a grupos, eventos, etc.
 */

/**
 * Gestión de sesiones
 * 
 * Se inicia la sesión si no está activa para acceder a los datos del usuario
 * y poder mostrar contenido personalizado en la barra de navegación
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php if (isset($titulo_pagina)) { echo $titulo_pagina; } else { echo 'Join Us - Conectando Personas'; } ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <?php
    // Determinar la ruta base para los archivos CSS
    $base_url = '';
    if (strpos($_SERVER['REQUEST_URI'], '/TFG/Join%20Us/') !== false || 
        strpos($_SERVER['REQUEST_URI'], '/TFG/Join Us/') !== false) {
        $base_url = '/TFG/Join%20Us/';
    }
    ?>
    <!-- Cargar el archivo CSS principal que contiene todos los estilos -->
    <link rel="stylesheet" href="<?= $base_url ?>CSS/style.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <header>
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
            <div class="container">
                <a class="navbar-brand" href="index.php?page=<?php if (isset($_SESSION['usuario'])) { echo 'principal'; } else { echo 'inicio-sesion'; } ?>">
                    <i class="fas fa-users me-2"></i>Join Us
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                        aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <?php 
                    // Obtener la página actual
                    if (isset($_GET['page'])) {
                        $current_page = $_GET['page'];
                    } else {
                        $current_page = 'inicio-sesion';
                    }
                    ?>
                    <ul class="navbar-nav me-auto">
                        <?php if (isset($_SESSION['usuario'])): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php if ($current_page === 'crear-evento') { echo 'active'; } else { echo ''; } ?>" href="index.php?page=crear-evento">
                                <i class="fas fa-calendar-plus me-1"></i> Crear Evento
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php if ($current_page === 'crear-grupo') { echo 'active'; } else { echo ''; } ?>" href="index.php?page=crear-grupo">
                                <i class="fas fa-users me-1"></i> Crear Grupo
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php if ($current_page === 'grupos-publicos') { echo 'active'; } else { echo ''; } ?>" href="index.php?page=grupos-publicos">
                                <i class="fas fa-user-group me-1"></i> Grupos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php if ($current_page === 'invitaciones-pendientes') { echo 'active'; } else { echo ''; } ?>" href="index.php?page=invitaciones-pendientes">
                                <i class="fas fa-envelope me-1"></i> Invitaciones
                                <?php
                                // Mostrar un indicador si hay invitaciones pendientes
                                if (isset($_SESSION['usuario'])) {
                                    require_once __DIR__ . '/../../Config/Database.php';
                                    require_once __DIR__ . '/../../Modelo/Grupo.php';
                                    
                                    try {
                                        $database = new Database();
                                        $db = $database->connect();
                                        $grupo = new \Modelo\Grupo($db);
                                        $invitaciones = $grupo->obtenerInvitacionesPendientes($_SESSION['usuario']['id']);
                                        
                                        if (count($invitaciones) > 0) {
                                            echo '<span class="badge bg-danger rounded-pill ms-1">' . count($invitaciones) . '</span>';
                                        }
                                    } catch (PDOException $e) {
                                        // Silenciar errores en el header
                                    }
                                }
                                ?>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav">
                        <?php if (isset($_SESSION['usuario'])): ?>
                            <!-- Perfil de usuario -->
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle d-flex align-items-center position-relative" href="#" id="navbarDropdown" 
                                   role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-user-circle me-1"></i>
                                    <?= htmlspecialchars(explode(' ', $_SESSION['usuario']['nombre'])[0]) ?>
                                    <?php
                                    // Mostrar indicador de notificaciones no leídas
                                    require_once __DIR__ . '/../../Config/Database.php';
                                    require_once __DIR__ . '/../../Modelo/Notificacion.php';
                                    
                                    try {
                                        $database = new Database();
                                        $db = $database->connect();
                                        $notificacion = new \Modelo\Notificacion($db);
                                        $no_leidas = $notificacion->contarNoLeidas($_SESSION['usuario']['id']);
                                        
                                        if ($no_leidas > 0) {
                                            echo '<span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">'
                                                . $no_leidas . '</span>';
                                        }
                                    } catch (Exception $e) {
                                        // Silenciar errores en el header
                                    }
                                    ?>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                    <li><a class="dropdown-item" href="index.php?page=perfil">
                                        <i class="fas fa-user me-2"></i>Mi Perfil
                                    </a></li>
                                    <li><a class="dropdown-item" href="index.php?page=notificaciones">
                                        <i class="fas fa-bell me-2"></i>Notificaciones
                                        <?php
                                        // Mostrar contador de notificaciones no leídas
                                        require_once __DIR__ . '/../../Config/Database.php';
                                        require_once __DIR__ . '/../../Modelo/Notificacion.php';
                                        
                                        try {
                                            $database = new Database();
                                            $db = $database->connect();
                                            $notificacion = new \Modelo\Notificacion($db);
                                            $no_leidas = $notificacion->contarNoLeidas($_SESSION['usuario']['id']);
                                            
                                            if ($no_leidas > 0) {
                                                echo '<span class="badge bg-danger rounded-pill ms-1">' . $no_leidas . '</span>';
                                            }
                                        } catch (Exception $e) {
                                            // Silenciar errores en el header
                                        }
                                        ?>
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="index.php?page=logout">
                                        <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
                                    </a></li>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link <?php
                                    if ($current_page === 'inicio-sesion') {
                                        echo 'active';
                                    } else {
                                        echo '';
                                    }
                                ?>" href="index.php?page=inicio-sesion">
                                    <i class="fas fa-sign-in-alt me-1"></i>Iniciar Sesión
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?php
                                    if ($current_page === 'registro') {
                                        echo 'active';
                                    } else {
                                        echo '';
                                    }
                                ?>" href="index.php?page=registro">
                                    <i class="fas fa-user-plus me-1"></i>Registrarse
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <main class="flex-grow-1">
        <!-- Contenido de la página se insertará aquí -->
