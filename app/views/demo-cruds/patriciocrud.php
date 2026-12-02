<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate');

// Protección de ruta: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

require_once '../../models/Testimonio.php';

// Mensaje que dejó el controlador (se muestra una sola vez)
$mensaje = '';
$tipo = '';
if (isset($_SESSION['mensaje'])) {
    $mensaje = $_SESSION['mensaje'];
    $tipo = $_SESSION['tipo'];
    unset($_SESSION['mensaje']);
    unset($_SESSION['tipo']);
}

// Datos de la página
$testimonios = [];
try {
    $testimonioModel = new Testimonio();
    $testimonios = $testimonioModel->obtenerPorUsuario($_SESSION['id_usuario']);
} catch (PDOException $e) {
    $mensaje = 'No se pudieron cargar los testimonios. Intenta más tarde.';
    $tipo = 'error';
}
?>
<!DOCTYPE html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Testimonios — GFI</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #0f0f0f; }
  </style>
</head>
<body>
  <div class="container py-4">

    <!-- Encabezado: título a la izquierda y logo a la derecha -->
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <a href="../dashboard.php" class="text-warning text-decoration-none"><i class="fas fa-arrow-left"></i> Volver al dashboard</a>
        <h2 class="mt-3"><i class="fas fa-quote-right"></i> Testimonios</h2>
        <p class="text-secondary">Comparte tu opinión sobre GFI</p>
      </div>
      <img src="../../img/logo_web.png" alt="GFI" height="55" class="d-none d-sm-block">
    </div>

    <!-- Mensaje de éxito o error -->
    <?php if ($mensaje != ''): ?>
      <div class="alert alert-<?php echo $tipo == 'exito' ? 'success' : 'danger'; ?>">
        <?php echo htmlspecialchars($mensaje); ?>
      </div>
    <?php endif; ?>

    <div class="row">
      <!-- Formulario -->
      <div class="col-md-4 mb-4">
        <div class="card">
          <div class="card-body">
            <h5 class="card-title" id="tituloFormulario">Nuevo testimonio</h5>

            <form id="formTestimonio" method="POST" action="../../controllers/TestimonioController.php" novalidate>
              <input type="hidden" name="accion" id="accion" value="crear">
              <input type="hidden" name="id_testimonio" id="id_testimonio" value="">

              <div class="mb-3">
                <label for="comentario" class="form-label">Testimonio</label>
                <textarea class="form-control" id="comentario" name="comentario" rows="4" maxlength="1000" placeholder="Cuéntanos tu experiencia con GFI"></textarea>
                <div class="invalid-feedback" id="error-comentario"></div>
              </div>

              <div class="mb-3">
                <label for="calificacion" class="form-label">Calificación</label>
                <select class="form-select" id="calificacion" name="calificacion">
                  <option value="">Selecciona una calificación...</option>
                  <option value="5">5 estrellas</option>
                  <option value="4">4 estrellas</option>
                  <option value="3">3 estrellas</option>
                  <option value="2">2 estrellas</option>
                  <option value="1">1 estrella</option>
                </select>
                <div class="invalid-feedback" id="error-calificacion"></div>
              </div>

              <button type="submit" class="btn btn-success" id="btnGuardar">Publicar testimonio</button>
              <button type="button" class="btn btn-secondary d-none" id="btnCancelar">Cancelar</button>
            </form>
          </div>
        </div>
      </div>

      <!-- Lista -->
      <div class="col-md-8 mb-4">
        <h5>Mis testimonios</h5>

        <?php if (count($testimonios) == 0): ?>
          <p class="text-secondary">Todavía no has escrito ningún testimonio.</p>
        <?php endif; ?>

        <?php foreach ($testimonios as $fila): ?>
          <div class="card mb-3">
            <div class="card-body">
              <div class="d-flex justify-content-between">
                <strong><?php echo htmlspecialchars($fila['nombre']); ?></strong>
                <span class="text-warning"><?php echo str_repeat('★', $fila['calificacion']) . str_repeat('☆', 5 - $fila['calificacion']); ?></span>
              </div>
              <p class="my-2"><?php echo htmlspecialchars($fila['comentario']); ?></p>
              <small class="text-secondary"><?php echo $fila['fecha_publicacion']; ?></small>
              <div class="mt-2">
                <button type="button" class="btn btn-sm btn-primary btn-editar"
                  data-id="<?php echo $fila['id_testimonio']; ?>"
                  data-comentario="<?php echo htmlspecialchars($fila['comentario']); ?>"
                  data-calificacion="<?php echo $fila['calificacion']; ?>">Editar</button>
                <button type="button" class="btn btn-sm btn-danger btn-eliminar"
                  data-id="<?php echo $fila['id_testimonio']; ?>">Eliminar</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Modal: confirmar guardar (publicar o editar) -->
  <div class="modal fade" id="modalGuardar" tabindex="-1" aria-labelledby="modalGuardarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalGuardarTitulo">Confirmar</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body" id="modalGuardarTexto"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-success" id="btnConfirmarGuardar">Sí, guardar</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal: confirmar eliminar (lleva su propio formulario) -->
  <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form method="POST" action="../../controllers/TestimonioController.php">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id_testimonio" id="idEliminar" value="">
          <div class="modal-header">
            <h5 class="modal-title" id="modalEliminarTitulo">Eliminar testimonio</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">¿Seguro que deseas eliminar este testimonio? Esta acción no se puede deshacer.</div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-danger">Sí, eliminar</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/patriciocrud.js"></script>
</body>
</html>
