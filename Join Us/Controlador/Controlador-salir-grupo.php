<?php
/**
 * Controlador de Salida de Grupo - Join Us
 *
 * Este controlador maneja el proceso complejo de un usuario abandonando un grupo.
 * Gestiona diferentes escenarios dependiendo del rol del usuario en el grupo:
 * 1. Si el usuario es un miembro regular, simplemente se elimina del grupo
 * 2. Si el usuario es administrador (no creador), se elimina del grupo
 * 3. Si el usuario es el creador del grupo:
 *    a. Si hay otros miembros, se transfiere la propiedad a otro miembro
 *    b. Si no hay otros miembros, el grupo se elimina completamente
 *
 * El controlador maneja la integridad referencial y notifica a los usuarios afectados
 * sobre los cambios en la estructura del grupo mediante notificaciones.
 */

/**
 * Inicialización de la sesión
 * 
 * Se asegura que la sesión esté iniciada para poder acceder y modificar
 * las variables de sesión durante el proceso
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificación de autenticación
 * 
 * Se comprueba que el usuario esté autenticado antes de permitir
 * abandonar un grupo. Si no hay sesión activa, se redirige
 * a la página de inicio de sesión.
 */
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php?page=inicio-sesion');
    exit();
}

/**
 * Validación de datos recibidos
 * 
 * Se verifica que se haya recibido el ID del grupo del que
 * el usuario desea salir. Este dato debe venir en el método POST.
 */
if (!isset($_POST['grupo_id']) || empty($_POST['grupo_id'])) {
    $_SESSION['mensaje'] = [
        'tipo' => 'danger',
        'texto' => 'ID de grupo no especificado'
    ];
    header('Location: index.php?page=principal');
    exit();
}

/**
 * Inclusión de dependencias
 * 
 * Se cargan los archivos necesarios para la conexión a la base de datos
 * y los modelos requeridos para gestionar grupos y notificaciones
 */
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Modelo/Grupo.php';
require_once __DIR__ . '/../Modelo/Notificacion.php';

/**
 * Bloque principal de procesamiento
 * 
 * Se inicia un bloque try-catch para manejar posibles excepciones
 * durante la interacción con la base de datos
 */
