<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/sesion_guard.php';

verificarSesion([3]); // Solo rol Proveedor
$idProveedor = (int)($_SESSION['id'] ?? $_SESSION['usuario_id'] ?? $_SESSION['id_usuario'] ?? 0);
$accion = $_GET['accion'] ?? $_POST['accion'] ?? '';

if ($idProveedor <= 0) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no válida.', 'redirect' => 'login.html']);
    exit;
}

try {
    // 1. LISTAR PRENDAS, CATEGORÍAS Y PEDIDOS RECIBIDOS DEL PROVEEDOR
    if ($accion === 'listar_todo') {
        $categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll();

        $stmtPrendas = $pdo->prepare("
            SELECT p.*, c.nombre AS categoria_nombre
            FROM prendas p
            LEFT JOIN categorias c ON p.id_categoria = c.id_categoria
            WHERE p.id_proveedor = :id_prov
            ORDER BY p.id_prenda DESC
        ");
        $stmtPrendas->execute([':id_prov' => $idProveedor]);
        $prendas = $stmtPrendas->fetchAll();

        $estadoFiltro = $_GET['estado'] ?? 'todos';
        $estadosValidos = ['pendiente', 'en_preparacion', 'despachado', 'recibido'];

        $sqlPedidos = "
            SELECT pb.id_pedido_b2b, pb.total, pb.estado, pb.guia_envio, pb.fecha,
                   u.nombre_negocio AS tienda_nombre, u.telefono AS tienda_tel, u.direccion AS tienda_dir
            FROM pedidos_b2b pb
            INNER JOIN usuarios u ON pb.id_tienda = u.id
            WHERE pb.id_proveedor = :id_prov
        ";
        $paramsPedidos = [':id_prov' => $idProveedor];

        if ($estadoFiltro !== 'todos' && in_array($estadoFiltro, $estadosValidos, true)) {
            $sqlPedidos .= " AND pb.estado = :estado";
            $paramsPedidos[':estado'] = $estadoFiltro;
        }

        $sqlPedidos .= " ORDER BY pb.id_pedido_b2b DESC";

        $stmtPedidos = $pdo->prepare($sqlPedidos);
        $stmtPedidos->execute($paramsPedidos);
        $pedidos = $stmtPedidos->fetchAll();

        // Adjuntar detalle de prendas a cada pedido B2B
        $stmtDet = $pdo->prepare("
            SELECT d.cantidad, d.precio_unitario, pr.titulo, pr.talla, pr.color
            FROM detalle_b2b d
            INNER JOIN prendas pr ON d.id_prenda = pr.id_prenda
            WHERE d.id_pedido_b2b = :id_ped
        ");
        foreach ($pedidos as &$ped) {
            $stmtDet->execute([':id_ped' => $ped['id_pedido_b2b']]);
            $ped['items'] = $stmtDet->fetchAll();
        }
        unset($ped);

        echo json_encode([
            'success'    => true,
            'categorias' => $categorias,
            'prendas'    => $prendas,
            'pedidos'    => $pedidos
        ]);
        exit;
    }

    // 2. CREAR O EDITAR PRENDA MAYORISTA
    if ($accion === 'guardar_prenda' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPrenda        = (int)($_POST['id_prenda'] ?? 0);
        $titulo          = trim($_POST['titulo'] ?? '');
        $idCategoria     = (int)($_POST['id_categoria'] ?? 0);
        $descripcion     = trim($_POST['descripcion'] ?? '');
        $talla           = trim($_POST['talla'] ?? 'M');
        $color           = trim($_POST['color'] ?? '');
        $precioMayorista = (float)($_POST['precio_mayorista'] ?? 0);
        $loteMinimo      = max(1, (int)($_POST['lote_minimo'] ?? 1));
        $stockMayorista  = max(0, (int)($_POST['stock_mayorista'] ?? 0));
        $estado          = in_array($_POST['estado'] ?? '', ['publicado', 'borrador'], true) ? $_POST['estado'] : 'publicado';

        if ($titulo === '' || $idCategoria <= 0 || $color === '' || $precioMayorista <= 0) {
            echo json_encode(['success' => false, 'message' => 'Completa título, categoría, color y precio mayorista válido.']);
            exit;
        }

        // Manejo opcional de imagen JPG/PNG/WEBP (máx 2MB)
        $rutaImagen = null;
        if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                echo json_encode(['success' => false, 'message' => 'Formato de imagen no permitido (usa JPG, PNG o WEBP).']);
                exit;
            }
            if ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'La imagen no debe superar los 2 MB.']);
                exit;
            }
            $dirDestino = __DIR__ . '/../assets/img/';
            if (!is_dir($dirDestino)) {
                mkdir($dirDestino, 0775, true);
            }
            $nombreArchivo = 'prenda_' . $idProveedor . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['imagen']['tmp_name'], $dirDestino . $nombreArchivo)) {
                $rutaImagen = 'assets/img/' . $nombreArchivo;
            }
        }

        if ($idPrenda > 0) {
            if ($rutaImagen !== null) {
                $sql = "UPDATE prendas SET id_categoria=:cat, titulo=:tit, descripcion=:des, talla=:tal, color=:col,
                        precio_mayorista=:pre, lote_minimo=:lot, stock_mayorista=:stk, imagen_url=:img, estado=:est
                        WHERE id_prenda=:id AND id_proveedor=:prov";
                $params = [
                    ':cat' => $idCategoria, ':tit' => $titulo, ':des' => $descripcion, ':tal' => $talla,
                    ':col' => $color, ':pre' => $precioMayorista, ':lot' => $loteMinimo, ':stk' => $stockMayorista,
                    ':img' => $rutaImagen, ':est' => $estado, ':id' => $idPrenda, ':prov' => $idProveedor
                ];
            } else {
                $sql = "UPDATE prendas SET id_categoria=:cat, titulo=:tit, descripcion=:des, talla=:tal, color=:col,
                        precio_mayorista=:pre, lote_minimo=:lot, stock_mayorista=:stk, estado=:est
                        WHERE id_prenda=:id AND id_proveedor=:prov";
                $params = [
                    ':cat' => $idCategoria, ':tit' => $titulo, ':des' => $descripcion, ':tal' => $talla,
                    ':col' => $color, ':pre' => $precioMayorista, ':lot' => $loteMinimo, ':stk' => $stockMayorista,
                    ':est' => $estado, ':id' => $idPrenda, ':prov' => $idProveedor
                ];
            }
            $stmtUpd = $pdo->prepare($sql);
            $stmtUpd->execute($params);

            if ($stmtUpd->rowCount() === 0) {
                echo json_encode(['success' => false, 'message' => 'No se encontró la prenda o no pertenece a tu cuenta.']);
                exit;
            }
            echo json_encode(['success' => true, 'message' => 'Prenda actualizada correctamente.']);
        } else {
            $imgFinal = $rutaImagen ?? 'assets/img/sin-imagen.png';
            $sql = "INSERT INTO prendas (id_proveedor, id_categoria, titulo, descripcion, talla, color, precio_mayorista, lote_minimo, stock_mayorista, imagen_url, estado)
                    VALUES (:prov, :cat, :tit, :des, :tal, :col, :pre, :lot, :stk, :img, :est)";
            $pdo->prepare($sql)->execute([
                ':prov' => $idProveedor, ':cat' => $idCategoria, ':tit' => $titulo, ':des' => $descripcion,
                ':tal' => $talla, ':col' => $color, ':pre' => $precioMayorista, ':lot' => $loteMinimo,
                ':stk' => $stockMayorista, ':img' => $imgFinal, ':est' => $estado
            ]);
            echo json_encode(['success' => true, 'message' => 'Prenda publicada en tu catálogo mayorista.']);
        }
        exit;
    }

    // 3. ACTUALIZAR ESTADO DE ENVÍO Y GUÍA DE PEDIDO B2B
    if ($accion === 'actualizar_envio' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $idPedido = (int)($_POST['id_pedido_b2b'] ?? 0);
        $estado   = $_POST['estado'] ?? '';
        $guia     = trim($_POST['guia_envio'] ?? '');

        if ($idPedido <= 0) {
            echo json_encode(['success' => false, 'message' => 'Pedido no válido.']);
            exit;
        }

        if (!in_array($estado, ['pendiente', 'en_preparacion', 'despachado'], true)) {
            echo json_encode(['success' => false, 'message' => 'Estado de envío no válido.']);
            exit;
        }

        $stmt = $pdo->prepare("
            UPDATE pedidos_b2b
            SET estado = :est, guia_envio = :guia
            WHERE id_pedido_b2b = :id AND id_proveedor = :prov AND estado != 'recibido'
        ");
        $stmt->execute([
            ':est'  => $estado,
            ':guia' => $guia !== '' ? $guia : null,
            ':id'   => $idPedido,
            ':prov' => $idProveedor
        ]);

        if ($stmt->rowCount() === 0) {
            echo json_encode(['success' => false, 'message' => 'No se pudo actualizar el pedido (revisa si ya fue recibido).']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Estado de envío actualizado.']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Acción no reconocida.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno en el servidor.']);
}