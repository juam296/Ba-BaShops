<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/sesion_guard.php';

verificarSesion([1, 2, 3, 4]);
$idUsuario = (int)$_SESSION['id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT id, nombre, documento, correo, id_rol, nombre_negocio, nit, estado_aprobacion, telefono, direccion FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $idUsuario]);
    $user = $stmt->fetch();
    echo json_encode(['success' => true, 'data' => $user]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $telefono  = trim($_POST['telefono'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');

    if ($nombre === '') {
        echo json_encode(['success' => false, 'message' => 'El nombre es obligatorio.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE usuarios SET nombre = :nombre, telefono = :telefono, direccion = :direccion WHERE id = :id");
    $stmt->execute([
        ':nombre'    => $nombre,
        ':telefono'  => $telefono,
        ':direccion' => $direccion,
        ':id'        => $idUsuario
    ]);

    $_SESSION['nombre'] = $nombre;
    echo json_encode(['success' => true, 'message' => 'Perfil actualizado correctamente.']);
    exit;
}