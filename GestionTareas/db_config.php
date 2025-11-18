<?php

define('DB_SERVER', 'localhost');

define('DB_USERNAME', 'root'); 

define('DB_PASSWORD','');     

define('DB_NAME', 'task_manager_db');

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);


if ($conn->connect_error) {
    
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}
?>