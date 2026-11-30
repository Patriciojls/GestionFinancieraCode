<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$tipoMsg = $_SESSION['status_tipo'] ?? '';
$mensaje = $_SESSION['status_mensaje'] ?? '';
unset($_SESSION['status_tipo'], $_SESSION['status_mensaje']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Crear Cuenta — GFI</title>
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <link rel="preconnect" href="https://fonts.gstatic.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../css/styleGFI.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-left">
      </div>

    <div class="login-right">
      <div class="login-form-wrapper">
        <h2 class="login-form-title">Crea tu cuenta</h2>
        <p class="login-form-subtitle">Regístrate para empezar a usar GFI</p>

        <?php if ($tipoMsg === 'error'): ?>
          <div class="login-alert d-flex show" style="background: rgba(220,53,69,.08); border-color: rgba(220,53,69,.25); color: #c0392b;">
            <i class="fas fa-exclamation-circle mr-2 align-self-center"></i>
            <span><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></span>
          </div>
        <?php endif; ?>

        <form id="formRegistro" method="POST" action="../controllers/AuthController.php" novalidate>
          <input type="hidden" name="accion" value="registro">

          <label class="form-label-custom">Nombre completo</label>
          <div class="input-icon-wrapper">
            <i class="fas fa-user input-icon"></i>
            <input type="text" class="form-input-custom" id="inputNombre" name="nombre" placeholder="Tu nombre completo" maxlength="100" autocomplete="name">
          </div>
          <div class="invalid-feedback" id="err-nombre"></div>

          <label class="form-label-custom">Correo electrónico</label>
          <div class="input-icon-wrapper">
            <i class="fas fa-envelope input-icon"></i>
            <input type="email" class="form-input-custom" id="inputCorreo" name="correo" placeholder="tucorreo@ejemplo.com" maxlength="150" autocomplete="email">
          </div>
          <div class="invalid-feedback" id="err-correo"></div>

          <label class="form-label-custom">Contraseña</label>
          <div class="input-icon-wrapper" style="position:relative;">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" class="form-input-custom" id="inputPass" name="password" placeholder="Mínimo 8 caracteres" style="padding-right: 44px;" autocomplete="new-password">
            <button class="input-toggle-pass" id="togglePassBtn" type="button">
              <i class="fas fa-eye" id="passIcon"></i>
            </button>
          </div>
          <div class="invalid-feedback" id="err-password"></div>

          <label class="form-label-custom">Confirmar contraseña</label>
          <div class="input-icon-wrapper">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" class="form-input-custom" id="inputConfirmar" name="confirmar" placeholder="Repite tu contraseña" autocomplete="new-password">
          </div>
          <div class="invalid-feedback" id="err-confirmar"></div>

          <button type="submit" class="btn-login">
            <i class="fas fa-user-plus mr-2"></i> Crear cuenta
          </button>
        </form>

        <div class="login-divider"><div class="login-divider-line"></div><span class="login-divider-text">o</span><div class="login-divider-line"></div></div>
        <a href="login.php" class="btn-register"><i class="fas fa-sign-in-alt mr-2"></i> Ya tengo una cuenta</a>
      </div>
    </div>
  </div>


  <!-- Modal de confirmación -->
  <div class="modal fade modal-gfi" id="modalConfirmar" tabindex="-1" role="dialog" aria-labelledby="modalConfirmarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalConfirmarTitulo">Crear cuenta</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body">¿Confirmas que tus datos son correctos para crear tu cuenta?</div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn-confirmar" id="btnConfirmar">Sí, crear cuenta</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../js/registro.js"></script>
</body>
</html>