try {
    /**
     * Establecimiento de conexión con la base de datos
     * 
     * Se crea una instancia de la clase Database y se establece
     * la conexión con la base de datos
     */
    $database = new Database();
    $db = $database->connect();
    
    /**
     * Obtención de datos necesarios
     * 
     * Se extraen los IDs del usuario actual y del grupo del que
     * desea salir para su posterior procesamiento
     */
    $usuario_id = $_SESSION['usuario']['id'];
    $grupo_id = $_POST['grupo_id'];
    
    /**
     * Creación de instancia del modelo Grupo
     * 
     * Se inicializa el modelo con la conexión a la base de datos
     * y se asigna el ID del grupo para cargar su información
     */
    $grupo = new \Modelo\Grupo($db);
    $grupo->id = $grupo_id;
    
    /**
     * Verificación de existencia del grupo
     * 
     * Se comprueba que el grupo exista en la base de datos
     * antes de intentar procesar la salida del usuario
     */
    if (!$grupo->obtenerPorId($grupo_id)) {
        $_SESSION['mensaje'] = [
            'tipo' => 'danger',
            'texto' => 'El grupo no existe'
        ];
        header('Location: index.php?page=principal');
        exit();
    }
    
    /**
     * Verificación de membresía
     * 
     * Se comprueba que el usuario actual sea miembro del grupo
     * del que intenta salir
     */
    if (!$grupo->esMiembro($usuario_id)) {
        $_SESSION['mensaje'] = [
            'tipo' => 'danger',
            'texto' => 'No eres miembro de este grupo'
        ];
        header('Location: index.php?page=principal');
        exit();
    }
    
    /**
     * Determinación del rol del usuario en el grupo
     * 
     * Se verifica si el usuario es el creador del grupo, lo que
     * requerirá un tratamiento especial al abandonar el grupo
     */
    $es_creador = ($grupo->creador_id == $usuario_id);
    
    /**
     * Manejo especial para el creador del grupo
     * 
     * Si el usuario que sale es el creador, se debe transferir la propiedad
     * o eliminar el grupo si no hay otros miembros
     */
    if ($es_creador) {
        /**
         * Obtención de la lista de miembros del grupo
         * 
         * Se recuperan todos los miembros para determinar si hay
         * otros usuarios que puedan asumir el rol de creador
         */
        $miembros = $grupo->obtenerMiembros();
        
        /**
         * Filtrado de miembros
         * 
         * Se excluye al creador actual (que está saliendo) para obtener
         * la lista de otros miembros del grupo
         */
        $otros_miembros = array_filter($miembros, function($miembro) use ($usuario_id) {
            return $miembro['id'] != $usuario_id;
        });
        
        /**
         * Verificación de otros miembros
         * 
         * Se comprueba si hay otros miembros en el grupo para decidir
         * si transferir la propiedad o eliminar el grupo
         */
        if (empty($otros_miembros)) {
            // No hay otros miembros, el grupo debe ser eliminado
            error_log("No hay otros miembros en el grupo {$grupo_id}, se eliminará el grupo");
            // Este caso se maneja más adelante en el código
        } else {
            /**
             * Búsqueda de otros administradores
             * 
             * Si hay otros miembros, se busca si alguno de ellos
             * ya tiene rol de administrador para transferirle la propiedad
             */
            $otros_administradores = array_filter($otros_miembros, function($miembro) {
                return isset($miembro['es_administrador']) && $miembro['es_administrador'] == 1;
            });
            
            /**
             * Transferencia de propiedad a otro administrador
             * 
             * Si hay otros administradores, se elige al más antiguo como nuevo creador
             */
            if (!empty($otros_administradores)) {
                error_log("Hay " . count($otros_administradores) . " administradores en el grupo {$grupo_id}");
                
                /**
                 * Ordenamiento por antigüedad
                 * 
                 * Se ordenan los administradores por fecha de unión para
                 * seleccionar al más antiguo como nuevo creador
                 */
                usort($otros_administradores, function($a, $b) {
                    return strtotime($a['fecha_union']) - strtotime($b['fecha_union']);
                });
                
                /**
                 * Selección del nuevo creador
                 * 
                 * El administrador más antiguo será designado como
                 * el nuevo creador del grupo
                 */
                $nuevo_creador = $otros_administradores[0];
                error_log("Nuevo creador (admin más antiguo): {$nuevo_creador['id']}");
                
                /**
                 * Notificación al nuevo creador
                 * 
                 * Se crea una notificación para informar al usuario
                 * que ha sido designado como nuevo creador del grupo
                 */
                $notificacion = new \Modelo\Notificacion($db);
                $notificacion->usuario_id = $nuevo_creador['id'];
                $notificacion->tipo = 'nuevo_creador';
                $notificacion->referencia_id = $grupo_id;
                $notificacion->mensaje = 'Ahora eres el nuevo creador del grupo "' . $grupo->nombre . '" porque el creador anterior ha abandonado el grupo.';
                $notificacion->crear();
            } 
            /**
             * Transferencia de propiedad a un miembro regular
             * 
             * Si no hay otros administradores, se promueve al miembro más antiguo
             * a administrador y creador del grupo
             */
            else {
                error_log("No hay otros administradores en el grupo {$grupo_id}, se asignará al miembro más antiguo");
                
                /**
                 * Ordenamiento por antigüedad
                 * 
                 * Se ordenan los miembros por fecha de unión para
                 * seleccionar al más antiguo como nuevo administrador y creador
                 */
                usort($otros_miembros, function($a, $b) {
                    return strtotime($a['fecha_union']) - strtotime($b['fecha_union']);
                });
                
                /**
                 * Selección del miembro más antiguo
                 * 
                 * Se elige al miembro que lleva más tiempo en el grupo
                 * para asignarle los roles de administrador y creador
                 */
                $miembro_mas_antiguo = $otros_miembros[0];
                
                /**
                 * Promoción a administrador
                 * 
                 * Se asigna el rol de administrador al miembro más antiguo
                 * para que pueda gestionar el grupo
                 */
                $grupo->hacerAdministrador($miembro_mas_antiguo['id']);
                error_log("Nuevo administrador y creador: {$miembro_mas_antiguo['id']}");
                
                /**
                 * Notificación al nuevo administrador/creador
                 * 
                 * Se crea una notificación para informar al usuario
                 * que ha sido designado como nuevo administrador y creador del grupo
                 */
                $notificacion = new \Modelo\Notificacion($db);
                $notificacion->usuario_id = $miembro_mas_antiguo['id'];
                $notificacion->tipo = 'nuevo_administrador_creador';
                $notificacion->referencia_id = $grupo_id;
                $notificacion->mensaje = 'Has sido designado como administrador y creador del grupo "' . $grupo->nombre . '" porque el creador ha abandonado el grupo.';
                $notificacion->crear();
            }
        }
    }
    
    /**
     * Proceso de eliminación del usuario del grupo
     * 
     * Esta sección maneja la eliminación efectiva del usuario del grupo,
     * con un tratamiento especial si el usuario es el creador
     */
    try {
        /**
         * Registro de información para depuración
         * 
         * Se guardan detalles del proceso en el log del sistema
         * para facilitar el seguimiento y solución de problemas
         */
        error_log("Intentando eliminar al usuario {$usuario_id} del grupo {$grupo_id} mediante consulta directa");
        
        /**
         * Registro del rol de creador
         * 
         * Se documenta si el usuario que sale es el creador del grupo
         * para facilitar la depuración
         */
        $mensaje_creador = ($es_creador) ? 'Sí' : 'No';
        error_log("Es creador del grupo: " . $mensaje_creador);
        
        /**
         * Manejo especial para el creador del grupo
         * 
         * Si el usuario es el creador, se requiere un proceso especial
         * para mantener la integridad de los datos
         */
        if ($es_creador) {
            /**
             * Verificación de membresía en la tabla usuario_grupo
             * 
             * Se comprueba si el creador está registrado explícitamente
             * como miembro en la tabla usuario_grupo
             */
            $query_check = "SELECT COUNT(*) FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
            $stmt_check = $db->prepare($query_check);
            $stmt_check->bindParam(':usuario_id', $usuario_id);
            $stmt_check->bindParam(':grupo_id', $grupo_id);
            $stmt_check->execute();
            $es_miembro_tabla = ($stmt_check->fetchColumn() > 0);
            
            /**
             * Registro del estado de membresía
             * 
             * Se documenta si el creador está en la tabla usuario_grupo
             * para facilitar la depuración
             */
            $mensaje_miembro = ($es_miembro_tabla) ? 'Sí' : 'No';
            error_log("El creador está en la tabla usuario_grupo: " . $mensaje_miembro);
            
            /**
             * Nota importante sobre el orden de las operaciones
             * 
             * IMPORTANTE: Primero se actualiza el creador del grupo y luego
             * se elimina al usuario de la tabla usuario_grupo. Esto evita
             * problemas de consistencia en la base de datos.
             */
            
            /**
             * Inicio de transacción
             * 
             * Se inicia una transacción para asegurar que todas las operaciones
             * se completen correctamente o ninguna se aplique
             */
            $db->beginTransaction();
            
            try {
                // Determinar el nuevo creador del grupo
                $nuevo_creador_id = null;
                
                // Si hay otros miembros en el grupo
                if (!empty($otros_miembros)) {
                    // Si hay otros administradores, el nuevo creador será el administrador más antiguo
                    if (!empty($otros_administradores)) {
                        $nuevo_creador_id = $otros_administradores[0]['id'];
                        error_log("Asignando nuevo creador (administrador más antiguo): {$nuevo_creador_id}");
                    } 
                    // Si no hay otros administradores, el nuevo creador será el miembro más antiguo
                    else {
                        $nuevo_creador_id = $miembro_mas_antiguo['id'];
                        error_log("Asignando nuevo creador (miembro más antiguo): {$nuevo_creador_id}");
                    }
                    
                    // Actualizar el creador del grupo
                    $query_update = "UPDATE grupos SET creador_id = :nuevo_creador_id WHERE id = :grupo_id";
                    $stmt_update = $db->prepare($query_update);
                    $stmt_update->bindParam(':nuevo_creador_id', $nuevo_creador_id);
                    $stmt_update->bindParam(':grupo_id', $grupo_id);
                    $result_update = $stmt_update->execute();
                    
                    // Registrar el resultado de actualizar el creador
                    $mensaje_resultado = '';
                    if ($result_update) {
                        $mensaje_resultado = 'true';
                    } else {
                        $mensaje_resultado = 'false';
                    }
                    error_log("Resultado de actualizar el creador: " . $mensaje_resultado);
                    
                    if (!$result_update) {
                        throw new PDOException("Error al actualizar el creador del grupo");
                    }
                }
                
                // Eliminar al usuario de la tabla usuario_grupo
                if ($es_miembro_tabla) {
                    $query_delete = "DELETE FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                    $stmt_delete = $db->prepare($query_delete);
                    $stmt_delete->bindParam(':usuario_id', $usuario_id);
                    $stmt_delete->bindParam(':grupo_id', $grupo_id);
                    $result_delete = $stmt_delete->execute();
                    // Registrar el resultado de eliminar al usuario
                    $mensaje_resultado = '';
                    if ($result_delete) {
                        $mensaje_resultado = 'true';
                    } else {
                        $mensaje_resultado = 'false';
                    }
                    error_log("Resultado de eliminar al usuario de usuario_grupo: " . $mensaje_resultado);
                    
                    if (!$result_delete) {
                        throw new PDOException("Error al eliminar al usuario del grupo");
                    }
                }
                
                // Confirmar la transacción
                $db->commit();
                
                if (!empty($otros_miembros)) {
                    $_SESSION['mensaje'] = [
                        'tipo' => 'success',
                        'texto' => 'Has salido del grupo "' . $grupo->nombre . '" correctamente. Se ha asignado un nuevo creador.'
                    ];
                } else {
                    // Si no hay otros miembros, el grupo se eliminará más adelante en el código
                }
                
                // Si hay otros miembros, redireccionar a la página principal
                if (!empty($otros_miembros)) {
                    header('Location: index.php?page=principal');
                    exit();
                }
                // Si no hay otros miembros, continuamos con el código para eliminar el grupo
                
            } catch (PDOException $e) {
                // Revertir la transacción en caso de error
                $db->rollBack();
                error_log("Error en la transacción: " . $e->getMessage());
                
                $_SESSION['mensaje'] = [
                    'tipo' => 'danger',
                    'texto' => 'Error al salir del grupo. Por favor, inténtalo de nuevo.'
                ];
                
                // Redireccionar a la página principal
                header('Location: index.php?page=principal');
                exit();
            }
            
            /**
             * Eliminación del grupo cuando no hay otros miembros
             * 
             * Si el creador era el único miembro del grupo, se procede a eliminar
             * completamente el grupo y todas sus relaciones asociadas
             */
            if (empty($otros_miembros)) {
                /**
                 * Proceso de eliminación completa del grupo
                 * 
                 * Se eliminan todas las relaciones asociadas al grupo antes de
                 * eliminar el grupo en sí para mantener la integridad referencial
                 */
                try {
                    /**
                     * Inicio de transacción
                     * 
                     * Se inicia una transacción para asegurar que todas las operaciones
                     * de eliminación se completen correctamente o ninguna se aplique
                     */
                    $db->beginTransaction();
                    
                    /**
                     * Eliminación de invitaciones pendientes
                     * 
                     * Se eliminan todas las invitaciones pendientes relacionadas
                     * con el grupo que va a ser eliminado
                     */
                    $query_invitaciones = "DELETE FROM invitaciones_grupo WHERE grupo_id = :grupo_id";
                    $stmt_invitaciones = $db->prepare($query_invitaciones);
                    $stmt_invitaciones->bindParam(':grupo_id', $grupo_id);
                    $stmt_invitaciones->execute();
                    error_log("Invitaciones eliminadas para el grupo {$grupo_id}");
                    
                    /**
                     * Eliminación de solicitudes pendientes
                     * 
                     * Se eliminan todas las solicitudes de unión pendientes
                     * relacionadas con el grupo
                     */
                    $query_solicitudes = "DELETE FROM solicitudes_grupo WHERE grupo_id = :grupo_id";
                    $stmt_solicitudes = $db->prepare($query_solicitudes);
                    $stmt_solicitudes->bindParam(':grupo_id', $grupo_id);
                    $stmt_solicitudes->execute();
                    error_log("Solicitudes eliminadas para el grupo {$grupo_id}");
                    
                    /**
                     * Eliminación de notificaciones relacionadas
                     * 
                     * Se eliminan todas las notificaciones que hacen referencia
                     * al grupo que va a ser eliminado
                     */
                    $query_notificaciones = "DELETE FROM notificaciones WHERE (tipo LIKE '%grupo%' OR tipo LIKE '%invitacion%') AND referencia_id = :grupo_id";
                    $stmt_notificaciones = $db->prepare($query_notificaciones);
                    $stmt_notificaciones->bindParam(':grupo_id', $grupo_id);
                    $stmt_notificaciones->execute();
                    error_log("Notificaciones eliminadas para el grupo {$grupo_id}");
                    
                    // Nota: Los eventos son puramente informativos
                    
                    /**
                     * Eliminación de eventos del grupo
                     * 
                     * Se eliminan todos los eventos asociados al grupo
                     * que va a ser eliminado
                     */
                    $query_eventos = "DELETE FROM eventos WHERE grupo_id = :grupo_id";
                    $stmt_eventos = $db->prepare($query_eventos);
                    $stmt_eventos->bindParam(':grupo_id', $grupo_id);
                    $stmt_eventos->execute();
                    error_log("Eventos eliminados para el grupo {$grupo_id}");
                    
                    /**
                     * Eliminación final del grupo
                     * 
                     * Una vez eliminadas todas las relaciones, se procede a
                     * eliminar el registro del grupo de la tabla grupos
                     */
                    $query_eliminar = "DELETE FROM grupos WHERE id = :grupo_id";
                    $stmt_eliminar = $db->prepare($query_eliminar);
                    $stmt_eliminar->bindParam(':grupo_id', $grupo_id);
                    $result_eliminar = $stmt_eliminar->execute();
                    
                    /**
                     * Registro del resultado de la eliminación
                     * 
                     * Se documenta si la eliminación del grupo fue exitosa
                     * para facilitar la depuración
                     */
                    $mensaje_resultado = ($result_eliminar) ? 'true' : 'false';
                    error_log("Resultado de eliminar el grupo: " . $mensaje_resultado);
                    
                    /**
                     * Confirmación de la transacción
                     * 
                     * Se confirman todos los cambios realizados en la base de datos
                     * si no ha habido errores durante el proceso
                     */
                    $db->commit();
                    
                    /**
                     * Mensaje de éxito para el usuario
                     * 
                     * Se prepara un mensaje informando que el grupo ha sido eliminado
                     * porque el usuario era el único miembro
                     */
                    $_SESSION['mensaje'] = [
                        'tipo' => 'success',
                        'texto' => 'Has salido del grupo "' . $grupo->nombre . '" correctamente. El grupo ha sido eliminado porque eras el único miembro.'
                    ];
                } catch (PDOException $e) {
                    /**
                     * Manejo de errores durante la eliminación
                     * 
                     * Si ocurre algún error durante el proceso de eliminación,
                     * se revierte la transacción y se implementa un plan alternativo
                     */
                    $db->rollBack();
                    error_log("Error al eliminar el grupo: " . $e->getMessage());
                    
                    /**
                     * Plan B: Desactivación del grupo
                     * 
                     * Como alternativa a la eliminación, se marca el grupo como inactivo
                     * para que no aparezca en las búsquedas pero se mantenga en la base de datos
                     */
                    $query_inactivar = "UPDATE grupos SET activo = 0 WHERE id = :grupo_id";
                    $stmt_inactivar = $db->prepare($query_inactivar);
                    $stmt_inactivar->bindParam(':grupo_id', $grupo_id);
                    $result_inactivar = $stmt_inactivar->execute();
                    
                    /**
                     * Mensaje de éxito alternativo para el usuario
                     * 
                     * Se prepara un mensaje informando que el grupo ha sido desactivado
                     * en lugar de eliminado debido a un error en el proceso
                     */
                    $_SESSION['mensaje'] = [
                        'tipo' => 'success',
                        'texto' => 'Has salido del grupo "' . $grupo->nombre . '" correctamente. El grupo ha sido desactivado porque eras el único miembro.'
                    ];
                }
                
                // Redireccionar a la página principal
                header('Location: index.php?page=principal');
                exit();
            }
            
            // Este código ha sido movido arriba para asegurar que primero se actualice el creador y luego se elimine al usuario
        } 
        /**
         * Proceso para miembros regulares o administradores (no creadores)
         * 
         * Si el usuario no es el creador del grupo, el proceso de salida
         * es más sencillo: simplemente se elimina de la tabla usuario_grupo
         */
        else {
            /**
             * Inicio de transacción
             * 
             * Se inicia una transacción para asegurar la integridad de los datos
             * durante el proceso de eliminación del usuario del grupo
             */
            $db->beginTransaction();
            
            try {
                /**
                 * Verificación del rol de administrador
                 * 
                 * Se comprueba si el usuario tiene rol de administrador en el grupo
                 * para registrarlo en el log (no afecta al proceso de eliminación)
                 */
                $query_check_admin = "SELECT es_administrador FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                $stmt_check_admin = $db->prepare($query_check_admin);
                $stmt_check_admin->bindParam(':usuario_id', $usuario_id);
                $stmt_check_admin->bindParam(':grupo_id', $grupo_id);
                $stmt_check_admin->execute();
                $es_admin = $stmt_check_admin->fetchColumn();
                
                /**
                 * Registro del rol de administrador
                 * 
                 * Se documenta si el usuario es administrador del grupo
                 * para facilitar la depuración
                 */
                $mensaje_admin = ($es_admin) ? 'Sí' : 'No';
                error_log("Usuario {$usuario_id} es administrador del grupo {$grupo_id}: " . $mensaje_admin);
                
                /**
                 * Eliminación del usuario del grupo
                 * 
                 * Se elimina el registro correspondiente de la tabla usuario_grupo,
                 * revocando así la membresía del usuario en el grupo
                 */
                $query = "DELETE FROM usuario_grupo WHERE usuario_id = :usuario_id AND grupo_id = :grupo_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':usuario_id', $usuario_id);
                $stmt->bindParam(':grupo_id', $grupo_id);
                $result = $stmt->execute();
                $rows_affected = $stmt->rowCount();
                
                /**
                 * Registro del resultado de la eliminación
                 * 
                 * Se documenta si la eliminación fue exitosa y cuántas filas
                 * fueron afectadas para facilitar la depuración
                 */
                $mensaje_resultado = ($result) ? 'true' : 'false';
                error_log("Resultado de la eliminación: " . $mensaje_resultado);
                error_log("Filas afectadas: {$rows_affected}");
                
                /**
                 * Confirmación de la transacción
                 * 
                 * Se confirman los cambios realizados en la base de datos
                 * si no ha habido errores durante el proceso
                 */
                $db->commit();
                
                /**
                 * Mensaje de éxito para el usuario
                 * 
                 * Se prepara un mensaje informando que el usuario ha salido
                 * correctamente del grupo
                 */
                $_SESSION['mensaje'] = [
                    'tipo' => 'success',
                    'texto' => 'Has salido del grupo "' . $grupo->nombre . '" correctamente'
                ];
            } catch (PDOException $e) {
                /**
                 * Manejo de errores durante la eliminación
                 * 
                 * Si ocurre algún error durante el proceso, se revierte
                 * la transacción para mantener la integridad de los datos
                 */
                $db->rollBack();
                error_log("Error al eliminar al usuario del grupo: " . $e->getMessage());
                
                /**
                 * Mensaje de error para el usuario
                 * 
                 * Se prepara un mensaje genérico informando que ha ocurrido
                 * un error al intentar salir del grupo
                 */
                $_SESSION['mensaje'] = [
                    'tipo' => 'danger',
                    'texto' => 'Error al salir del grupo. Por favor, inténtalo de nuevo.'
                ];
            }
        }
    } catch (PDOException $e) {
        /**
         * Manejo de excepciones en la consulta SQL
         * 
         * Se capturan y gestionan las excepciones que puedan ocurrir
         * durante la ejecución de las consultas SQL
         */
        error_log("Error al ejecutar la consulta para salir del grupo: " . $e->getMessage());
        
        /**
         * Mensaje de error para el usuario
         * 
         * Se prepara un mensaje detallado informando sobre el error
         * que ha ocurrido durante el proceso
         */
        $_SESSION['mensaje'] = [
            'tipo' => 'danger',
            'texto' => 'Error al salir del grupo: ' . $e->getMessage()
        ];
    }
    
    /**
     * Redirección final
     * 
     * Independientemente del resultado, se redirige al usuario
     * a la página principal donde verá sus grupos actuales
     */
    header('Location: index.php?page=principal');
    exit();
    
} catch (PDOException $e) {
    /**
     * Manejo de excepciones generales
     * 
     * Se capturan y gestionan las excepciones que puedan ocurrir
     * en cualquier parte del proceso principal
     */
    error_log("Error al salir del grupo: " . $e->getMessage());
    
    /**
     * Mensaje de error genérico para el usuario
     * 
     * Se prepara un mensaje genérico para el usuario, ocultando
     * los detalles técnicos del error por razones de seguridad
     */
    $_SESSION['mensaje'] = [
        'tipo' => 'danger',
        'texto' => 'Error al procesar la solicitud'
    ];
    
    /**
     * Redirección en caso de error general
     * 
     * Se redirige al usuario a la página principal
     */
    header('Location: index.php?page=principal');
    exit();
}
