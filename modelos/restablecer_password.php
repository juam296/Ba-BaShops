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

$token           = trim((string)($input['token'] ?? ''));
$password        = (string)($input['password'] ?? '');
$confirmPassword = (string)($input['confirmPassword'] ?? '');

if ($token === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Token de recuperación faltante.']);
    exit;
}

// Clave segura: mínimo 8 caracteres, al menos 1 mayúscula, 1 minúscula y 1 número
if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
    http_response_code(400);
    echo json_encode([
        'ok' => false,
        'message' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.'
    ]);
    exit;
}

if ($password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Las contraseñas no coinciden.']);
    exit;
}

try {
    $tokenHash = hash('sha256', $token);

    $stmt = $pdo->prepare(
        'SELECT id, id_usuario, expira_en, usado
         FROM recuperacion_password
         WHERE token_hash = :token_hash
         LIMIT 1'
    );
    $stmt->execute([':token_hash' => $tokenHash]);
    $registroToken = $stmt->fetch();

    if (!$registroToken || (int)$registroToken['usado'] === 1) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'El enlace de recuperación no es válido o ya fue utilizado.']);
        exit;
    }

    $ahora    = new DateTime();
    $expiraEn = new DateTime((string)$registroToken['expira_en']);
    if ($ahora > $expiraEn) {
        http_response_code(410);
        echo json_encode(['ok' => false, 'message' => 'El enlace ha expirado (límite de 15 minutos). Solicita uno nuevo.']);
        exit;
    }

    $pdo->beginTransaction();

    $nuevoHash = password_hash($password, PASSWORD_DEFAULT);

    // Actualizar clave y limpiar bloqueo previo si existía
    $stmtUpdateUser = $pdo->prepare(
        'UPDATE usuarios
         SET password = :password, intentos_fallidos = 0, bloqueado_hasta = NULL
         WHERE id = :id_usuario'
    );
    $stmtUpdateUser->execute([
        ':password'   => $nuevoHash,
        ':id_usuario' => $registroToken['id_usuario'],
    ]);

    // Marcar token como usado
    $stmtMarcarUsado = $pdo->prepare(
        'UPDATE recuperacion_password SET usado = 1 WHERE id = :id'
    );
    $stmtMarcarUsado->execute([':id' => $registroToken['id']]);

    $pdo->commit();

    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'message' => '¡Contraseña restablecida con éxito! Ya puedes iniciar sesión.'
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo actualizar la contraseña. Intenta de nuevo.']);
}