<?php
session_start();
require_once 'db_config.php';

// Verificar autenticación para todas las llamadas API
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado.']);
    exit;
}

// Variables de sesión
$user_id = $_SESSION['id'];
$rol_id = $_SESSION['rol_id'];

// Obtener la acción (POST o GET)
$action = $_REQUEST['action'] ?? '';
$response = ['success' => false, 'message' => 'Acción no válida.'];

switch ($action) {
    // --- AUTHENTICATION ACTIONS ---
    case 'logout':
        $_SESSION = array();
        session_destroy();
        $response = ['success' => true, 'message' => 'Sesión cerrada.'];
        break;

    // --- TASK ACTIONS (CREATE/READ/UPDATE/DELETE) ---
    case 'get_all_tasks':
        // Todos pueden ver las tareas relevantes
        $sql = "SELECT t.*, 
                    uc.nombre as creador_nombre, 
                    ua.nombre as asignado_nombre 
                FROM tareas t
                JOIN usuarios uc ON t.creador_id = uc.id
                JOIN usuarios ua ON t.asignado_a_id = ua.id
                ORDER BY t.fecha_creacion DESC";
        
        $result = $conn->query($sql);
        $tasks = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $tasks[] = $row;
            }
            $response = ['success' => true, 'tasks' => $tasks];
        } else {
            $response['message'] = 'Error al consultar tareas: ' . $conn->error;
        }
        break;

    case 'create_task':
        // Solo Gerente de proyecto puede crear tareas
        if ($rol_id != 2) {
            $response['message'] = 'Permiso denegado: Solo Gerentes de Proyecto pueden crear tareas.';
            break;
        }

        $titulo = $conn->real_escape_string($_POST['titulo'] ?? '');
        $descripcion = $conn->real_escape_string($_POST['descripcion'] ?? '');
        $asignado_a_id = (int)($_POST['asignado_a_id'] ?? 0);
        
        if (empty($titulo) || $asignado_a_id == 0) {
            $response['message'] = 'Título y Asignación son obligatorios.';
            break;
        }

        $sql = "INSERT INTO tareas (titulo, descripcion, creador_id, asignado_a_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssii", $titulo, $descripcion, $user_id, $asignado_a_id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Tarea creada exitosamente.'];
        } else {
            $response['message'] = 'Error al crear tarea: ' . $stmt->error;
        }
        $stmt->close();
        break;
        
    case 'update_task':
        // Gerente puede editar sus tareas. Admin puede editar todas.
        $id = (int)($_POST['id'] ?? 0);
        $titulo = $conn->real_escape_string($_POST['titulo'] ?? '');
        $descripcion = $conn->real_escape_string($_POST['descripcion'] ?? '');
        $estado = $conn->real_escape_string($_POST['estado'] ?? 'Pendiente');
        $asignado_a_id = (int)($_POST['asignado_a_id'] ?? 0);

        if ($id == 0) {
            $response['message'] = 'ID de tarea no válido.';
            break;
        }
        
        // Verificar permisos (Gerente solo edita las que creó)
        if ($rol_id == 2) {
            $check_sql = "SELECT creador_id FROM tareas WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $task = $result->fetch_assoc();
            $check_stmt->close();

            if (!$task || $task['creador_id'] != $user_id) {
                $response['message'] = 'Permiso denegado: Solo puedes editar tareas que has creado.';
                break;
            }
        }
        
        // Administrador (rol_id=1) puede continuar sin check

        $sql = "UPDATE tareas SET titulo = ?, descripcion = ?, estado = ?, asignado_a_id = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssii", $titulo, $descripcion, $estado, $asignado_a_id, $id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Tarea actualizada exitosamente.'];
        } else {
            $response['message'] = 'Error al actualizar tarea: ' . $stmt->error;
        }
        $stmt->close();
        break;

    case 'update_status':
        // Miembro del equipo solo puede actualizar el estado de sus tareas. Gerente y Admin también.
        $id = (int)($_POST['id'] ?? 0);
        $estado = $conn->real_escape_string($_POST['estado'] ?? 'Pendiente');

        if ($id == 0) {
            $response['message'] = 'ID de tarea no válido.';
            break;
        }

        // Verificar permisos (Miembro solo actualiza tareas asignadas)
        if ($rol_id == 3) {
            $check_sql = "SELECT asignado_a_id FROM tareas WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $task = $result->fetch_assoc();
            $check_stmt->close();

            if (!$task || $task['asignado_a_id'] != $user_id) {
                $response['message'] = 'Permiso denegado: Solo puedes actualizar el estado de tus tareas asignadas.';
                break;
            }
        }

        $sql = "UPDATE tareas SET estado = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $estado, $id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Estado de tarea actualizado exitosamente.'];
        } else {
            $response['message'] = 'Error al actualizar estado: ' . $stmt->error;
        }
        $stmt->close();
        break;

    case 'delete_task':
        // Gerente puede eliminar sus tareas. Admin puede eliminar todas.
        $id = (int)($_POST['id'] ?? 0);
        
        if ($id == 0) {
            $response['message'] = 'ID de tarea no válido.';
            break;
        }

        // Verificar permisos
        if ($rol_id == 2) {
            $check_sql = "SELECT creador_id FROM tareas WHERE id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $task = $result->fetch_assoc();
            $check_stmt->close();

            if (!$task || $task['creador_id'] != $user_id) {
                $response['message'] = 'Permiso denegado: Solo puedes eliminar tareas que has creado.';
                break;
            }
        }
        
        if ($rol_id != 1 && $rol_id != 2) {
            $response['message'] = 'Permiso denegado: Solo Administradores y Gerentes pueden eliminar tareas.';
            break;
        }

        $sql = "DELETE FROM tareas WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Tarea eliminada exitosamente.'];
        } else {
            $response['message'] = 'Error al eliminar tarea: ' . $stmt->error;
        }
        $stmt->close();
        break;


    // --- USER MANAGEMENT ACTIONS (ADMIN ONLY) ---
    case 'get_all_users':
        if ($rol_id != 1) {
            $response['message'] = 'Permiso denegado: Solo Administradores.';
            break;
        }
        $sql = "SELECT u.id, u.nombre, u.email, r.rol_nombre FROM usuarios u JOIN roles r ON u.rol_id = r.rol_id ORDER BY u.nombre ASC";
        $result = $conn->query($sql);
        $users = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            $response = ['success' => true, 'users' => $users];
        } else {
            $response['message'] = 'Error al consultar usuarios: ' . $conn->error;
        }
        break;

    case 'create_user':
        if ($rol_id != 1) {
            $response['message'] = 'Permiso denegado: Solo Administradores pueden crear usuarios.';
            break;
        }

        $nombre = $conn->real_escape_string($_POST['nombre'] ?? '');
        $email = $conn->real_escape_string($_POST['email'] ?? '');
        $password = $_POST['contraseña'] ?? '';
        $rol_id_new = (int)($_POST['rol_id'] ?? 0);
        
        if (empty($nombre) || empty($email) || empty($password) || $rol_id_new == 0) {
            $response['message'] = 'Todos los campos son obligatorios.';
            break;
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nombre, email, contraseña, rol_id) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $nombre, $email, $hashed_password, $rol_id_new);
        
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => 'Usuario creado exitosamente.'];
        } else {
            $response['message'] = 'Error al crear usuario: ' . $stmt->error;
        }
        $stmt->close();
        break;
        
    case 'delete_user':
        if ($rol_id != 1) {
            $response['message'] = 'Permiso denegado: Solo Administradores pueden eliminar usuarios.';
            break;
        }
        $id_to_delete = (int)($_POST['id'] ?? 0);
        
        if ($id_to_delete == 0 || $id_to_delete == $user_id) {
            $response['message'] = 'ID de usuario no válido o no puedes eliminar tu propia cuenta.';
            break;
        }

        // Transacción para garantizar la integridad
        $conn->begin_transaction();
        try {
            // 1. Eliminar tareas donde el usuario es el creador o el asignado.
            // Nota: Podríamos reasignar, pero para simplicidad, se eliminan.
            $stmt = $conn->prepare("DELETE FROM tareas WHERE creador_id = ? OR asignado_a_id = ?");
            $stmt->bind_param("ii", $id_to_delete, $id_to_delete);
            $stmt->execute();
            $stmt->close();

            // 2. Eliminar el usuario
            $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
            $stmt->bind_param("i", $id_to_delete);
            $stmt->execute();
            $stmt->close();
            
            $conn->commit();
            $response = ['success' => true, 'message' => 'Usuario y sus tareas asociadas eliminados exitosamente.'];
            
        } catch (Exception $e) {
            $conn->rollback();
            $response['message'] = 'Error de transacción al eliminar usuario: ' . $e->getMessage();
        }
        break;

    default:
        $response['message'] = 'Acción desconocida: ' . $action;
        break;
}

$conn->close();
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>