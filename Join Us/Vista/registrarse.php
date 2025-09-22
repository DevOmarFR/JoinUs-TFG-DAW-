<?php
/**
 * Página de registro de usuarios - Join Us
 * 
 * Este archivo gestiona el formulario de registro de nuevos usuarios.
 * Implementa validaciones de datos, manejo de errores y persistencia de valores
 * entre peticiones para mejorar la experiencia de usuario.
 * 
 * La vista incluye validación de campos, verificación de unicidad de email y teléfono,
 * y redirección automática a la página principal tras un registro exitoso.
 */

// Verificación de sesión activa
// Si existe una sesión de usuario, se redirecciona a la página principal
// para evitar registros innecesarios
if (isset($_SESSION['usuario'])) {
    header('Location: index.php?page=principal');
    exit(); // Detiene la ejecución del script tras la redirección
}

// Recuperación de mensajes de error de intentos previos de registro
// Este bloque gestiona la persistencia de errores entre peticiones HTTP
// permitiendo mostrar al usuario los problemas encontrados en el formulario
if (isset($_SESSION['errores_registro'])) {
    $errores_registro = $_SESSION['errores_registro'];
} else {
    $errores_registro = []; // Array vacío por defecto si no hay errores
}

// Gestión de mensajes de éxito tras un registro correcto
// Permite mostrar confirmaciones al usuario tras completar el proceso
if (isset($_SESSION['mensaje_exito'])) {
    $mensaje_exito = $_SESSION['mensaje_exito'];
} else {
    $mensaje_exito = null; // Valor nulo por defecto
}

// Recuperación de valores previos para repoblar el formulario
// Mejora la experiencia de usuario al mantener los datos ya introducidos
// en caso de error, evitando que tenga que volver a escribirlos
if (isset($_SESSION['valores_registro'])) {
    $valores = $_SESSION['valores_registro'];
} else {
    // Estructura de datos inicial para el formulario vacío
    $valores = [
        'nombre' => '',
        'email' => '',
        'telefono' => ''
    ];
}

// Limpieza de variables de sesión para evitar duplicación de mensajes
// Esta operación es crucial para que los mensajes no se muestren repetidamente
// al recargar la página o navegar entre secciones
unset($_SESSION['errores_registro'], $_SESSION['mensaje_exito'], $_SESSION['valores_registro']);

// Definición del título de la página
// Este valor se utilizará en la etiqueta <title> del documento HTML
$titulo_pagina = "Registrarse - Join Us";

// Configuración de rutas para incluir componentes comunes
// Este bloque determina la ruta correcta para los archivos de cabecera y pie de página
// según el entorno de ejecución (desarrollo o producción)
$include_path = '';

// Detección del entorno mediante análisis de la URL
// Se consideran dos posibles formatos de URL para mayor compatibilidad
if (strpos($_SERVER['REQUEST_URI'], '/TFG/Join%20Us/') !== false || 
    strpos($_SERVER['REQUEST_URI'], '/TFG/Join Us/') !== false) {
    // Entorno de desarrollo local (XAMPP)
    $include_path = 'Vista/includes/';
} else {
    // Entorno de producción
    $include_path = 'Vista/includes/';
}

