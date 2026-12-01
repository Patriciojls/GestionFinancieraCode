<?php
session_start();

// Evita que el navegador guarde la página (el botón "atrás" no la mostrará tras cerrar sesión)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Protege la página: sin sesión activa se manda al login
if (!isset($_SESSION['id_usuario'])) {
    header('Location: ../login.php');
    exit;
}

// Token CSRF para las operaciones que modifican datos
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8'); ?>">
  <title>Testimonios — GFI</title>

  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Arial, Helvetica, sans-serif;
      background: #0f0f0f;
      color: #fff;
      padding: 2rem;
    }
    h2 { margin-top: 0; }
    p.subtitle { color: #999; margin-top: -.5rem; }

    a.volver {
      color: #F4A820;
      text-decoration: none;
      font-size: .9rem;
    }
    a.volver:hover { text-decoration: underline; }

    .layout {
      display: flex;
      gap: 2rem;
      flex-wrap: wrap;
      margin-top: 2rem;
    }

    .card {
      background: #1a1a1a;
      border: 1px solid #2a2a2a;
      border-radius: 12px;
      padding: 1.5rem;
    }

    /* ===== FORMULARIO ===== */
    .form-panel {
      flex: 1;
      min-width: 280px;
      max-width: 350px;
    }

    label {
      display: block;
      font-size: .8rem;
      color: #aaa;
      margin: 1rem 0 .3rem;
      text-transform: uppercase;
    }

    input, textarea, select {
      width: 100%;
      padding: .6rem .8rem;
      background: #111;
      border: 1px solid #333;
      border-radius: 8px;
      color: #fff;
      font-size: .9rem;
    }

    textarea { resize: vertical; min-height: 70px; }

    input:focus, textarea:focus, select:focus {
      outline: none;
      border-color: #F4A820;
    }

    .btn {
      border: none;
      border-radius: 8px;
      padding: .7rem 1.2rem;
      font-weight: bold;
      cursor: pointer;
      font-size: .9rem;
    }

    .btn-guardar {
      background: #F4A820;
      color: #111;
      width: 100%;
      margin-top: 1.3rem;
    }

    .btn-cancelar {
      background: transparent;
      color: #aaa;
      border: 1px solid #333;
      width: 100%;
      margin-top: .6rem;
    }

    /* ===== LISTA ===== */
    .lista-panel { flex: 2; min-width: 320px; }

    .testimonio-item {
      background: #1a1a1a;
      border: 1px solid #2a2a2a;
      border-radius: 12px;
      padding: 1rem 1.2rem;
      margin-bottom: 1rem;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 1rem;
    }

    .testimonio-info h4 { margin: 0 0 .3rem; }
    .testimonio-info p { margin: .3rem 0; color: #ccc; font-size: .9rem; }
    .testimonio-info small { color: #666; }
    .estrellas { color: #F4A820; font-size: .9rem; }

    .testimonio-acciones { display: flex; gap: .5rem; flex-shrink: 0; }

    .btn-icono {
      background: transparent;
      border: 1px solid #333;
      color: #ccc;
      border-radius: 6px;
      padding: .4rem .6rem;
      cursor: pointer;
    }
    .btn-icono:hover { border-color: #F4A820; color: #F4A820; }
    .btn-icono.eliminar:hover { border-color: #e74c3c; color: #e74c3c; }

    textarea.is-invalid, select.is-invalid { border-color: #e74c3c; box-shadow: 0 0 0 3px rgba(231,76,60,.15); }
    .invalid-feedback { color: #ff6b6b; font-size: .78rem; font-weight: bold; margin-top: .3rem; }
    #alertaGlobal { position: fixed; top: 1rem; left: 50%; transform: translateX(-50%); z-index: 2000; min-width: 280px; max-width: 90%; padding: .8rem 1.2rem; border-radius: 8px; font-size: .9rem; font-weight: bold; box-shadow: 0 6px 24px rgba(0,0,0,.5); display: none; }
    #alertaGlobal.ok  { background: #1e3a28; border: 1px solid #27ae60; color: #6fe3a0; }
    #alertaGlobal.err { background: #3a1e1e; border: 1px solid #e74c3c; color: #ff9a9a; }
    .modal-content { background: #1a1a1a; color: #fff; border: 1px solid #2a2a2a; border-radius: 12px; }
    .modal-header { border-bottom: 1px solid #2a2a2a; }
    .modal-footer { border-top: 1px solid #2a2a2a; }
    .modal-header .close { color: #fff; text-shadow: none; }
    .btn-modal-ok { background: #F4A820; color: #111; }
    .btn-modal-ok.peligro { background: #e74c3c; color: #fff; }
    .sin-datos { color: #888; text-align: center; padding: 2rem 1rem; }
  </style>
</head>
<body>

  <div id="alertaGlobal" role="alert"></div>

  <a href="../dashboard.php" class="volver"><i class="fas fa-arrow-left"></i> Volver al dashboard</a>

  <h2 style="margin-top:1rem;"><i class="fas fa-quote-right"></i> Testimonios</h2>
  <p class="subtitle">Comparte tu opinión sobre GFI</p>

  <div class="layout">

    <!-- ===== FORMULARIO (Crear / Editar) ===== -->
    <div class="card form-panel">
      <h3 id="tituloForm">Nuevo testimonio</h3>

      <form id="formTestimonio" novalidate>
        <input type="hidden" id="id_testimonio" name="id_testimonio" value="">

        <label for="t_comentario">Testimonio</label>
        <textarea id="t_comentario" name="comentario" maxlength="1000" placeholder="Escribe tu testimonio..."></textarea>
        <div class="invalid-feedback" id="err-t_comentario"></div>

        <label for="t_calificacion">Calificación</label>
        <select id="t_calificacion" name="calificacion">
          <option value="">Selecciona una calificación...</option>
          <option value="5">5 estrellas</option>
          <option value="4">4 estrellas</option>
          <option value="3">3 estrellas</option>
          <option value="2">2 estrellas</option>
          <option value="1">1 estrella</option>
        </select>
        <div class="invalid-feedback" id="err-t_calificacion"></div>

        <button type="submit" class="btn btn-guardar" id="btnGuardar">
          <i class="fas fa-save"></i> Guardar
        </button>
        <button type="button" class="btn btn-cancelar" id="btnCancelarEdicion" style="display:none;">Cancelar edición</button>
      </form>
    </div>

    <!-- ===== LISTA (Leer / Eliminar) ===== -->
    <div class="lista-panel" id="listaTestimonios">
      <p class="sin-datos">Cargando testimonios...</p>
    </div>

  </div>

  <!-- ===== Modal de confirmación (guardar / actualizar / eliminar) ===== -->
  <div class="modal fade" id="modalConfirmar" tabindex="-1" role="dialog" aria-labelledby="modalTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalTitulo">Confirmar</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
        </div>
        <div class="modal-body" id="modalTexto"></div>
        <div class="modal-footer">
          <button type="button" class="btn btn-cancelar" style="width:auto;margin:0;" data-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-modal-ok" style="width:auto;margin:0;" id="btnModalOk">Aceptar</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../js/patriciocrud.js"></script>
</body>
</html>
