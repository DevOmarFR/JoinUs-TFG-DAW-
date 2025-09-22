<?php
/**
 * Página Principal - Join Us
 *
 * Este archivo implementa la página principal de la aplicación Join Us, que muestra
 * un resumen de los grupos a los que pertenece el usuario, próximos eventos y
 * opciones para crear nuevos grupos o unirse a grupos existentes.
 *
 * La página está diseñada para ser el punto central de navegación de la aplicación,
 * proporcionando acceso rápido a las funcionalidades más importantes.
 */

/**
 * Gestión de sesiones
 * 
 * Se inicia la sesión si no está activa para acceder a los datos del usuario
 * y poder mostrar contenido personalizado
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Configuración de la página
 * 
 * Se establece el título de la página para el elemento <title> del HTML
 * y otras configuraciones generales
 */
$titulo_pagina = "Join Us - Conectando Personas";

/**
 * Determinación de rutas para includes
 * 
 * Se configura la ruta correcta para incluir componentes comunes (header, footer)
 * adaptándose al entorno de ejecución (desarrollo local o producción)
 */
$include_path = '';
if (strpos($_SERVER['REQUEST_URI'], '/TFG/Join%20Us/') !== false || 
    strpos($_SERVER['REQUEST_URI'], '/TFG/Join Us/') !== false) {
    // Entorno de desarrollo local (XAMPP)
    $include_path = 'Vista/includes/';
} else {
    // Entorno de producción
    $include_path = 'includes/';
}

/**
 * Carga de grupos del usuario actual
 * 
 * Esta sección obtiene todos los grupos a los que pertenece el usuario autenticado.
 * Utiliza el modelo Grupo para recuperar la información y tiene un mecanismo de respaldo
 * en caso de que el método principal falle.
 */

// Inicializar el array de grupos vacío para evitar errores si el usuario no está autenticado
$grupos = [];

