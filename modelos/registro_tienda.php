<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = (stripos($contentType, 'application/json') !== false)
    ? (json_decode(file_get_contents('php://input'), true) ?? [])
    : $_POST;

$nombre          = trim((string)($input['nombre'] ?? ''));
$documento       = preg_replace('/\D+/', '', (string)($input['documento'] ?? ''));
$correo          = filter_var(trim((string)($input['email'] ?? ($input['correo'] ?? ''))), FILTER_SANITIZE_EMAIL);
$password        = (string)($input['password'] ?? '');
$confirmPassword = (string)($input['confirmPassword'] ?? '');
$nombreNegocio   = trim((string)($input['nombre_negocio'] ?? ''));
$nit             = trim((string)($input['nit'] ?? ''));
$telefono        = trim((string)($input['telefono'] ?? ''));
$direccion       = trim((string)($input['direccion'] ?? ''));

if ($nombre === '' || $documento === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Completa correctamente los datos del representante.']);
    exit;
}

if (strlen($password) < 6 || $password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres y coincidir.']);
    exit;
}

if ($nombreNegocio === '' || $nit === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'El nombre de la tienda y el NIT son obligatorios.']);
    exit;
}

try {
    $stmtCheck = $pdo->prepare(
        'SELECT id FROM usuarios WHERE correo = :correo OR documento = :documento OR nit = :nit LIMIT 1'
    );
    $stmtCheck->execute([
        ':correo'    => $correo,
        ':documento' => $documento,
        ':nit'       => $nit,
    ]);

    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Ya existe una cuenta registrada con ese correo, documento o NIT.']);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmtInsert = $pdo->prepare(
        'INSERT INTO usuarios
            (nombre, documento, correo, password, id_rol, nombre_negocio, nit, estado_aprobacion, estado, telefono, direccion)
         VALUES
            (:nombre, :documento, :correo, :password, 2, :nombre_negocio, :nit, "pendiente", "activo", :telefono, :direccion)'
    );

    $stmtInsert->execute([
        ':nombre'         => $nombre,
        ':documento'      => $documento,
        ':correo'         => $correo,
        ':password'       => $passwordHash,
        ':nombre_negocio' => $nombreNegocio,
        ':nit'            => $nit,
        ':telefono'       => $telefono !== '' ? $telefono : null,
        ':direccion'      => $direccion !== '' ? $direccion : null,
    ]);

    http_response_code(201);
    echo json_encode([
        'ok'                => true,
        'message'           => '¡Tienda registrada con éxito! Estado inicial: pendiente de aprobación.',
        'usuario_id'        => (int)$pdo->lastInsertId(),
        'estado_aprobacion' => 'pendiente',
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo completar el registro de la tienda.']);
}