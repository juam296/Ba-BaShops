<?php
declare(strict_types=1);

function verificarSesion(array $rolesPermitidos = []): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $idUsuario = $_SESSION['usuario_id'] ?? $_SESSION['id'] ?? $_SESSION['id_usuario'] ?? null;
    $idRol     = $_SESSION['id_rol'] ?? $_SESSION['rol'] ?? null;

    if (empty($idUsuario) || $idRol === null) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'  => false,
            'redirect' => 'login.html',
            'message'  => 'Sesión no iniciada.'
        ]);
        exit;
    }

    // Normaliza las claves para que cualquier endpoint encuentre el ID sin warnings
    $_SESSION['id'] = (int)$idUsuario;
    $_SESSION['usuario_id'] = (int)$idUsuario;

    if (!empty($rolesPermitidos) && !in_array((int)$idRol, array_map('intval', $rolesPermitidos), true)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'  => false,
            'redirect' => 'login.html',
            'message'  => 'No tienes permisos para esta acción.'
        ]);
        exit;
    }
}