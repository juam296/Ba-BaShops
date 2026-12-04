<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

session_start();
require_once __DIR__ . '/../config/conexion.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
} else {
    $input = $_POST;
}

$email    = filter_var(trim((string)($input['email'] ?? '')), FILTER_SANITIZE_EMAIL);
$password = (string)($input['password'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Debes ingresar tu correo y contraseña.']);
    exit;
}

try {
    // 1. Buscar usuario y su rol
    $stmt = $pdo->prepare(
        'SELECT u.id, u.nombre, u.correo, u.password, u.id_rol, u.intentos_fallidos, u.bloqueado_hasta, r.nombre_rol
         FROM usuarios u
         LEFT JOIN roles r ON r.id = u.id_rol
         WHERE u.correo = :correo
         LIMIT 1'
    );
    $stmt->execute([':correo' => $email]);
    $usuario = $stmt->fetch();

    // Mensaje genérico para no revelar si el correo existe o no
    $mensajeCredencialesInvalidas = 'Correo o contraseña incorrectos.';

    if (!$usuario) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => $mensajeCredencialesInvalidas]);
        exit;
    }

    // 2. Verificar si está temporalmente bloqueado por intentos fallidos
    $ahora = new DateTime();
    if (!empty($usuario['bloqueado_hasta'])) {
        $bloqueadoHasta = new DateTime((string)$usuario['bloqueado_hasta']);
        if ($ahora < $bloqueadoHasta) {
            http_response_code(429);
            echo json_encode([
                'ok' => false,
                'message' => 'Demasiados intentos fallidos. Intenta de nuevo en unos minutos.'
            ]);
            exit;
        }
    }

    // 3. Verificar contraseña contra el hash guardado
    if (!password_verify($password, (string)$usuario['password'])) {
        $intentos = (int)$usuario['intentos_fallidos'] + 1;
        $maxIntentos = 5;

        if ($intentos >= $maxIntentos) {
            $expira = (new DateTime())->modify('+15 minutes')->format('Y-m-d H:i:s');
            $stmtLock = $pdo->prepare(
                'UPDATE usuarios
                 SET intentos_fallidos = :intentos, bloqueado_hasta = :bloqueado_hasta
                 WHERE id = :id'
            );
            $stmtLock->execute([
                ':intentos'        => $intentos,
                ':bloqueado_hasta' => $expira,
                ':id'              => $usuario['id'],
            ]);

            http_response_code(429);
            echo json_encode([
                'ok' => false,
                'message' => 'Has superado el límite de intentos. Cuenta bloqueada por 15 minutos.'
            ]);
            exit;
        } else {
            $stmtFail = $pdo->prepare(
                'UPDATE usuarios
                 SET intentos_fallidos = :intentos
                 WHERE id = :id'
            );
            $stmtFail->execute([
                ':intentos' => $intentos,
                ':id'       => $usuario['id'],
            ]);

            $restantes = $maxIntentos - $intentos;
            http_response_code(401);
            echo json_encode([
                'ok' => false,
                'message' => "$mensajeCredencialesInvalidas Te quedan $restantes intento(s)."
            ]);
            exit;
        }
    }

    // 4. Login correcto: resetear intentos fallidos y generar token de sesión
    $stmtReset = $pdo->prepare(
        'UPDATE usuarios
         SET intentos_fallidos = 0, bloqueado_hasta = NULL
         WHERE id = :id'
    );
    $stmtReset->execute([':id' => $usuario['id']]);

    session_regenerate_id(true);
    $sessionToken = bin2hex(random_bytes(32));

    $_SESSION['auth'] = [
        'usuario_id' => (int)$usuario['id'],
        'nombre'     => $usuario['nombre'],
        'correo'     => $usuario['correo'],
        'id_rol'     => (int)$usuario['id_rol'],
        'rol'        => $usuario['nombre_rol'] ?? '',
        'token'      => $sessionToken,
        'login_at'   => time(),
    ];

    http_response_code(200);
    echo json_encode([
        'ok'           => true,
        'message'      => '¡Inicio de sesión exitoso!',
        'session_token'=> $sessionToken,
        'usuario'      => [
            'id'     => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'id_rol' => (int)$usuario['id_rol'],
            'rol'    => $usuario['nombre_rol'] ?? '',
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok'      => false,
        'message' => 'Error interno al intentar iniciar sesión.',
    ]);
}