<?php
session_start();
// Si ya hay una sesión activa, no tiene caso mostrar el login
if (isset($_SESSION['id_usuario'])) {
    header('Location: dashboard.php');
    exit;
}
// Mensaje que dejó el controlador (se muestra una sola vez)
$mensaje = '';
$tipo = '';
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipo = $_SESSION['tipo'];
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Crear cuenta — GFI</title>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styleGFI.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-left">
      <img src="../img/logo_web.png" alt="GFI — Gestión Financiera Integral" class="img-fluid px-5" style="max-width: 520px;">
    </div>

    <div class="login-right">
      <div class="login-form-wrapper">
        <h2 class="login-form-title">Crea tu cuenta</h2>
        <p class="login-form-subtitle">Regístrate para empezar a usar GFI</p>

        <?php if ($mensaje != ''): ?>
          <div class="alert alert-<?php echo $tipo == 'exito' ? 'success' : 'danger'; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
          </div>
        <?php endif; ?>

        <form id="formRegistro" method="POST" action="../controllers/AuthController.php" novalidate>
          <input type="hidden" name="accion" value="registro">
          <div class="mb-3">
            <label for="nombre" class="form-label">Nombre completo</label>
            <input type="text" class="form-control" id="nombre" name="nombre" placeholder="Tu nombre completo" maxlength="100">
            <div class="invalid-feedback" id="error-nombre"></div>
          </div>
          <div class="mb-3">
            <label for="correo" class="form-label">Correo electrónico</label>
            <input type="email" class="form-control" id="correo" name="correo" placeholder="tucorreo@ejemplo.com" maxlength="150">
            <div class="invalid-feedback" id="error-correo"></div>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Contraseña</label>
            <div class="input-group has-validation">
              <input type="password" class="form-control" id="password" name="password" placeholder="Mínimo 8 caracteres">
              <button type="button" class="btn btn-outline-secondary" id="btnVerPassword"><i class="fas fa-eye"></i></button>
              <div class="invalid-feedback" id="error-password"></div>
            </div>
          </div>
          <div class="mb-3">
            <label for="confirmar" class="form-label">Confirmar contraseña</label>
            <input type="password" class="form-control" id="confirmar" name="confirmar" placeholder="Repite tu contraseña">
            <div class="invalid-feedback" id="error-confirmar"></div>
          </div>

          <button type="submit" class="btn btn-warning w-100 fw-bold">Crear cuenta</button>
        </form>

        <hr class="my-4">
        <a href="login.php" class="btn btn-outline-dark w-100">Ya tengo una cuenta</a>
      </div>
    </div>
  </div>

  <!-- Modal de confirmación -->
  <div class="modal fade" id="modalConfirmar" tabindex="-1" aria-labelledby="modalTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitulo">Crear cuenta</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">¿Confirmas que tus datos son correctos para crear tu cuenta?</div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-warning" id="btnConfirmar">Sí, crear cuenta</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/registro.js"></script>
</body>
</html>
