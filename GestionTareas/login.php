<?php
session_start();
require_once 'db_config.php';

$_SESSION = array();

$response = ['success' => false, 'message' => 'Error de inicio de sesión.', 'redirect' => ''];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $sql = "SELECT u.id, u.nombre, u.contraseña, r.rol_nombre, r.rol_id 
            FROM usuarios u
            JOIN roles r ON u.rol_id = r.rol_id
            WHERE u.email = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['contraseña'])) {
        
            $_SESSION['loggedin'] = true;
            $_SESSION['id'] = $user['id'];
            $_SESSION['nombre'] = $user['nombre'];
            $_SESSION['rol_id'] = $user['rol_id'];
            $_SESSION['rol_nombre'] = $user['rol_nombre'];

            $response['success'] = true;
            $response['message'] = 'Inicio de sesión exitoso.';
            $response['redirect'] = 'dashboard.php'; 

        } else {
            $response['message'] = 'Contraseña incorrecta.';
        }
    } else {
        $response['message'] = 'No se encontró el usuario con ese email.';
    }
    $stmt->close();
}

$conn->close();
header('Content-Type: application/json');
echo json_encode($response);
exit;
?>