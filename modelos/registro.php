<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$nombre    = trim($_POST['nombre'] ?? '');
$documento = trim($_POST['documento'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$correo    = trim($_POST['correo'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$password  = $_POST['password'] ?? '';

if ($nombre === '' || $documento === '' || $telefono === '' || $correo === '' || $direccion === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Correo electrónico no válido.']);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo OR documento = :documento LIMIT 1");
    $check->execute([':correo' => $correo, ':documento' => $documento]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ya existe un usuario con ese correo o documento.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuarios (nombre, documento, correo, password, id_rol, estado_aprobacion, estado, telefono, direccion)
            VALUES (:nombre, :documento, :correo, :password, 1, 'aprobado', 'activo', :telefono, :direccion)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre'    => $nombre,
        ':documento' => $documento,
        ':correo'    => $correo,
        ':password'  => $hash,
        ':telefono'  => $telefono,
        ':direccion' => $direccion
    ]);

    echo json_encode(['success' => true, 'message' => '¡Registro exitoso! Redirigiendo al inicio de sesión...']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al registrar cliente.']);
}