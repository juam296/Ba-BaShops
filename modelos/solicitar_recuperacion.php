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

$email = filter_var(trim((string)($input['email'] ?? '')), FILTER_SANITIZE_EMAIL);

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Ingresa un correo electrónico válido.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, nombre, correo FROM usuarios WHERE correo = :correo LIMIT 1');
    $stmt->execute([':correo' => $email]);
    $usuario = $stmt->fetch();

    // Mensaje neutro por seguridad (no revela si el correo existe en la BD)
    $mensajeGenerico = 'Si el correo existe en Ba-BaShops, hemos enviado un enlace de recuperación válido por 15 minutos.';

    if (!$usuario) {
        http_response_code(200);
        echo json_encode(['ok' => true, 'message' => $mensajeGenerico]);
        exit;
    }

    // Invalidar tokens anteriores no usados de este usuario
    $stmtInvalidar = $pdo->prepare(
        'UPDATE recuperacion_password SET usado = 1 WHERE id_usuario = :id_usuario AND usado = 0'
    );
    $stmtInvalidar->execute([':id_usuario' => $usuario['id']]);

    // Generar token temporal y hash
    $tokenPlano = bin2hex(random_bytes(32));
    $tokenHash  = hash('sha256', $tokenPlano);
    $expiraEn   = (new DateTime())->modify('+15 minutes')->format('Y-m-d H:i:s');

    $stmtInsert = $pdo->prepare(
        'INSERT INTO recuperacion_password (id_usuario, token_hash, expira_en, usado)
         VALUES (:id_usuario, :token_hash, :expira_en, 0)'
    );
    $stmtInsert->execute([
        ':id_usuario' => $usuario['id'],
        ':token_hash' => $tokenHash,
        ':expira_en'  => $expiraEn,
    ]);

    // Construir URL dinámica según tu carpeta local/servidor
    $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host      = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $basePath  = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
    $enlace    = "{$protocolo}://{$host}{$basePath}/vista/restablecer_password.html?token=" . urlencode($tokenPlano);

    $asunto  = 'Recuperación de contraseña - Ba-BaShops';
    $cuerpo  = "Hola {$usuario['nombre']},\n\n"
             . "Solicitaste restablecer tu contraseña en Ba-BaShops.\n"
             . "Usa este enlace (expira en 15 minutos):\n{$enlace}\n\n"
             . "Si no solicitaste este cambio, ignora este mensaje.";
    $headers = "From: no-reply@babashops.local\r\nContent-Type: text/plain; charset=UTF-8";

    $enviado = @mail($usuario['correo'], $asunto, $cuerpo, $headers);

    $respuesta = [
        'ok'      => true,
        'message' => $mensajeGenerico,
    ];

    // Solo en entorno local facilitamos el enlace para pruebas si mail() no envía correo real
    $esLocal = in_array($host, ['localhost', '127.0.0.1'], true);
    if ($esLocal && !$enviado) {
        $respuesta['debug_enlace'] = $enlace;
        $respuesta['message'] = 'Token generado (entorno local sin SMTP). Usa el enlace de prueba para cambiar tu clave:';
    }

    http_response_code(200);
    echo json_encode($respuesta);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo procesar la solicitud de recuperación.']);
}