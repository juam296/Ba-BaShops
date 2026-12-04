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
if (stripos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

// Datos del representante / acceso
$nombre          = trim((string)($input['nombre'] ?? ''));
$email           = filter_var(trim((string)($input['email'] ?? '')), FILTER_SANITIZE_EMAIL);
$password        = (string)($input['password'] ?? '');
$confirmPassword = (string)($input['confirmPassword'] ?? '');

// Datos de la tienda (Criterio 1 de HU 2)
$nombreTienda    = trim((string)($input['nombre_tienda'] ?? ''));
$tipoDoc         = trim((string)($input['tipoDoc'] ?? 'NIT'));
$nitDocumento    = preg_replace('/[^A-Za-z0-9\-]/', '', trim((string)($input['nit_documento'] ?? '')));
$telefono        = trim((string)($input['telefono'] ?? ''));
$ciudad          = trim((string)($input['ciudad'] ?? ''));
$direccion       = trim((string)($input['direccion'] ?? ''));

// Validaciones en servidor
if ($nombre === '' || mb_strlen($nombre) < 3) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa el nombre del representante.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa un correo electrónico válido.']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres.']);
    exit;
}

if ($password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Las contraseñas no coinciden.']);
    exit;
}

if ($nombreTienda === '' || mb_strlen($nombreTienda) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa el nombre de la tienda.']);
    exit;
}

$docsPermitidos = ['NIT', 'CC', 'CE'];
if (!in_array($tipoDoc, $docsPermitidos, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Selecciona un tipo de documento válido.']);
    exit;
}

if ($nitDocumento === '' || strlen($nitDocumento) < 5) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa un NIT o documento válido.']);
    exit;
}

if ($telefono === '' || $ciudad === '' || $direccion === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Completa teléfono, ciudad y dirección de la tienda.']);
    exit;
}

try {
    // 1. Verificar duplicados en usuarios (correo) y tiendas (NIT/documento)
    $stmtCorreo = $pdo->prepare('SELECT id FROM usuarios WHERE correo = :correo LIMIT 1');
    $stmtCorreo->execute([':correo' => $email]);
    if ($stmtCorreo->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Ya existe una cuenta registrada con ese correo electrónico.']);
        exit;
    }

    $stmtNit = $pdo->prepare('SELECT id FROM tiendas WHERE nit_documento = :nit LIMIT 1');
    $stmtNit->execute([':nit' => $nitDocumento]);
    if ($stmtNit->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'message' => 'Ya existe una tienda registrada con ese NIT o documento.']);
        exit;
    }

    // 2. Transacción: crear usuario (rol tienda) + tienda en estado 'pendiente'
    $pdo->beginTransaction();

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $idRolTienda  = 3; // Ajusta este ID según tu tabla roles

    $stmtUser = $pdo->prepare(
        'INSERT INTO usuarios (nombre, correo, password, id_rol)
         VALUES (:nombre, :correo, :password, :id_rol)'
    );
    $stmtUser->execute([
        ':nombre'   => $nombre,
        ':correo'   => $email,
        ':password' => $passwordHash,
        ':id_rol'   => $idRolTienda,
    ]);

    $usuarioId = (int)$pdo->lastInsertId();

    $stmtTienda = $pdo->prepare(
        'INSERT INTO tiendas (id_usuario, nombre_tienda, tipo_doc, nit_documento, telefono, ciudad, direccion, estado)
         VALUES (:id_usuario, :nombre_tienda, :tipo_doc, :nit_documento, :telefono, :ciudad, :direccion, :estado)'
    );
    $stmtTienda->execute([
        ':id_usuario'    => $usuarioId,
        ':nombre_tienda' => $nombreTienda,
        ':tipo_doc'      => $tipoDoc,
        ':nit_documento' => $nitDocumento,
        ':telefono'      => $telefono,
        ':ciudad'        => $ciudad,
        ':direccion'     => $direccion,
        ':estado'        => 'pendiente', // Criterio 2 de HU 2
    ]);

    $tiendaId = (int)$pdo->lastInsertId();
    $pdo->commit();

    http_response_code(201);
    echo json_encode([
        'ok'         => true,
        'message'    => '¡Solicitud de tienda enviada! Quedará pendiente de aprobación por el administrador.',
        'usuario_id' => $usuarioId,
        'tienda_id'  => $tiendaId,
        'estado'     => 'pendiente',
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'No se pudo completar el registro de la tienda. Intenta de nuevo.',
    ]);
}