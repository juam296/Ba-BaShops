<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function esPeticionApi(): bool
{
    $accept  = $_SERVER['HTTP_ACCEPT'] ?? '';
    $reqWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return stripos($accept, 'application/json') !== false || strtolower($reqWith) === 'xmlhttprequest';
}

function exigirRol(array $rolesPermitidos): array
{
    if (empty($_SESSION['usuario_id']) || empty($_SESSION['id_rol'])) {
        if (esPeticionApi()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'       => false,
                'message'  => 'Debes iniciar sesión para continuar.',
                'redirect' => '../vista/login.html',
            ]);
            exit;
        }
        header('Location: ../vista/login.html');
        exit;
    }

    $idRolActual = (int)$_SESSION['id_rol'];

    if (!in_array($idRolActual, $rolesPermitidos, true)) {
        if (esPeticionApi()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'       => false,
                'message'  => 'Permiso denegado: tu rol no tiene acceso a esta sección.',
                'redirect' => '../vista/login.html?error=permiso_denegado',
            ]);
            exit;
        }
        header('Location: ../vista/login.html?error=permiso_denegado');
        exit;
    }

    return [
        'usuario_id'     => (int)$_SESSION['usuario_id'],
        'nombre'         => (string)($_SESSION['nombre'] ?? ''),
        'id_rol'         => $idRolActual,
        'nombre_rol'     => (string)($_SESSION['nombre_rol'] ?? ''),
        'nombre_negocio' => $_SESSION['nombre_negocio'] ?? null,
    ];
}