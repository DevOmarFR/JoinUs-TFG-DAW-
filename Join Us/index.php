<?php
session_start();

// Incluir configuración de la base de datos
require_once 'Config/Database.php';

// Inicializar la conexión a la base de datos
try {
    $database = new Database();
    $db = $database->connect();
} catch (Exception $e) {
    die("Error al conectar con la base de datos: " . $e->getMessage());
}

// Obtener la página solicitada
// Determinar la página a mostrar
if (isset($_GET['page'])) {
    $page = $_GET['page'];
} else {
    $page = 'inicio-sesion';
}

// Manejar la solicitud
switch ($page) {
    case 'inicio-sesion':
        require_once 'Vista/inicio-sesion.php';
        break;
    case 'login':
        // Incluir el controlador de login
        require_once 'Controlador/Controlador-login.php';
        break;
    case 'perfil':
        require_once 'Vista/perfil.php';
        break;
    case 'crear-grupo':
        require_once 'Vista/crear-grupo.php';
        break;
    case 'crear-evento':
        require_once 'Vista/crear-evento.php';
        break;
    case 'logout':
        require_once 'Controlador/Controlador-logout.php';
        break;
    case 'procesar-grupo':
        require_once 'Controlador/Controlador-procesar-grupo.php';
        break;
    case 'procesar-evento':
        require_once 'Controlador/Controlador-procesar-evento.php';
        break;
    case 'obtener-eventos-calendario':
        require_once 'Controlador/Controlador-obtener-eventos-calendario.php';
        break;
    case 'limpiar-eventos-pasados':
        require_once 'Controlador/Controlador-limpiar-eventos-pasados.php';
        break;
    case 'grupos-publicos':
        require_once 'Vista/grupos-publicos.php';
        break;
    case 'unirse-grupo':
        require_once 'Controlador/Controlador-unirse-grupo.php';
        break;
    case 'solicitar-unirse-grupo':
        require_once 'Controlador/Controlador-solicitar-unirse-grupo.php';
        break;
    case 'invitar-usuarios':
        require_once 'Vista/invitar-usuarios.php';
        break;
    case 'procesar-invitacion':
        require_once 'Controlador/Controlador-procesar-invitacion.php';
        break;
    case 'invitaciones-pendientes':
        require_once 'Vista/invitaciones-pendientes.php';
        break;
    case 'responder-invitacion':
        require_once 'Controlador/Controlador-responder-invitacion.php';
        break;
    case 'responder-solicitud':
        require_once 'Controlador/Controlador-responder-solicitud.php';
        break;
    case 'procesar-solicitud':
        require_once 'Controlador/Controlador-procesar-solicitud.php';
        break;
    case 'detalle-grupo':
        require_once 'Vista/detalle-grupo.php';
        break;
    case 'hacer-administrador':
        require_once 'Controlador/Controlador-hacer-administrador.php';
        break;
    case 'quitar-administrador':
        require_once 'Controlador/Controlador-quitar-administrador.php';
        break;
    case 'eliminar-miembro':
        require_once 'Controlador/Controlador-eliminar-miembro.php';
        break;
    case 'obtener-notificaciones':
        require_once 'Controlador/Controlador-obtener-notificaciones.php';
        break;
    case 'marcar-notificacion-leida':
        require_once 'Controlador/Controlador-marcar-notificacion-leida.php';
        break;
    case 'notificaciones':
        require_once 'Vista/notificaciones.php';
        break;
    case 'salir-grupo':
        require_once 'Controlador/Controlador-salir-grupo.php';
        break;
    case 'eliminar-notificaciones-leidas':
        require_once 'Controlador/Controlador-eliminar-notificaciones-leidas.php';
        break;
    case 'editar-grupo':
        require_once 'Vista/editar-grupo.php';
        break;
    case 'editar-grupo-post':
        require_once 'Controlador/Controlador-editar-grupo.php';
        break;
    case 'evento':
        require_once 'Vista/evento.php';
        break;
    case 'grupo':
        require_once 'Vista/detalle-grupo.php';
        break;
    case 'editar-evento':
        require_once 'Vista/editar-evento.php';
        break;
    case 'editar-evento-post':
        require_once 'Controlador/Controlador-editar-evento.php';
        break;
    case 'eliminar-evento':
        require_once 'Controlador/Controlador-eliminar-evento.php';
        break;
    case 'actualizar-perfil':
        require_once 'Controlador/Controlador-actualizar-perfil.php';
        break;
    case 'cambiar-password':
        require_once 'Controlador/Controlador-cambiar-password.php';
        break;
    case 'registro':
        // Si es POST, procesar el formulario
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            require_once 'Controlador/Controlador-registro.php';
        } else {
            // Si es GET, mostrar el formulario
            require_once 'Vista/registrarse.php';
        }
        break;
    case 'principal':
        // Verificar si el usuario está autenticado
        if (!isset($_SESSION['usuario'])) {
            header('Location: /TFG/Join%20Us/index.php?page=inicio-sesion');
            exit;
        }
        require_once 'Vista/principal.php';
        break;
    case 'cerrar-sesion':
        session_destroy();
        header('Location: /TFG/Join%20Us/index.php?page=inicio-sesion');
        exit;
    default:
        // Redirigir a inicio de sesión si la página no existe
        header('Location: /TFG/Join%20Us/index.php?page=inicio-sesion');
        exit;
}
