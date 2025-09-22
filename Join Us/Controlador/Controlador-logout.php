<?php
/**
 * Controlador de Cierre de Sesión - Join Us
 *
 * Este controlador maneja el proceso de cierre de sesión (logout) de usuarios.
 * Realiza las siguientes operaciones:
 * 1. Inicialización de la sesión actual si no está iniciada
 * 2. Eliminación de todas las variables de sesión
 * 3. Destrucción completa de la sesión
 * 4. Redirección a la página de inicio de sesión
 */

/**
 * Inicialización de la sesión
 * 
 * Se asegura que la sesión esté iniciada antes de intentar destruirla.
 * Esto es necesario porque no se puede destruir una sesión que no está activa.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Eliminación de variables de sesión
 * 
 * Se vacian todas las variables almacenadas en la sesión actual
 * asignando un array vacío a $_SESSION. Esto elimina toda la información
 * del usuario que estaba almacenada, como ID, nombre, email, etc.
 */
$_SESSION = array();

/**
 * Eliminación de cookies de sesión (opcional)
 * 
 * El siguiente código comentado permite eliminar también la cookie de sesión
 * del navegador del usuario. Esto proporciona una limpieza más completa,
 * pero generalmente no es necesario ya que session_destroy() es suficiente.
 */
/*
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
*/

/**
 * Destrucción de la sesión
 * 
 * Se destruye completamente la sesión actual, eliminando toda la información
 * asociada a ella en el servidor. Esto completa el proceso de cierre de sesión.
 */
session_destroy();

/**
 * Redirección
 * 
 * Se redirige al usuario a la página de inicio de sesión para que pueda
 * autenticarse nuevamente si lo desea. Esta es la práctica estándar
 * después de un cierre de sesión exitoso.
 */
header('Location: index.php?page=inicio-sesion');
exit();
