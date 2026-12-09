<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/sesion_guard.php';

header('Content-Type: application/json; charset=utf-8');

verificarSesion([4]); // Solo rol Administrador
$idAdmin = (int)($_SESSION['usuario_id'] ?? $_SESSION['id'] ?? 0);
$accion  = $_GET['accion'] ?? $_POST['accion'] ?? '';

try {
    // 1. LISTAR SOLICITUDES PENDIENTES Y TODOS LOS USUARIOS
    if ($accion === 'listar_todo') {
        $stmtPend = $pdo->query("
            SELECT u.id, u.nombre, u.documento, u.correo, u.id_rol, r.nombre_rol,
                   u.nombre_negocio, u.nit, u.telefono, u.direccion, u.estado_aprobacion, u.estado
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            WHERE u.id_rol IN (2, 3) AND u.estado_aprobacion = 'pendiente'
            ORDER BY u.id ASC
        ");
        $pendientes = $stmtPend->fetchAll();

        $stmtUsers = $pdo->query("
            SELECT u.id, u.nombre, u.documento, u.correo, u.id_rol, r.nombre_rol,
                   u.nombre_negocio, u.nit, u.estado_aprobacion, u.estado
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            ORDER BY u.id DESC
        ");
        $usuarios = $stmtUsers->fetchAll();

        echo json_encode([
            'success'    => true,
            'pendientes' => $pendientes,
            'usuarios'   => $usuarios
        ]);
        exit;
    }

    // 2. APROBAR O RECHAZAR TIENDA / PROVEEDOR PENDIENTE
    if ($accion === 'decidir_solicitud' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idUsuario = (int)($_POST['id_usuario'] ?? 0);
        $decision  = $_POST['decision'] ?? '';

        if ($idUsuario <= 0 || !in_array($decision, ['aprobado', 'rechazado'], true)) {
            echo json_encode(['success' => false, 'message' => 'Datos de decisión no válidos.']);
            exit;
        }

        $nuevoEstadoCuenta = $decision === 'aprobado' ? 'activo' : 'inactivo';

        $stmt = $pdo->prepare("
            UPDATE usuarios
            SET estado_aprobacion = :aprob, estado = :est
            WHERE id = :id AND id_rol IN (2, 3)
        ");
        $stmt->execute([
            ':aprob' => $decision,
            ':est'   => $nuevoEstadoCuenta,
            ':id'    => $idUsuario
        ]);

        $msg = $decision === 'aprobado'
            ? 'Solicitud aprobada. La cuenta ya puede iniciar sesión.'
            : 'Solicitud rechazada.';

        echo json_encode(['success' => true, 'message' => $msg]);
        exit;
    }

    // 3. ACTIVAR O SUSPENDER ESTADO DE USUARIO
    if ($accion === 'cambiar_estado_usuario' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idUsuario   = (int)($_POST['id_usuario'] ?? 0);
        $nuevoEstado = $_POST['estado'] ?? '';

        if ($idUsuario <= 0 || !in_array($nuevoEstado, ['activo', 'inactivo'], true)) {
            echo json_encode(['success' => false, 'message' => 'Estado no válido.']);
            exit;
        }

        if ($idUsuario === $idAdmin) {
            echo json_encode(['success' => false, 'message' => 'No puedes desactivar tu propia cuenta de administrador.']);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE usuarios SET estado = :est WHERE id = :id");
        $stmt->execute([
            ':est' => $nuevoEstado,
            ':id'  => $idUsuario
        ]);

        echo json_encode(['success' => true, 'message' => 'Estado del usuario actualizado.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Acción no reconocida.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno en el servidor.']);
}