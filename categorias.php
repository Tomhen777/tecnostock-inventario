<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/db.php';

$pdo = getDBConnection();
$errores = [];
$exito = '';

$idEditar = isset($_GET['editar']) ? (int)$_GET['editar'] : 0;
$nombreForm = '';
$descripcionForm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? 'guardar';

    if ($accion === 'guardar') {
        $idCat = (int)($_POST['id_categoria'] ?? 0);
        $nombreForm = trim($_POST['nombre'] ?? '');
        $descripcionForm = trim($_POST['descripcion'] ?? '');

        if ($nombreForm === '') {
            $errores[] = 'El nombre de la categoría es obligatorio.';
        } else {
            $stmtDup = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = :nombre AND id_categoria != :id LIMIT 1");
            $stmtDup->execute([':nombre' => $nombreForm, ':id' => $idCat]);
            if ($stmtDup->fetch()) {
                $errores[] = 'Ya existe una categoría con ese nombre.';
            }
        }

        if (empty($errores)) {
            if ($idCat > 0) {
                $stmt = $pdo->prepare("UPDATE categorias SET nombre = :nombre, descripcion = :descripcion WHERE id_categoria = :id");
                $stmt->execute([':nombre' => $nombreForm, ':descripcion' => $descripcionForm, ':id' => $idCat]);
                $exito = 'Categoría actualizada correctamente.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO categorias (nombre, descripcion, estado) VALUES (:nombre, :descripcion, 1)");
                $stmt->execute([':nombre' => $nombreForm, ':descripcion' => $descripcionForm]);
                $exito = 'Categoría creada correctamente.';
            }
            $nombreForm = '';
            $descripcionForm = '';
            $idEditar = 0;
        }
    } elseif (in_array($accion, ['activar', 'desactivar'], true)) {
        $idCat = (int)($_POST['id_categoria'] ?? 0);
        if ($idCat > 0) {
            $nuevoEstado = ($accion === 'activar') ? 1 : 0;
            $stmt = $pdo->prepare("UPDATE categorias SET estado = :estado WHERE id_categoria = :id");
            $stmt->execute([':estado' => $nuevoEstado, ':id' => $idCat]);
            $exito = $nuevoEstado === 1 ? 'Categoría activada.' : 'Categoría desactivada.';
        }
    }
}

if ($idEditar > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE id_categoria = :id LIMIT 1");
    $stmt->execute([':id' => $idEditar]);
    $catEdit = $stmt->fetch();
    if ($catEdit) {
        $nombreForm = $catEdit['nombre'];
        $descripcionForm = $catEdit['descripcion'] ?? '';
    } else {
        $idEditar = 0;
    }
}

$categorias = $pdo->query("
    SELECT c.*, COUNT(p.id_producto) AS total_productos
    FROM categorias c
    LEFT JOIN productos p ON p.id_categoria = c.id_categoria
    GROUP BY c.id_categoria
    ORDER BY c.estado DESC, c.nombre ASC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Gestión de Categorías</h1>
    <p class="text-muted mb-0">Organiza los accesorios tecnológicos del catálogo de TecnoStock</p>
</div>

<?php if (!empty($errores)): ?>
<div class="alert alert-danger" role="alert">
    <ul class="mb-0">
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
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">
                <?= $idEditar > 0 ? 'Editar Categoría' : 'Nueva Categoría' ?>
            </div>
            <div class="card-body">
                <form method="POST" action="categorias.php" id="formCategoria" novalidate>
                    <input type="hidden" name="accion" value="guardar">
                    <input type="hidden" name="id_categoria" value="<?= $idEditar ?>">

                    <div class="mb-3">
                        <label for="nombre_cat" class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre_cat" name="nombre"
                               value="<?= htmlspecialchars($nombreForm) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="desc_cat" class="form-label fw-semibold">Descripción</label>
                        <textarea class="form-control" id="desc_cat" name="descripcion" rows="3"><?= htmlspecialchars($descripcionForm) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <?= $idEditar > 0 ? 'Actualizar' : 'Guardar Categoría' ?>
                        </button>
                        <?php if ($idEditar > 0): ?>
                            <a href="categorias.php" class="btn btn-outline-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th class="text-center">Productos</th>
                                <th class="text-center">Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categorias as $c): ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($c['nombre']) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars($c['descripcion'] ?: '—') ?></td>
                                <td class="text-center"><?= (int)$c['total_productos'] ?></td>
                                <td class="text-center">
                                    <?php if ((int)$c['estado'] === 1): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="categorias.php?editar=<?= (int)$c['id_categoria'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="categorias.php" class="d-inline">
                                        <input type="hidden" name="id_categoria" value="<?= (int)$c['id_categoria'] ?>">
                                        <?php if ((int)$c['estado'] === 1): ?>
                                            <input type="hidden" name="accion" value="desactivar">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Desactivar">
                                                <i class="bi bi-slash-circle"></i>
                                            </button>
                                        <?php else: ?>
                                            <input type="hidden" name="accion" value="activar">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Activar">
                                                <i class="bi bi-check-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