// Inclusión del encabezado común de la aplicación
// Este archivo contiene la barra de navegación, referencias a CSS y metadatos
include $include_path . 'header.php';
?>

    <!-- Estructura principal del formulario de registro -->
    <main class="flex-grow-1">
        <div class="container py-5">
            <!-- Estructura de rejilla responsiva para centrar el formulario -->
            <section class="row justify-content-center">
                <div class="col-md-8 col-lg-6">
                    <!-- Componente de tarjeta para contener el formulario -->
                    <article class="card shadow-sm form-section">
                        <header class="card-header text-center">
                            <h1 class="h4 mb-0"><i class="fas fa-user-plus me-2"></i>Crear Cuenta</h1>
                        </header>
                        <div class="card-body">
                            <!-- Sistema de notificación de errores -->
                            <!-- Muestra mensajes de error del procesamiento del formulario -->
                            <?php if (!empty($errores_registro)): ?>
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        <?php foreach ($errores_registro as $error): ?>
                                            <!-- Protección contra XSS mediante escape de caracteres -->
                                            <li><?php echo htmlspecialchars($error); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Sistema de notificación de éxito -->
                            <!-- Se muestra cuando el registro se ha completado correctamente -->
                            <?php if ($mensaje_exito): ?>
                                <div class="alert alert-success">
                                    <?php echo htmlspecialchars($mensaje_exito); ?>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Formulario de registro con envío a controlador mediante POST -->
                            <!-- La acción dirige a index.php con parámetro page=registro que maneja el enrutamiento -->
                            <form action="index.php?page=registro" method="POST">
                                <!-- Fila con dos campos en disposición de columnas responsivas -->
                                <div class="row mb-3">
                                    <!-- Campo de nombre de usuario -->
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="nombre" class="form-label">Nombre de usuario</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                                            <!-- Validación HTML5 con pattern para longitud mínima y máxima -->
                                            <!-- Se preserva el valor anterior en caso de error de validación -->
                                            <input type="text" class="form-control" id="nombre" name="nombre" required 
                                                   pattern=".{3,100}" title="El nombre debe tener entre 3 y 100 caracteres"
                                                   value="<?php echo htmlspecialchars($valores['nombre']); ?>">
                                        </div>
                                    </div>
                                    <!-- Campo de teléfono -->
                                    <div class="col-md-6">
                                        <label for="telefono" class="form-label">Teléfono</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-phone"></i></span>
                                            <!-- Validación HTML5 con pattern para formato de teléfono español -->
                                            <input type="tel" class="form-control" id="telefono" name="telefono" required
                                                   pattern="[0-9]{9}" title="El teléfono debe tener 9 dígitos"
                                                   value="<?php echo htmlspecialchars($valores['telefono']); ?>">
                                        </div>
                                    </div>
                                </div>
                                <!-- Campo de correo electrónico -->
                                <div class="mb-3">
                                    <label for="email" class="form-label">Correo Electrónico</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                        <!-- Validación nativa de email con HTML5 -->
                                        <input type="email" class="form-control" id="email" name="email" required
                                               value="<?php echo htmlspecialchars($valores['email']); ?>">
                                    </div>
                                </div>
                                <!-- Fila con campos de contraseña -->
                                <div class="row mb-3">
                                    <!-- Campo de contraseña -->
                                    <div class="col-md-6 mb-3 mb-md-0">
                                        <label for="password" class="form-label">Contraseña</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <!-- Validación de seguridad con expresión regular -->
                                            <!-- Requiere al menos: 8 caracteres, 1 mayúscula, 1 minúscula y 1 número -->
                                            <input type="password" class="form-control" id="password" name="password" required
                                                   minlength="8" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}">
                                        </div>
                                        <div class="form-text small">Mínimo 8 caracteres, incluyendo mayúsculas, minúsculas y números</div>
                                    </div>
                                    <!-- Campo de confirmación de contraseña -->
                                    <div class="col-md-6">
                                        <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                            <!-- La validación de coincidencia se realiza en el servidor -->
                                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        </div>
                                    </div>
                                </div>
                                <!-- Botón de envío del formulario -->
                                <div class="d-grid gap-2 mt-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-user-plus me-2"></i>Registrarse
                                    </button>
                                </div>
                            </form>
                        </div>
                        <!-- Pie de la tarjeta con enlace a inicio de sesión -->
                        <!-- Facilita la navegación entre formularios de autenticación -->
                        <footer class="card-footer text-center">
                            <p class="mb-0">¿Ya tienes cuenta? <a href="index.php?page=inicio-sesion">Inicia sesión aquí</a></p>
                        </footer>
                    </article>
                </div>
            </section>
        </div>
    </main>
<?php 
// Inclusión del pie de página común
// Contiene scripts JS, información de copyright y cierre de etiquetas HTML
include $include_path . 'footer.php'; 
?>
