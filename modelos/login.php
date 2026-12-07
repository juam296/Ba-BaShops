<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../config/conexion.php';

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$input = (stripos($contentType, 'application/json') !== false)
    ? (json_decode(file_get_contents('php://input'), true) ?? [])
    : $_POST;

$correo   = filter_var(trim((string)($input['email'] ?? ($input['correo'] ?? ''))), FILTER_SANITIZE_EMAIL);
$password = (string)($input['password'] ?? '');

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || $password === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Debes ingresar tu correo y contraseña.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT u.id, u.nombre, u.correo, u.password, u.id_rol, u.nombre_negocio,
                u.estado_aprobacion, u.estado, r.nombre_rol
         FROM usuarios u
         INNER JOIN roles r ON r.id_rol = u.id_rol
         WHERE u.correo = :correo
         LIMIT 1'
    );
    $stmt->execute([':correo' => $correo]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, (string)$usuario['password'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Correo o contraseña incorrectos.']);
        exit;
    }

    if (($usuario['estado'] ?? 'activo') !== 'activo') {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Tu cuenta está bloqueada. Contacta al administrador.']);
        exit;
    }

    $idRol = (int)$usuario['id_rol'];
    if (in_array($idRol, [2, 3], true) && ($usuario['estado_aprobacion'] ?? 'pendiente') !== 'aprobado') {
        http_response_code(403);
        echo json_encode([
            'ok' => false,
            'message' => 'Tu cuenta aún está pendiente de aprobación por el administrador.'
        ]);
        exit;
    }

    session_regenerate_id(true);

    $_SESSION['usuario_id']     = (int)$usuario['id'];
    $_SESSION['nombre']         = (string)$usuario['nombre'];
    $_SESSION['correo']         = (string)$usuario['correo'];
    $_SESSION['id_rol']         = $idRol;
    $_SESSION['nombre_rol']     = (string)$usuario['nombre_rol'];
    $_SESSION['nombre_negocio'] = $usuario['nombre_negocio'];

    // Rutas listas para que Juan las ajuste en HU 5
    $rutasPorRol = [
        1 => 'tienda_online.html',
        2 => 'panel_tienda.html',
        3 => 'panel_proveedor.html',
        4 => 'panel_admin.html',
    ];

    http_response_code(200);
    echo json_encode([
        'ok'       => true,
        'message'  => '¡Bienvenido, ' . $usuario['nombre'] . '!',
        'redirect' => $rutasPorRol[$idRol] ?? 'index.html',
        'usuario'  => [
            'id'         => (int)$usuario['id'],
            'nombre'     => (string)$usuario['nombre'],
            'id_rol'     => $idRol,
            'nombre_rol' => (string)$usuario['nombre_rol'],
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'Error interno al iniciar sesión.']);
}