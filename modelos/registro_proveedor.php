<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido.']);
    exit;
}

$nombre_negocio = trim($_POST['nombre_negocio'] ?? '');
$nit            = trim($_POST['nit'] ?? '');
$nombre         = trim($_POST['nombre'] ?? '');
$documento      = trim($_POST['documento'] ?? '');
$correo         = trim($_POST['correo'] ?? '');
$telefono       = trim($_POST['telefono'] ?? '');
$direccion      = trim($_POST['direccion'] ?? '');
$password       = $_POST['password'] ?? '';

if ($nombre_negocio === '' || $nit === '' || $nombre === '' || $documento === '' || $correo === '' || $telefono === '' || $direccion === '' || $password === '') {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son obligatorios.']);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'El correo electrónico no es válido.']);
    exit;
}

try {
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE correo = :correo OR documento = :documento OR nit = :nit LIMIT 1");
    $check->execute([':correo' => $correo, ':documento' => $documento, ':nit' => $nit]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ya existe una cuenta con ese correo, documento o NIT.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuarios (nombre, documento, correo, password, id_rol, nombre_negocio, nit, estado_aprobacion, estado, telefono, direccion)
            VALUES (:nombre, :documento, :correo, :password, 3, :nombre_negocio, :nit, 'pendiente', 'activo', :telefono, :direccion)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nombre'         => $nombre,
        ':documento'      => $documento,
        ':correo'         => $correo,
        ':password'       => $hash,
        ':nombre_negocio' => $nombre_negocio,
        ':nit'            => $nit,
        ':telefono'       => $telefono,
        ':direccion'      => $direccion
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Solicitud registrada con éxito. Quedará en estado pendiente de aprobación hasta que el administrador la valide.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al registrar proveedor.']);
}