// Verificar que exista una sesión de usuario activa
if (isset($_SESSION['usuario'])) {
    // Cargar las dependencias necesarias para acceder a la base de datos
    // Se utilizan rutas absolutas para evitar problemas de inclusión
    require_once __DIR__ . '/../Config/Database.php';
    require_once __DIR__ . '/../Modelo/Grupo.php';
    
    try {
        // Establecer conexión con la base de datos
        $database = new Database();
        $db = $database->connect();
        
        // Instanciar el modelo Grupo pasando la conexión a la base de datos
        // Se utiliza el namespace completo para evitar conflictos
        $grupo = new \Modelo\Grupo($db);
        
        // Método principal: Obtener grupos utilizando el método del modelo
        // Este método incluye información sobre el rol del usuario en cada grupo
        $grupos = $grupo->obtenerPorUsuario($_SESSION['usuario']['id']);
        
        // Registro para depuración: Monitorear la cantidad de grupos recuperados
        // Esto ayuda a identificar problemas en la recuperación de datos
        error_log("Grupos encontrados para el usuario {$_SESSION['usuario']['id']} (método normal): " . count($grupos));
        
        // Método de respaldo: Si no se encontraron grupos con el método principal
        // se intenta una consulta directa a la base de datos como alternativa
        if (empty($grupos)) {
            // Consulta SQL directa que obtiene los grupos activos del usuario
            // Esta consulta es más simple pero no incluye información sobre el rol
            $query = "SELECT g.* FROM grupos g 
                    JOIN usuario_grupo ug ON g.id = ug.grupo_id 
                    WHERE ug.usuario_id = :usuario_id AND g.activo = 1
                    ORDER BY g.nombre";
            
            // Preparar y ejecutar la consulta con el ID del usuario actual
            $stmt = $db->prepare($query);
            $stmt->bindParam(':usuario_id', $_SESSION['usuario']['id']);
            $stmt->execute();
            
            // Obtener todos los resultados como un array asociativo
            $grupos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Registro adicional para monitorear el método alternativo
            error_log("Grupos encontrados para el usuario {$_SESSION['usuario']['id']} (método alternativo): " . count($grupos));
        }
        
        /**
         * Obtención de grupos creados por el usuario
         * 
         * Esta sección recupera los grupos donde el usuario es el creador,
         * independientemente de si está registrado como miembro en la tabla usuario_grupo.
         * Esto garantiza que el usuario siempre vea los grupos que ha creado, incluso
         * si por algún error no aparece como miembro en la tabla de relaciones.
         */
        // Consulta para obtener grupos donde el usuario es el creador
        $query_creador = "SELECT * FROM grupos WHERE creador_id = :creador_id AND activo = 1 ORDER BY nombre";
        $stmt_creador = $db->prepare($query_creador);
        $stmt_creador->bindParam(':creador_id', $_SESSION['usuario']['id']);
        $stmt_creador->execute();
        $grupos_creador = $stmt_creador->fetchAll(PDO::FETCH_ASSOC);
        
        // Registro para depuración: cantidad de grupos creados por el usuario
        error_log("Grupos creados por el usuario {$_SESSION['usuario']['id']}: " . count($grupos_creador));
        
        /**
         * Combinación de resultados para evitar duplicados
         * 
         * Se combinan los grupos donde el usuario es miembro con los grupos donde
         * es creador, evitando duplicados mediante la verificación de IDs.
         * Esto asegura que el usuario vea todos sus grupos sin repeticiones.
         */
        if (!empty($grupos_creador)) {
            // Extraer los IDs de los grupos ya incluidos en el array principal
            // La función array_column crea un array con los valores de una columna específica
            $grupos_ids = array_column($grupos, 'id');
            
            // Recorrer los grupos creados y añadir solo los que no estén ya en la lista
            foreach ($grupos_creador as $grupo_creador) {
                // Verificar si el ID del grupo creado ya existe en la lista principal
                if (!in_array($grupo_creador['id'], $grupos_ids)) {
                    // Añadir el grupo al array principal si no está duplicado
                    $grupos[] = $grupo_creador;
                }
            }
        }
        
        // Registro final: número total de grupos después de la combinación
        error_log("Total de grupos para mostrar: " . count($grupos));
    } catch (PDOException $e) {
        error_log("Error al cargar grupos en la página principal: " . $e->getMessage());
        // No mostrar el error al usuario, simplemente dejar $grupos como un array vacío
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Join Us - Conecta con personas, crea grupos y organiza eventos basados en intereses comunes">
    <title><?php echo $titulo_pagina; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="CSS/style.css">
    <link rel="stylesheet" href="CSS/calendar.css">
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Incluir el header común -->
    <?php include_once $include_path . 'header.php'; ?>
    
    <main class="flex-grow-1">
        <div class="container py-4">
            <section class="row mb-4">
                <div class="col-12">
                    <h1 class="display-5 mb-4">Bienvenido a Join Us</h1>
                    <p class="lead">Conecta con personas, crea grupos y organiza eventos basados en intereses comunes.</p>
                </div>
            </section>
            
            <section class="row">
                <div class="col-md-8">
                    <article class="card shadow-sm mb-4">
                        <header class="card-header">
                            <h2 class="h4 mb-0"><i class="fas fa-calendar-alt me-2"></i>Próximos Eventos</h2>
                        </header>
                        <div class="card-body">
                            <?php if (isset($_SESSION['usuario'])): ?>
                                <div id="calendar" class="calendar-container mb-3"></div>
                                <!-- Ejecutar limpieza de eventos pasados automáticamente -->
                                <script>
                                    // Función para limpiar eventos pasados automáticamente
                                    function limpiarEventosPasados() {
                                        fetch('index.php?page=limpiar-eventos-pasados', {
                                            method: 'GET',
                                            headers: {
                                                'X-Requested-With': 'XMLHttpRequest'
                                            }
                                        });
                                    }
                                    
                                    // Limpiar eventos pasados al cargar la página
                                    limpiarEventosPasados();
                                    
                                    // Configurar limpieza periódica (cada 5 minutos)
                                    setInterval(limpiarEventosPasados, 5 * 60 * 1000);
                                </script>
                                <div class="text-center">
                                    <a href="index.php?page=crear-evento" class="btn btn-primary">
                                        <i class="fas fa-plus-circle me-2"></i>Crear Nuevo Evento
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                                    <p class="mb-4">Inicia sesión para ver y crear eventos</p>
                                    <a href="index.php?page=inicio-sesion" class="btn btn-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>

                <!-- Panel lateral para mostrar los grupos del usuario -->
                <aside class="col-md-4">
                    <!-- Tarjeta con sombra suave para contener la lista de grupos -->
                    <div class="card shadow-sm mb-4">
                        <header class="card-header">
                            <h3 class="h4 mb-0"><i class="fas fa-users me-2"></i>Mis Grupos</h3>
                        </header>
                        <div class="card-body">
                            <?php 
                            // Crear una variable temporal para verificar si hay grupos disponibles
                            // Esto previene errores si la variable $grupos no está definida
                            $grupos_temp = [];
                            if (isset($grupos)) {
                                $grupos_temp = $grupos;
                            }
                            
                            // Verificar que el usuario esté autenticado y tenga grupos asociados
                            if (isset($_SESSION['usuario']) && !empty($grupos_temp)): ?>
                                <!-- Lista de grupos utilizando el componente list-group de Bootstrap -->
                                <div class="list-group list-group-flush">
                                    <?php foreach ($grupos as $grupo): ?>
                                        <!-- Cada grupo es un enlace que lleva a su página de detalle -->
                                        <!-- El ID del grupo se pasa como parámetro en la URL -->
                                        <a href="index.php?page=detalle-grupo&id=<?= $grupo['id'] ?>" class="list-group-item list-group-item-action">
                                            <!-- Estructura flexible para mostrar nombre y fecha -->
                                            <div class="d-flex w-100 justify-content-between">
                                                <h5 class="mb-1">
                                                    <!-- Nombre del grupo con protección XSS -->
                                                    <?= htmlspecialchars($grupo['nombre']) ?>
                                                    
                                                    <!-- Indicador visual de visibilidad del grupo (público/privado) -->
                                                    <?php if (isset($grupo['es_publico'])): ?>
                                                        <!-- Color de la insignia: verde para público, gris para privado -->
                                                        <span class="badge bg-<?php 
                                                            if ($grupo['es_publico']) { 
                                                                echo 'success'; // Verde para grupos públicos
                                                            } else { 
                                                                echo 'secondary'; // Gris para grupos privados
                                                            } 
                                                        ?> ms-2">
                                                            <?php 
                                                                if ($grupo['es_publico']) { 
                                                                    echo 'Público'; 
                                                                } else { 
                                                                    echo 'Privado'; 
                                                                } 
                                                            ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </h5>
                                                <!-- Fecha de creación del grupo formateada -->
                                                <small class="text-muted"><?= date('d/m/Y', strtotime($grupo['fecha_creacion'])) ?></small>
                                            </div>
                                            
                                            <!-- Descripción truncada del grupo -->
                                            <p class="mb-1"><?php 
                                                // Inicializar variable de descripción para evitar errores
                                                $descripcion = '';
                                                if (isset($grupo['descripcion'])) {
                                                    $descripcion = $grupo['descripcion'];
                                                }
                                                
                                                // Mostrar solo los primeros 80 caracteres con protección XSS
                                                echo htmlspecialchars(substr($descripcion, 0, 80));
                                                
                                                // Verificar si la descripción es más larga para añadir puntos suspensivos
                                                $longitud_desc = 0;
                                                if (isset($grupo['descripcion'])) {
                                                    $longitud_desc = strlen($grupo['descripcion']);
                                                }
                                                
                                                // Añadir puntos suspensivos si la descripción es más larga que 80 caracteres
                                                if ($longitud_desc > 80) { 
                                                    echo '...'; 
                                                } 
                                            ?></p>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <!-- Mensaje y opción para cuando el usuario no tiene grupos -->
                                <div class="text-center py-4">
                                    <i class="fas fa-user-friends fa-3x text-muted mb-3"></i>
                                    <p class="mb-4">Únete a grupos o crea el tuyo propio</p>
                                    <!-- Botón para crear un nuevo grupo -->
                                    <a href="index.php?page=crear-grupo" class="btn btn-outline-primary">
                                        <i class="fas fa-plus-circle me-2"></i>Crear Grupo
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>
            </section>
        </div>
    </main>

    <!-- El modal para mostrar detalles del evento ha sido eliminado.
         Ahora al hacer clic en un evento se redirige directamente a la página de detalles del evento. -->

    <?php include 'Vista/includes/footer.php'; ?>

    <?php if (isset($_SESSION['usuario'])): ?>
    <!-- Incluir FullCalendar y la localización en español -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/locales/es.global.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('calendar')) {
                // Inicializar el calendario
                var calendarEl = document.getElementById('calendar');
                var calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,listWeek'
                    },
                    locale: 'es',
                    timeZone: 'local',
                    height: 'auto',
                    firstDay: 1, // 1 representa lunes (0 es domingo, 1 es lunes, etc.)
                    weekends: true, // Mostrar fines de semana
                    dayHeaderFormat: { weekday: 'short' }, // Formato corto para los días de la semana
                    buttonText: {
                        today: 'Hoy',
                        month: 'Mes',
                        week: 'Semana',
                        list: 'Lista'
                    },
                    eventTimeFormat: {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false
                    },
                    events: function(info, successCallback, failureCallback) {
                        // Usar fetch para obtener los eventos
                        fetch('index.php?page=obtener-eventos-calendario')
                            .then(response => response.json())
                            .then(data => {
                                console.log('Eventos cargados:', data);
                                successCallback(data);
                            })
                            .catch(error => {
                                console.error('Error al cargar eventos:', error);
                                failureCallback(error);
                            });
                    },
                    eventClick: function(info) {
                        // Redirigir a la página de detalles del evento
                        var evento = info.event;
                        var eventoId = evento.id;
                        
                        // Redireccionar a la página de detalles del evento
                        window.location.href = 'index.php?page=evento&id=' + eventoId;
                    },
                    eventDidMount: function(info) {
                        // Agregar tooltip con información básica
                        try {
                            var tooltip = new bootstrap.Tooltip(info.el, {
                                title: info.event.title + '\n' + 
                                      (function() {
                                          if (info.event.extendedProps?.location) {
                                              return 'Ubicación: ' + info.event.extendedProps.location;
                                          } else {
                                              return '';
                                          }
                                      })() + '\n' +
                                      'Grupo: ' + (info.event.extendedProps?.groupName || ''),
                                placement: 'top',
                                trigger: 'hover',
                                container: 'body'
                            });
                        } catch (e) {
                            console.error('Error al crear tooltip:', e);
                        }
                    }
                });
                
                calendar.render();
                console.log('Calendario inicializado correctamente');
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
