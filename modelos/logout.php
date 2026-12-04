<?php
declare(strict_types=1);

require_once __DIR__ . '/sesion_seguridad.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

// Invalidar explícitamente el token antes de destruir la sesión (Criterio 2)
if (isset($_SESSION['auth']) && is_array($_SESSION['auth'])) {
    $_SESSION['auth']['token'] = '';
    $_SESSION['auth']['revocado'] = true;
}

destruirSesionSegura();

if (esPeticionJson()) {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'      => true,
        'message' => 'Sesión cerrada y token invalidado correctamente.'
    ]);
    exit;
}

header('Location: ../vista/login.html?logout=1');
exit;