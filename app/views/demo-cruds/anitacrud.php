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
  <title>Metas de Ahorro — GFI</title>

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

    /* ===== TABS ===== */
    .tabs {
      display: flex;
      gap: .5rem;
      margin-bottom: 1.5rem;
      border-bottom: 1px solid #2a2a2a;
      flex-wrap: wrap;
    }

    .tab-btn {
      background: transparent;
      border: none;
      color: #aaa;
      padding: .7rem 1.2rem;
      font-size: .9rem;
      cursor: pointer;
      border-bottom: 2px solid transparent;
    }

    .tab-btn.active {
      color: #F4A820;
      border-bottom: 2px solid #F4A820;
    }

    .tab-content { display: none; }
    .tab-content.active { display: block; }

    /* ===== LISTA ===== */
    .lista-panel { flex: 2; min-width: 320px; }

    .meta-item {
      background: #1a1a1a;
      border: 1px solid #2a2a2a;
      border-radius: 12px;
      padding: 1rem 1.2rem;
      margin-bottom: 1rem;
    }

    .meta-info-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 1rem;
      margin-bottom: .8rem;
    }

    .meta-info h4 { margin: 0 0 .3rem; }
    .meta-info p { margin: .3rem 0; color: #ccc; font-size: .9rem; }
    .meta-info small { color: #666; }

    .monto-meta {
      color: #F4A820;
      font-weight: bold;
      font-size: 1.05rem;
    }

    .meta-acciones { display: flex; gap: .5rem; flex-shrink: 0; }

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

    .progreso-track {
      background: #111;
      border: 1px solid #333;
      border-radius: 20px;
      height: 18px;
      overflow: hidden;
    }

    .progreso-fill {
      height: 100%;
      background: #F4A820;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #111;
      font-size: .7rem;
      font-weight: bold;
      transition: width .3s;
    }

    /* ===== Validación, avisos y modal de confirmación ===== */
    input.is-invalid, select.is-invalid {
      border-color: #e74c3c;
      box-shadow: 0 0 0 3px rgba(231,76,60,.15);
    }
    .invalid-feedback { color: #ff6b6b; font-size: .78rem; font-weight: bold; margin-top: .3rem; }

    #alertaGlobal {
      position: fixed; top: 1rem; left: 50%; transform: translateX(-50%);
      z-index: 2000; min-width: 280px; max-width: 90%;
      padding: .8rem 1.2rem; border-radius: 8px; font-size: .9rem; font-weight: bold;
      box-shadow: 0 6px 24px rgba(0,0,0,.5); display: none;
    }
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

  <h2 style="margin-top:1rem;"><i class="fas fa-piggy-bank"></i> Metas de Ahorro</h2>
  <p class="subtitle">Administra tus metas y da seguimiento a tu progreso</p>

  <div class="tabs">
    <button type="button" class="tab-btn active" data-tab="leer">Mis Metas</button>
    <button type="button" class="tab-btn" data-tab="crear">Nueva Meta</button>
    <button type="button" class="tab-btn" data-tab="editar">Editar Meta</button>
  </div>

  <!-- ===== READ / DELETE ===== -->
  <div class="tab-content active" id="tab-leer">
    <div class="lista-panel" id="listaMetas">
      <p class="sin-datos">Cargando metas...</p>
    </div>
  </div>

  <!-- ===== CREATE ===== -->
  <div class="tab-content" id="tab-crear">
    <div class="card form-panel">
      <h3>Nueva meta</h3>
      <form id="formCrear" novalidate>
        <label for="c_nombre">Nombre de la meta</label>
        <input type="text" id="c_nombre" name="nombre" maxlength="255" placeholder="Ej. Fondo de emergencia...">
        <div class="invalid-feedback" id="err-c_nombre"></div>

        <label for="c_monto">Monto objetivo ($)</label>
        <input type="number" id="c_monto" name="monto_objetivo" min="0.01" step="0.01" placeholder="0.00">
        <div class="invalid-feedback" id="err-c_monto"></div>

        <label for="c_fecha">Fecha límite</label>
        <input type="date" id="c_fecha" name="fecha_limite">
        <div class="invalid-feedback" id="err-c_fecha"></div>

        <button type="submit" class="btn btn-guardar">
          <i class="fas fa-save"></i> Guardar meta
        </button>
      </form>
    </div>
  </div>

  <!-- ===== UPDATE ===== -->
  <div class="tab-content" id="tab-editar">
    <div class="card form-panel">
      <h3>Editar meta</h3>
      <form id="formEditar" novalidate>
        <label for="u_meta">Meta</label>
        <select id="u_meta" name="id_meta"></select>
        <div class="invalid-feedback" id="err-u_meta"></div>

        <label for="u_nombre">Nombre de la meta</label>
        <input type="text" id="u_nombre" name="nombre" maxlength="255">
        <div class="invalid-feedback" id="err-u_nombre"></div>

        <label for="u_monto">Monto objetivo ($)</label>
        <input type="number" id="u_monto" name="monto_objetivo" min="0.01" step="0.01">
        <div class="invalid-feedback" id="err-u_monto"></div>

        <label for="u_ahorrado">Monto ahorrado hasta hoy ($)</label>
        <input type="number" id="u_ahorrado" name="monto_actual_ahorrado" min="0" step="0.01">
        <div class="invalid-feedback" id="err-u_ahorrado"></div>

        <label for="u_fecha">Fecha límite</label>
        <input type="date" id="u_fecha" name="fecha_limite">
        <div class="invalid-feedback" id="err-u_fecha"></div>

        <button type="submit" class="btn btn-guardar">
          <i class="fas fa-sync-alt"></i> Actualizar cambios
        </button>
        <button type="button" class="btn btn-cancelar" id="btnCancelarEditar">Cancelar</button>
      </form>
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
  <script src="../../js/anitacrud.js"></script>
</body>
</html>
