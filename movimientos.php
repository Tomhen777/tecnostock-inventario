<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDBConnection();
$errores = [];
$exito = '';

$productoSeleccionado = (int)($_GET['producto'] ?? ($_POST['id_producto'] ?? 0));
$tipoSeleccionado = $_POST['tipo'] ?? 'entrada';
$cantidadIngresada = $_POST['cantidad'] ?? '';
$observacion = trim($_POST['observacion'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $tipo       = $_POST['tipo'] ?? '';
    $cantidad   = (int)($_POST['cantidad'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    $idUsuario  = (int)$_SESSION['id_usuario'];

    // Validaciones en servidor
    if ($idProducto <= 0) {
        $errores[] = 'Debes seleccionar un producto.';
    }
    if (!in_array($tipo, ['entrada', 'salida'], true)) {
        $errores[] = 'El tipo de movimiento debe ser Entrada o Salida.';
    }
    if ($cantidad <= 0) {
        $errores[] = 'La cantidad del movimiento debe ser un número entero mayor a 0.';
    }

    if (empty($errores)) {
        try {
            $pdo->beginTransaction();

            // Bloqueamos la fila del producto para evitar inconsistencias de stock
            $stmtProd = $pdo->prepare("SELECT id_producto, nombre, stock_actual, estado FROM productos WHERE id_producto = :id FOR UPDATE");
            $stmtProd->execute([':id' => $idProducto]);
            $prod = $stmtProd->fetch();

            if (!$prod) {
                throw new RuntimeException('El producto seleccionado no existe.');
            }
            if ((int)$prod['estado'] !== 1) {
                throw new RuntimeException('No se pueden registrar movimientos para un producto desactivado.');
            }

            $stockActual = (int)$prod['stock_actual'];
            $nuevoStock  = ($tipo === 'entrada') ? ($stockActual + $cantidad) : ($stockActual - $cantidad);

            // Regla de negocio: Una salida no puede dejar el stock bajo cero
            if ($nuevoStock < 0) {
                throw new RuntimeException(
                    "Stock insuficiente para \"{$prod['nombre']}\". Stock actual: {$stockActual}, salida solicitada: {$cantidad}."
                );
            }

            // 1. Insertar movimiento
            $stmtMov = $pdo->prepare("
                INSERT INTO movimientos (fecha_hora, tipo, cantidad, observacion, id_producto, id_usuario)
                VALUES (NOW(), :tipo, :cantidad, :observacion, :id_producto, :id_usuario)
            ");
            $stmtMov->execute([
                ':tipo'        => $tipo,
                ':cantidad'    => $cantidad,
                ':observacion' => $observacion,
                ':id_producto' => $idProducto,
                ':id_usuario'  => $idUsuario
            ]);

            // 2. Actualizar stock del producto automáticamente
            $stmtUpd = $pdo->prepare("UPDATE productos SET stock_actual = :nuevo_stock WHERE id_producto = :id");
            $stmtUpd->execute([
                ':nuevo_stock' => $nuevoStock,
                ':id'          => $idProducto
            ]);

            $pdo->commit();

            $exito = "Movimiento de {$tipo} registrado correctamente. Nuevo stock de \"{$prod['nombre']}\": {$nuevoStock}.";
            $cantidadIngresada = '';
            $observacion = '';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = $e->getMessage();
        }
    }
}

// Productos activos para el selector
$productosActivos = $pdo->query("
    SELECT id_producto, codigo, nombre, stock_actual
    FROM productos
    WHERE estado = 1
    ORDER BY nombre ASC
")->fetchAll();

// Historial completo de movimientos
$historial = $pdo->query("
    SELECT m.id_movimiento, m.fecha_hora, m.tipo, m.cantidad, m.observacion,
           p.codigo, p.nombre AS producto,
           u.nombre AS usuario
    FROM movimientos m
    INNER JOIN productos p ON m.id_producto = p.id_producto
    INNER JOIN usuarios u ON m.id_usuario = u.id_usuario
    ORDER BY m.fecha_hora DESC, m.id_movimiento DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Movimientos de Inventario</h1>
    <p class="text-muted mb-0">Registra entradas y salidas de existencias con actualización automática de stock</p>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger" role="alert">
    <strong>No se pudo registrar el movimiento:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errores as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($exito !== ''): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($exito) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulario de registro -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-plus-square me-1 text-primary"></i> Registrar Movimiento
            </div>
            <div class="card-body">
                <form method="POST" action="movimientos.php" id="formMovimiento" novalidate>
                    <div class="mb-3">
                        <label for="id_producto" class="form-label fw-semibold">Producto <span class="text-danger">*</span></label>
                        <select class="form-select" id="id_producto" name="id_producto" required>
                            <option value="">Selecciona un producto...</option>
                            <?php foreach ($productosActivos as $p): ?>
                                <option value="<?= (int)$p['id_producto'] ?>"
                                        data-stock="<?= (int)$p['stock_actual'] ?>"
                                        <?= $productoSeleccionado === (int)$p['id_producto'] ? 'selected' : '' ?>>
                                    [<?= htmlspecialchars($p['codigo']) ?>] <?= htmlspecialchars($p['nombre']) ?> (Stock: <?= (int)$p['stock_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="tipo" class="form-label fw-semibold">Tipo de movimiento <span class="text-danger">*</span></label>
                        <select class="form-select" id="tipo" name="tipo" required>
                            <option value="entrada" <?= $tipoSeleccionado === 'entrada' ? 'selected' : '' ?>>Entrada (aumenta stock)</option>
                            <option value="salida" <?= $tipoSeleccionado === 'salida' ? 'selected' : '' ?>>Salida (disminuye stock)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="cantidad" class="form-label fw-semibold">Cantidad <span class="text-danger">*</span></label>
                        <input type="number" min="1" step="1" class="form-control" id="cantidad" name="cantidad"
                               value="<?= htmlspecialchars((string)$cantidadIngresada) ?>" placeholder="Ej: 5" required>
                    </div>

                    <div class="mb-3">
                        <label for="observacion" class="form-label fw-semibold">Observación</label>
                        <input type="text" class="form-control" id="observacion" name="observacion"
                               value="<?= htmlspecialchars($observacion) ?>"
                               placeholder="Ej: Compra a proveedor / Venta mostrador">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Registrar Movimiento
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Historial de movimientos -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <i class="bi bi-clock-history me-1 text-primary"></i> Historial de Movimientos
            </div>
            <div class="card-body p-0">
                <?php if (count($historial) === 0): ?>
                    <p class="text-muted p-4 mb-0 text-center">No hay movimientos registrados.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha/Hora</th>
                                <th>Tipo</th>
                                <th>Producto</th>
                                <th class="text-center">Cant.</th>
                                <th>Responsable</th>
                                <th>Observación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial as $m): ?>
                            <tr>
                                <td class="small text-muted text-nowrap"><?= htmlspecialchars($m['fecha_hora']) ?></td>
                                <td>
                                    <?php if ($m['tipo'] === 'entrada'): ?>
                                        <span class="badge bg-success">Entrada</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Salida</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code><?= htmlspecialchars($m['codigo']) ?></code>
                                    <?= htmlspecialchars($m['producto']) ?>
                                </td>
                                <td class="text-center fw-bold"><?= (int)$m['cantidad'] ?></td>
                                <td class="small"><?= htmlspecialchars($m['usuario']) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($m['observacion'] ?: '—') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
