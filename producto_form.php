<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDBConnection();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$esEdicion = $id > 0;
$errores = [];
$exito = '';

// Valores por defecto
$producto = [
    'codigo'       => '',
    'nombre'       => '',
    'descripcion'  => '',
    'precio'       => '0',
    'stock_actual' => '0',
    'stock_minimo' => '0',
    'id_categoria' => '',
    'estado'       => 1
];

// Cargar categorías activas (o todas si estamos editando para no perder la actual)
$categorias = $pdo->query("SELECT id_categoria, nombre, estado FROM categorias ORDER BY nombre ASC")->fetchAll();

if ($esEdicion) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id_producto = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $encontrado = $stmt->fetch();

    if (!$encontrado) {
        header('Location: productos.php');
        exit;
    }
    $producto = $encontrado;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $producto['codigo']       = strtoupper(trim($_POST['codigo'] ?? ''));
    $producto['nombre']       = trim($_POST['nombre'] ?? '');
    $producto['descripcion']  = trim($_POST['descripcion'] ?? '');
    $producto['precio']       = trim($_POST['precio'] ?? '');
    $producto['stock_actual'] = trim($_POST['stock_actual'] ?? '');
    $producto['stock_minimo'] = trim($_POST['stock_minimo'] ?? '');
    $producto['id_categoria'] = (int)($_POST['id_categoria'] ?? 0);

    // Validaciones en el servidor (PHP)
    if ($producto['codigo'] === '') {
        $errores[] = 'El código del producto es obligatorio.';
    }
    if ($producto['nombre'] === '') {
        $errores[] = 'El nombre del producto es obligatorio.';
    }
    if ($producto['id_categoria'] <= 0) {
        $errores[] = 'Debes seleccionar una categoría válida.';
    }
    if (!is_numeric($producto['precio']) || (float)$producto['precio'] < 0) {
        $errores[] = 'El precio debe ser un número mayor o igual a 0.';
    }
    if (!ctype_digit((string)$producto['stock_actual']) && (!is_numeric($producto['stock_actual']) || (int)$producto['stock_actual'] < 0)) {
        $errores[] = 'El stock actual debe ser un número entero mayor o igual a 0.';
    }
    if (!ctype_digit((string)$producto['stock_minimo']) && (!is_numeric($producto['stock_minimo']) || (int)$producto['stock_minimo'] < 0)) {
        $errores[] = 'El stock mínimo debe ser un número entero mayor o igual a 0.';
    }

    // Regla de negocio: El código de producto no puede repetirse
    if ($producto['codigo'] !== '') {
        $stmtDup = $pdo->prepare("SELECT id_producto FROM productos WHERE codigo = :codigo AND id_producto != :id LIMIT 1");
        $stmtDup->execute([
            ':codigo' => $producto['codigo'],
            ':id'     => $id
        ]);
        if ($stmtDup->fetch()) {
            $errores[] = 'Ya existe otro producto registrado con el código "' . $producto['codigo'] . '".';
        }
    }

    if (empty($errores)) {
        try {
            if ($esEdicion) {
                $sql = "UPDATE productos
                        SET codigo = :codigo,
                            nombre = :nombre,
                            descripcion = :descripcion,
                            precio = :precio,
                            stock_actual = :stock_actual,
                            stock_minimo = :stock_minimo,
                            id_categoria = :id_categoria
                        WHERE id_producto = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':codigo'       => $producto['codigo'],
                    ':nombre'       => $producto['nombre'],
                    ':descripcion'  => $producto['descripcion'],
                    ':precio'       => (float)$producto['precio'],
                    ':stock_actual' => (int)$producto['stock_actual'],
                    ':stock_minimo' => (int)$producto['stock_minimo'],
                    ':id_categoria' => $producto['id_categoria'],
                    ':id'           => $id
                ]);
                $exito = 'Producto actualizado correctamente.';
            } else {
                $sql = "INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria)
                        VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, 1, :id_categoria)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':codigo'       => $producto['codigo'],
                    ':nombre'       => $producto['nombre'],
                    ':descripcion'  => $producto['descripcion'],
                    ':precio'       => (float)$producto['precio'],
                    ':stock_actual' => (int)$producto['stock_actual'],
                    ':stock_minimo' => (int)$producto['stock_minimo'],
                    ':id_categoria' => $producto['id_categoria']
                ]);
                $exito = 'Producto registrado correctamente.';
                // Limpiar formulario tras crear
                $producto = [
                    'codigo'       => '',
                    'nombre'       => '',
                    'descripcion'  => '',
                    'precio'       => '0',
                    'stock_actual' => '0',
                    'stock_minimo' => '0',
                    'id_categoria' => '',
                    'estado'       => 1
                ];
            }
        } catch (PDOException $e) {
            $errores[] = 'Error al guardar el producto en la base de datos.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1"><?= $esEdicion ? 'Editar Producto' : 'Registrar Nuevo Producto' ?></h1>
        <p class="text-muted mb-0">Completa los datos obligatorios respetando las reglas de inventario</p>
    </div>
    <a href="productos.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver al listado
    </a>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger" role="alert">
    <strong>No se pudo guardar el producto:</strong>
    <ul class="mb-0 mt-1">
        <?php foreach ($errores as $err): ?>
            <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if ($exito !== ''): ?>
<div class="alert alert-success d-flex justify-content-between align-items-center" role="alert">
    <span><i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars($exito) ?></span>
    <a href="productos.php" class="btn btn-sm btn-success">Ir al catálogo</a>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="producto_form.php<?= $esEdicion ? '?id=' . $id : '' ?>" id="formProducto" novalidate>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="codigo" class="form-label fw-semibold">Código <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="codigo" name="codigo"
                           value="<?= htmlspecialchars($producto['codigo']) ?>"
                           placeholder="Ej: TEC-007" required>
                    <div class="form-text">Debe ser único en el catálogo.</div>
                </div>

                <div class="col-md-8">
                    <label for="nombre" class="form-label fw-semibold">Nombre del producto <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nombre" name="nombre"
                           value="<?= htmlspecialchars($producto['nombre']) ?>"
                           placeholder="Ej: Cargador GaN 65W" required>
                </div>

                <div class="col-md-6">
                    <label for="id_categoria" class="form-label fw-semibold">Categoría <span class="text-danger">*</span></label>
                    <select class="form-select" id="id_categoria" name="id_categoria" required>
                        <option value="">Selecciona una categoría...</option>
                        <?php foreach ($categorias as $cat): ?>
                            <?php if ((int)$cat['estado'] === 1 || (int)$cat['id_categoria'] === (int)$producto['id_categoria']): ?>
                            <option value="<?= (int)$cat['id_categoria'] ?>" <?= (int)$producto['id_categoria'] === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['nombre']) ?>
                                <?= (int)$cat['estado'] === 0 ? ' (Inactiva)' : '' ?>
                            </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="precio" class="form-label fw-semibold">Precio ($) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" class="form-control" id="precio" name="precio"
                           value="<?= htmlspecialchars((string)$producto['precio']) ?>" required>
                </div>

                <div class="col-md-2">
                    <label for="stock_actual" class="form-label fw-semibold">Stock Actual <span class="text-danger">*</span></label>
                    <input type="number" step="1" min="0" class="form-control" id="stock_actual" name="stock_actual"
                           value="<?= htmlspecialchars((string)$producto['stock_actual']) ?>" required>
                </div>

                <div class="col-md-2">
                    <label for="stock_minimo" class="form-label fw-semibold">Stock Mínimo <span class="text-danger">*</span></label>
                    <input type="number" step="1" min="0" class="form-control" id="stock_minimo" name="stock_minimo"
                           value="<?= htmlspecialchars((string)$producto['stock_minimo']) ?>" required>
                </div>

                <div class="col-12">
                    <label for="descripcion" class="form-label fw-semibold">Descripción</label>
                    <textarea class="form-control" id="descripcion" name="descripcion" rows="3"
                              placeholder="Características principales del accesorio..."><?= htmlspecialchars($producto['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                    <a href="productos.php" class="btn btn-outline-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> <?= $esEdicion ? 'Guardar cambios' : 'Registrar producto' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
