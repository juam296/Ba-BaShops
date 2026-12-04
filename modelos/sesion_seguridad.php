<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Tiempo máximo de inactividad en segundos (900s = 15 minutos; para pruebas puedes bajarlo a 30)
const TIEMPO_INACTIVIDAD_MAX = 900;

function esPeticionJson(): bool
{
    $accept  = $_SERVER['HTTP_ACCEPT'] ?? '';
    $reqWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return stripos($accept, 'application/json') !== false || strtolower($reqWith) === 'xmlhttprequest';
}

function destruirSesionSegura(): void
{
    if (isset($_SESSION['auth'])) {
        $_SESSION['auth']['token'] = null;
        unset($_SESSION['auth']);
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();
}

function verificarSesionActiva(bool $exigirAuth = true): array
{
    $auth = $_SESSION['auth'] ?? null;

    if (!is_array($auth) || empty($auth['token']) || empty($auth['usuario_id'])) {
        if (!$exigirAuth) {
            return ['activa' => false, 'motivo' => 'sin_sesion'];
        }
        destruirSesionSegura();
        if (esPeticionJson()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'expired' => true,
                'message' => 'No hay una sesión activa. Inicia sesión nuevamente.'
            ]);
            exit;
        }
        header('Location: ../vista/login.html');
        exit;
    }

    $ahora = time();
    $ultimaActividad = (int)($auth['ultima_actividad'] ?? $auth['login_at'] ?? $ahora);

    // Criterio 1: Timeout automático por inactividad
    if (($ahora - $ultimaActividad) > TIEMPO_INACTIVIDAD_MAX) {
        destruirSesionSegura();
        if (esPeticionJson()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'      => false,
                'expired' => true,
                'message' => 'Tu sesión se cerró automáticamente por inactividad.'
            ]);
            exit;
        }
        header('Location: ../vista/login.html?motivo=inactividad');
        exit;
    }

    // Renovar marca de tiempo de actividad
    $_SESSION['auth']['ultima_actividad'] = $ahora;

    return [
        'activa'  => true,
        'usuario' => $_SESSION['auth'],
    ];
}