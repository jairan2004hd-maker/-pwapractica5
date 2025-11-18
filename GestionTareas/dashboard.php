<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: index.html");
    exit;
}

require_once 'db_config.php';

$user_id = $_SESSION['id'];
$user_name = $_SESSION['nombre'];
$rol_id = $_SESSION['rol_id'];
$rol_nombre = $_SESSION['rol_nombre'];

function getUsers($conn) {
    $users = [];
    $sql = "SELECT id, nombre FROM usuarios ORDER BY nombre ASC";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
    return $users;
}

$all_users = getUsers($conn);

$conn->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Tareas | <?php echo htmlspecialchars($rol_nombre); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: sans-serif; }
        .task-card { 
            transition: all 0.3s ease; 
            border-left: 5px solid;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
        .card-header { font-weight: 700; background-color: #e9ecef; }
        .card-body p { margin-bottom: 0.5rem; }
        
        .status-pendiente { border-left-color: #ffc107; } 
        .status-en-proceso { border-left-color: #0d6efd; } 
        .status-completado { border-left-color: #198754; } 

        .header-section { background-color: #343a40; color: white; padding: 1.5rem 0; margin-bottom: 2rem; border-radius: 0 0 10px 10px; }
        .action-button { background-color: #6f42c1; border: none; }
        .action-button:hover { background-color: #5a369a; }
    </style>
</head>
<body>
    <div class="header-section">
        <div class="container">
            <h1 class="display-6">Sistema de Tareas por Equipos</h1>
            <p class="lead">Bienvenido, <?php echo htmlspecialchars($user_name); ?> (<span class="badge bg-light text-dark"><?php echo htmlspecialchars($rol_nombre); ?></span>)</p>
            <button id="logoutBtn" class="btn btn-sm btn-outline-light">Cerrar Sesión</button>
        </div>
    </div>

    <div class="container">
        
      
        <div id="alertContainer" class="position-fixed top-0 end-0 p-3" style="z-index: 1050;"></div>

       
        <div class="row">
            <div class="col-md-12 mb-4">
                <h2 class="mb-3">Mis Tareas y Proyectos</h2>
                
                <?php if ($rol_id == 2): ?>
                    <button class="btn btn-primary action-button mb-3" data-bs-toggle="modal" data-bs-target="#addTaskModal">
                        + Crear Nueva Tarea
                    </button>
                <?php endif; ?>
                
                <?php if ($rol_id == 1): ?>
                    <div class="card p-3 mb-4 bg-light">
                        <h4>Gestión de Administrador</h4>
                        <p>Total de Usuarios: <span id="userCount" class="fw-bold">...</span></p>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#manageUsersModal">
                            Administrar Usuarios y Roles
                        </button>
                    </div>
                <?php endif; ?>

                <div id="tasksContainer" class="row">
                </div>
            </div>
        </div>

    </div>

    <?php if ($rol_id == 2): ?>
    <div class="modal fade" id="addTaskModal" tabindex="-1" aria-labelledby="addTaskModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="addTaskModalLabel">Crear Nueva Tarea</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="taskForm">
                    <input type="hidden" id="taskId" name="id">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="taskTitle" class="form-label">Título</label>
                            <input type="text" class="form-control" id="taskTitle" name="titulo" required>
                        </div>
                        <div class="mb-3">
                            <label for="taskDescription" class="form-label">Descripción</label>
                            <textarea class="form-control" id="taskDescription" name="descripcion" rows="3"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="taskAssignee" class="form-label">Asignar a</label>
                            <select class="form-select" id="taskAssignee" name="asignado_a_id" required>
                                <option value="" disabled selected>Seleccione un miembro</option>
                                <?php foreach ($all_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['nombre']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3" id="statusFieldContainer" style="display:none;">
                            <label for="taskStatus" class="form-label">Estado</label>
                            <select class="form-select" id="taskStatus" name="estado">
                                <option value="Pendiente">Pendiente</option>
                                <option value="En proceso">En proceso</option>
                                <option value="Completado">Completado</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" class="btn btn-primary action-button">Guardar Tarea</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($rol_id == 1): ?>
    <div class="modal fade" id="manageUsersModal" tabindex="-1" aria-labelledby="manageUsersModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="manageUsersModalLabel">Administrar Usuarios y Roles</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 class="mb-3">Crear Nuevo Usuario</h6>
                    <form id="createUserForm" class="p-3 border rounded mb-4 bg-light">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <input type="text" class="form-control" name="nombre" placeholder="Nombre" required>
                            </div>
                            <div class="col-md-6">
                                <input type="email" class="form-control" name="email" placeholder="Email" required>
                            </div>
                            <div class="col-md-4">
                                <input type="password" class="form-control" name="contraseña" placeholder="Contraseña" required>
                            </div>
                            <div class="col-md-4">
                                <select class="form-select" name="rol_id" required>
                                    <option value="" disabled selected>Seleccionar Rol</option>
                                    <option value="1">Administrador</option>
                                    <option value="2">Gerente de proyecto</option>
                                    <option value="3">Miembro del equipo</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-success w-100">Crear Usuario</button>
                            </div>
                        </div>
                    </form>

                    <h6 class="mb-3">Lista de Usuarios Existentes</h6>
                    <ul class="list-group" id="userList">
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const userId = <?php echo json_encode($user_id); ?>;
            const userRolId = <?php echo json_encode($rol_id); ?>;
            const tasksContainer = document.getElementById('tasksContainer');
            const alertContainer = document.getElementById('alertContainer');
            const userList = document.getElementById('userList');
            
            function showToast(message, type = 'success') {
                const alertHtml = `
                    <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                        ${message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;
                const div = document.createElement('div');
                div.innerHTML = alertHtml;
                alertContainer.appendChild(div.firstChild);
                setTimeout(() => {
                    const alert = new bootstrap.Alert(div.firstChild);
                    alert.close();
                }, 5000);
            }


            async function fetchTasks() {
                try {
                    const response = await fetch('api_tasks.php?action=get_all_tasks');
                    const data = await response.json();
                    
                    if (data.success) {
                        renderTasks(data.tasks);
                    } else {
                        showToast('Error al cargar las tareas: ' + data.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error fetching tasks:', error);
                    showToast('Error de red al cargar las tareas.', 'danger');
                }
            }
            
            function renderTasks(tasks) {
                tasksContainer.innerHTML = '';
                if (tasks.length === 0) {
                    tasksContainer.innerHTML = '<p class="lead text-muted">No hay tareas para mostrar.</p>';
                    return;
                }

                const filteredTasks = tasks.filter(task => {
                    if (userRolId == 1) return true;
                    if (userRolId == 2) return task.creador_id == userId; 
                    if (userRolId == 3) return task.asignado_a_id == userId; 
                    return false;
                });

                if (filteredTasks.length === 0) {
                    tasksContainer.innerHTML = '<p class="lead text-muted">No hay tareas asignadas o creadas para tu rol.</p>';
                    return;
                }
                
                filteredTasks.forEach(task => {
                    const card = createTaskCard(task);
                    tasksContainer.appendChild(card);
                });
            }

            function createTaskCard(task) {
                const col = document.createElement('div');
                col.className = 'col-md-6 col-lg-4';
                
                const isManager = userRolId == 2 && task.creador_id == userId;
                const isMember = userRolId == 3 && task.asignado_a_id == userId;
                const isAdmin = userRolId == 1;

                const statusClass = 'status-' + task.estado.toLowerCase().replace(' ', '-');
                
                col.innerHTML = `
                    <div class="card shadow-sm task-card ${statusClass}">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            ${task.titulo}
                            <span class="badge bg-secondary">${task.estado}</span>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">ID: ${task.id} | Creada: ${task.fecha_creacion.substring(0, 10)}</p>
                            <p>${task.descripcion || 'Sin descripción.'}</p>
                            <p><strong>Creador:</strong> ${task.creador_nombre}</p>
                            <p><strong>Asignado a:</strong> ${task.asignado_nombre}</p>

                            <div class="mt-3">
                                ${isManager || isAdmin ? `<button class="btn btn-sm btn-info edit-task me-2" data-task-id="${task.id}">Editar</button>` : ''}
                                ${isManager || isAdmin ? `<button class="btn btn-sm btn-danger delete-task" data-task-id="${task.id}">Eliminar</button>` : ''}
                                ${isMember ? `
                                    <div class="input-group">
                                        <select class="form-select form-select-sm task-status-select" data-task-id="${task.id}">
                                            <option value="Pendiente" ${task.estado === 'Pendiente' ? 'selected' : ''}>Pendiente</option>
                                            <option value="En proceso" ${task.estado === 'En proceso' ? 'selected' : ''}>En proceso</option>
                                            <option value="Completado" ${task.estado === 'Completado' ? 'selected' : ''}>Completado</option>
                                        </select>
                                    </div>
                                ` : ''}
                            </div>
                        </div>
                    </div>
                `;

                if (isMember) {
                    col.querySelector('.task-status-select').addEventListener('change', function(e) {
                        const newStatus = e.target.value;
                        updateTaskStatus(task.id, newStatus);
                    });
                }
                
                if (isManager || isAdmin) {
                    col.querySelector('.edit-task')?.addEventListener('click', () => populateEditModal(task));
                    col.querySelector('.delete-task')?.addEventListener('click', () => deleteTask(task.id, task.titulo));
                }

                return col;
            }


            async function submitTask(e) {
                e.preventDefault();
                const form = e.target;
                const taskId = document.getElementById('taskId').value;
                const action = taskId ? 'update_task' : 'create_task';

                const formData = new FormData(form);
                formData.append('action', action);

                try {
                    const response = await fetch('api_tasks.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();

                    if (data.success) {
                        showToast(data.message, 'success');
                        bootstrap.Modal.getInstance(document.getElementById('addTaskModal')).hide();
                        fetchTasks(); 
                    } else {
                        showToast('Error al guardar la tarea: ' + data.message, 'danger');
                    }
                } catch (error) {
                    console.error('Error submitting task:', error);
                    showToast('Error de red al guardar la tarea.', 'danger');
                }
            }

            async function deleteTask(taskId, taskTitle) {
                if (!confirm(`¿Estás seguro de que quieres eliminar la tarea "${taskTitle}"?`)) {
                    return;
                }
                try {
                    const response = await fetch('api_tasks.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=delete_task&id=${taskId}`
                    });
                    const data = await response.json();

                    if (data.success) {
                        showToast(data.message, 'success');
                        fetchTasks(); 
                    } else {
                        showToast('Error al eliminar la tarea: ' + data.message, 'danger');
                    }
                } catch (error) {
                    showToast('Error de red al eliminar la tarea.', 'danger');
                }
            }

            async function updateTaskStatus(taskId, newStatus) {
                try {
                    const response = await fetch('api_tasks.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=update_status&id=${taskId}&estado=${newStatus}`
                    });
                    const data = await response.json();

                    if (data.success) {
                        showToast(`Estado de tarea #${taskId} actualizado a: ${newStatus}`, 'info');
                        fetchTasks(); 
                        showToast('Error al actualizar estado: ' + data.message, 'danger');
                    }
                } catch (error) {
                    showToast('Error de red al actualizar estado.', 'danger');
                }
            }

            async function fetchUsers() {
                if (userRolId != 1) return; 
                try {
                    const response = await fetch('api_tasks.php?action=get_all_users');
                    const data = await response.json();
                    
                    if (data.success) {
                        document.getElementById('userCount').textContent = data.users.length;
                        renderUserList(data.users);
                    } else {
                        showToast('Error al cargar usuarios: ' + data.message, 'danger');
                    }
                } catch (error) {
                    showToast('Error de red al cargar usuarios.', 'danger');
                }
            }
            
            function renderUserList(users) {
                userList.innerHTML = '';
                users.forEach(user => {
                    const li = document.createElement('li');
                    li.className = 'list-group-item d-flex justify-content-between align-items-center';
                    li.innerHTML = `
                        <div>
                            <strong>${user.nombre}</strong> (${user.email}) - 
                            <span class="badge bg-primary">${user.rol_nombre}</span>
                        </div>
                        <button class="btn btn-sm btn-danger delete-user" data-user-id="${user.id}" ${user.id == userId ? 'disabled' : ''}>Eliminar</button>
                    `;

                    li.querySelector('.delete-user').addEventListener('click', () => deleteUser(user.id, user.nombre));
                    userList.appendChild(li);
                });
            }

            async function submitNewUser(e) {
                e.preventDefault();
                const form = e.target;
                const formData = new FormData(form);
                formData.append('action', 'create_user');

                try {
                    const response = await fetch('api_tasks.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();

                    if (data.success) {
                        showToast(data.message, 'success');
                        form.reset();
                        fetchUsers(); 
                    } else {
                        showToast('Error al crear usuario: ' + data.message, 'danger');
                    }
                } catch (error) {
                    showToast('Error de red al crear usuario.', 'danger');
                }
            }

            async function deleteUser(deleteUserId, userName) {
                if (!confirm(`¿Estás seguro de que quieres eliminar el usuario "${userName}"? Esto eliminará sus tareas.`)) {
                    return;
                }
                try {
                    const response = await fetch('api_tasks.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=delete_user&id=${deleteUserId}`
                    });
                    const data = await response.json();

                    if (data.success) {
                        showToast(data.message, 'success');
                        fetchUsers(); 
                        fetchTasks(); 
                    } else {
                        showToast('Error al eliminar usuario: ' + data.message, 'danger');
                    }
                } catch (error) {
                    showToast('Error de red al eliminar usuario.', 'danger');
                }
            }

            const taskForm = document.getElementById('taskForm');
            if (taskForm) {
                taskForm.addEventListener('submit', submitTask);
            }

            function populateEditModal(task) {
                const modal = new bootstrap.Modal(document.getElementById('addTaskModal'));
                document.getElementById('addTaskModalLabel').textContent = `Editar Tarea #${task.id}`;
                document.getElementById('taskId').value = task.id;
                document.getElementById('taskTitle').value = task.titulo;
                document.getElementById('taskDescription').value = task.descripcion;
                document.getElementById('taskAssignee').value = task.asignado_a_id;
                
                document.getElementById('statusFieldContainer').style.display = 'block';
                document.getElementById('taskStatus').value = task.estado;

                modal.show();
            }

            const addTaskModal = document.getElementById('addTaskModal');
            if (addTaskModal) {
                addTaskModal.addEventListener('hidden.bs.modal', function () {
                    document.getElementById('taskForm').reset();
                    document.getElementById('taskId').value = '';
                    document.getElementById('addTaskModalLabel').textContent = 'Crear Nueva Tarea';
                    document.getElementById('statusFieldContainer').style.display = 'none';
                });
            }

            const createUserForm = document.getElementById('createUserForm');
            if (createUserForm) {
                createUserForm.addEventListener('submit', submitNewUser);
            }
            
            document.getElementById('logoutBtn').addEventListener('click', async function() {
                try {
                    await fetch('api_tasks.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=logout'
                    });
                    window.location.href = 'index.html';
                } catch (error) {
                    console.error("Error logging out:", error);
                    window.location.href = 'index.html'; 
                }
            });

            fetchTasks();
            if (userRolId == 1) {
                fetchUsers();
            }
        });
    </script>
</body>
</html>