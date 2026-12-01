<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

// Soporta tanto FormData / application/x-www-form-urlencoded como JSON
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

$nombre          = trim((string)($input['nombre'] ?? ''));
$tipoDoc         = trim((string)($input['tipoDoc'] ?? ''));
$documento       = preg_replace('/\D+/', '', (string)($input['documento'] ?? ''));
$email           = filter_var(trim((string)($input['email'] ?? '')), FILTER_SANITIZE_EMAIL);
$telefono        = trim((string)($input['telefono'] ?? ''));
$password        = (string)($input['password'] ?? '');
$confirmPassword = (string)($input['confirmPassword'] ?? '');

// Validaciones en servidor
if ($nombre === '' || mb_strlen($nombre) < 3) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa un nombre completo válido.']);
    exit;
}

$tiposPermitidos = ['CC', 'CE', 'TI'];
if (!in_array($tipoDoc, $tiposPermitidos, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Selecciona un tipo de documento válido.']);
    exit;
}

if ($documento === '' || strlen($documento) < 5) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa un número de documento válido.']);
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

try {
    // Verificar si ya existe el correo o el documento
    $stmtCheck = $pdo->prepare(
        'SELECT id, email, documento FROM clientes WHERE email = :email OR documento = :documento LIMIT 1'
    );
    $stmtCheck->execute([
        ':email'     => $email,
        ':documento' => $documento,
    ]);
    $existente = $stmtCheck->fetch();

    if ($existente) {
        http_response_code(409);
        $campo = ($existente['email'] === $email) ? 'correo electrónico' : 'número de documento';
        echo json_encode([
            'ok' => false,
            'message' => "Ya existe una cuenta registrada con ese $campo."
        ]);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmtInsert = $pdo->prepare(
        'INSERT INTO clientes (nombre, tipo_doc, documento, email, telefono, password_hash)
         VALUES (:nombre, :tipo_doc, :documento, :email, :telefono, :password_hash)'
    );

    $stmtInsert->execute([
        ':nombre'        => $nombre,
        ':tipo_doc'      => $tipoDoc,
        ':documento'     => $documento,
        ':email'         => $email,
        ':telefono'      => $telefono !== '' ? $telefono : null,
        ':password_hash' => $passwordHash,
    ]);

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'message' => '¡Registro exitoso en Ba&BaShops!',
        'cliente_id' => (int)$pdo->lastInsertId()
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'message' => 'No se pudo completar el registro. Intenta de nuevo.'
    ]);
}