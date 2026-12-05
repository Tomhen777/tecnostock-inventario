<?php
session_start();
require_once __DIR__ . '/config/db.php';

// Si ya inició sesión, redirigir al panel principal
if (!empty($_SESSION['id_usuario'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave  = $_POST['clave'] ?? '';

    if ($correo === '' || $clave === '') {
        $error = 'Debes ingresar tu correo y contraseña.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El formato del correo electrónico no es válido.';
    } else {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare('SELECT id_usuario, nombre, correo, clave, estado FROM usuarios WHERE correo = :correo LIMIT 1');
            $stmt->execute([':correo' => $correo]);
            $usuario = $stmt->fetch();

            if ($usuario && (int)$usuario['estado'] === 1 && password_verify($clave, $usuario['clave'])) {
                session_regenerate_id(true);
                $_SESSION['id_usuario']     = (int)$usuario['id_usuario'];
                $_SESSION['nombre_usuario'] = $usuario['nombre'];
                $_SESSION['correo_usuario'] = $usuario['correo'];

                header('Location: index.php');
                exit;
            } else {
                $error = 'Credenciales incorrectas o usuario inactivo.';
            }
        } catch (PDOException $e) {
            $error = 'Ocurrió un error al intentar iniciar sesión.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <div class="text-center mb-4">
                    <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="bi bi-box-seam fs-3"></i>
                    </div>
                    <h1 class="h4 fw-bold mb-1">TecnoStock</h1>
                    <p class="text-muted small mb-0">Sistema de Gestión de Inventario</p>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger py-2 small" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php" id="formLogin" novalidate>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="correo" name="correo"
                               value="<?= htmlspecialchars($correo) ?>"
                               placeholder="admin@tecnostock.cl" required>
                    </div>
                    <div class="mb-3">
                        <label for="clave" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="clave" name="clave"
                               placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Iniciar sesión
                    </button>
                </form>

                <div class="mt-3 p-2 bg-light rounded border small text-muted">
                    <strong>Usuario de prueba:</strong><br>
                    Correo: <code>admin@tecnostock.cl</code><br>
                    Clave: <code>password</code>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
