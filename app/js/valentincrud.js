// valentincrud.js — CRUD de Suscripción (valentincrud.php)
// Flujo:  validar -> modal de confirmación -> enviar al servidor -> mensaje de éxito
document.addEventListener('DOMContentLoaded', function () {

  const API  = '../../controllers/SuscripcionController.php';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const formPlan   = document.getElementById('formPlan');
  const selPlan    = document.getElementById('f_plan');
  const selMetodo  = document.getElementById('f_metodo');
  const tabla      = document.getElementById('tablaHistorial');
  const alerta     = document.getElementById('alertaGlobal');
  const btnModalOk = document.getElementById('btnModalOk');

  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  let planes = [];
  let historial = [];
  let accionPendiente = null;
  let timerAlerta = null;

  // ================= Utilidades =================
  function mostrarAlerta(texto, tipo) {
    alerta.textContent = texto;
    alerta.className = tipo === 'ok' ? 'ok' : 'err';
    alerta.style.display = 'block';
    clearTimeout(timerAlerta);
    timerAlerta = setTimeout(function () { alerta.style.display = 'none'; }, 4000);
  }

  function el(tag, clase, texto) {                // textContent evita inyectar HTML
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto !== undefined) e.textContent = texto;
    return e;
  }

  function fechaLegible(iso) {                    // 2026-12-15 -> 15/12/2026
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  function marcarError(input, mensaje) {          // recuadro rojo + mensaje debajo
    const fb = document.getElementById('err-' + input.id);
    input.classList.add('is-invalid');
    fb.textContent = mensaje;
    fb.classList.add('d-block');
  }
  function limpiarError(input) {
    const fb = document.getElementById('err-' + input.id);
    input.classList.remove('is-invalid');
    fb.textContent = '';
    fb.classList.remove('d-block');
  }

  function abrirModal(titulo, texto, textoBoton, peligro, alAceptar) {
    document.getElementById('modalTitulo').textContent = titulo;
    document.getElementById('modalTexto').textContent  = texto;
    btnModalOk.textContent = textoBoton;
    btnModalOk.classList.toggle('peligro', !!peligro);
    btnModalOk.disabled = false;
    accionPendiente = alAceptar;
    $('#modalConfirmar').modal('show');
  }

  // ================= Validación =================
  const campos = [
    { el: selPlan,   validar: function (v) { return v === '' ? 'Selecciona un plan.' : ''; } },
    { el: selMetodo, validar: function (v) { return v === '' ? 'Selecciona un método de pago.' : ''; } }
  ];

  function validarCampos() {
    let primero = null;
    campos.forEach(function (c) {
      const msg = c.validar(c.el.value.trim());
      if (msg) { marcarError(c.el, msg); if (!primero) primero = c.el; }
      else limpiarError(c.el);
    });
    if (primero) { primero.focus(); return false; }
    return true;
  }

  campos.forEach(function (c) {
    c.el.addEventListener('change', function () { limpiarError(c.el); });
  });

  // ================= Servidor =================
  function llamar(opciones, url) {
    return fetch(url || API, Object.assign({
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': CSRF }
    }, opciones)).then(function (resp) {
      return resp.json().catch(function () { return { exito: false, mensaje: 'Respuesta inválida del servidor.' }; });
    });
  }
  function enviarPost(datos) {
    return llamar({ method: 'POST', body: new URLSearchParams(datos) });
  }
  function sesionExpirada(r) {
    if (r.sesion_expirada) { window.location.replace('../login.php'); return true; }
    return false;
  }

  function marcarErroresServidor(errores) {
    const ids = { id_membresia: selPlan, metodo_pago: selMetodo };
    let primero = null;
    Object.keys(errores || {}).forEach(function (nombre) {
      if (ids[nombre]) { marcarError(ids[nombre], errores[nombre]); if (!primero) primero = ids[nombre]; }
    });
    if (primero) primero.focus();
  }

  // ================= Leer =================
  function cargar() {
    return llamar({ method: 'GET' }, API + '?accion=listar')
      .then(function (r) {
        if (sesionExpirada(r)) return;
        if (!r.exito) { mostrarAlerta(r.mensaje || 'No se pudo cargar la información.', 'err'); return; }
        planes = r.planes;
        historial = r.historial;
        pintarResumen();
        pintarTabla();
        llenarPlanes();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  function activa() {
    return historial.find(function (h) { return h.estado === 'Activo'; }) || null;
  }

  function pintarResumen() {
    const a = activa();
    document.getElementById('resPlan').textContent  = a ? a.nombre_plan : 'Sin plan';
    document.getElementById('resCosto').textContent = a ? dinero.format(parseFloat(a.precio_mensual)) : '—';
    document.getElementById('resFecha').textContent = a ? fechaLegible(a.fecha_fin) : '—';
  }

  function pintarTabla() {
    tabla.innerHTML = '';
    if (historial.length === 0) {
      const tr = el('tr'); const td = el('td', 'sin-datos', 'Aún no tienes suscripciones. Pulsa "Contratar / Cambiar Plan".');
      td.colSpan = 6; tr.appendChild(td); tabla.appendChild(tr);
      return;
    }
    historial.forEach(function (h) {
      const tr = el('tr');
      tr.appendChild(el('td', '', fechaLegible(h.fecha_inicio)));

      const tdPlan = el('td'); const badge = el('span', 'plan-badge');
      badge.appendChild(el('i', 'fas fa-gem')); badge.appendChild(document.createTextNode(' ' + h.nombre_plan));
      tdPlan.appendChild(badge); tr.appendChild(tdPlan);

      const tdMetodo = el('td', '', h.metodo_pago); tdMetodo.style.color = '#ccc'; tr.appendChild(tdMetodo);
      tr.appendChild(el('td', 'text-right monto-suscripcion', dinero.format(parseFloat(h.precio_mensual))));

      const tdEstado = el('td', 'text-center');
      const clase = h.estado === 'Activo' ? 'estado-activo' : (h.estado === 'Cancelado' ? 'estado-cancelado' : 'estado-vencido');
      const icono = h.estado === 'Activo' ? 'fa-check-circle' : (h.estado === 'Cancelado' ? 'fa-times-circle' : 'fa-clock');
      const est = el('span', 'estado-badge ' + clase);
      est.appendChild(el('i', 'fas ' + icono)); est.appendChild(document.createTextNode(' ' + h.estado));
      tdEstado.appendChild(est); tr.appendChild(tdEstado);

      const tdAcc = el('td'); const cont = el('div', 'acciones-cell justify-content-center');
      if (h.estado === 'Activo') {
        const bEd = el('button', 'btn-action edit'); bEd.type = 'button'; bEd.title = 'Cambiar plan';
        bEd.appendChild(el('i', 'fas fa-edit')); bEd.addEventListener('click', abrirFormulario);
        const bEl = el('button', 'btn-action delete'); bEl.type = 'button'; bEl.title = 'Cancelar suscripción';
        bEl.appendChild(el('i', 'fas fa-trash')); bEl.addEventListener('click', pedirCancelar);
        cont.appendChild(bEd); cont.appendChild(bEl);
      } else {
        const sin = el('span', '', '— Sin acciones —'); sin.style.color = '#555'; sin.style.fontSize = '.8rem';
        cont.appendChild(sin);
      }
      tdAcc.appendChild(cont); tr.appendChild(tdAcc);
      tabla.appendChild(tr);
    });
  }

  function llenarPlanes() {
    selPlan.innerHTML = '';
    const vacia = el('option', '', 'Selecciona un plan...'); vacia.value = ''; selPlan.appendChild(vacia);
    planes.forEach(function (p) {
      const o = el('option', '', 'Plan ' + p.nombre_plan + ' — ' + dinero.format(parseFloat(p.precio_mensual)) + '/mes');
      o.value = p.id_membresia; selPlan.appendChild(o);
    });
  }

  // ================= Contratar / Cambiar =================
  function abrirFormulario() {
    const a = activa();
    const aviso = document.getElementById('avisoPlanActual');
    aviso.textContent = a ? 'Actualmente tienes el plan ' + a.nombre_plan + '. Elige otro para cambiarlo.' : '';
    aviso.style.display = a ? 'block' : 'none';
    formPlan.reset();
    campos.forEach(function (c) { limpiarError(c.el); });
    $('#modalPlan').modal('show');
  }
  document.getElementById('btnAbrirPlan').addEventListener('click', abrirFormulario);

  // Al abrir el formulario el foco va al primer campo
  $('#modalPlan').on('shown.bs.modal', function () { selPlan.focus(); });

  formPlan.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos()) return;

    const cambio = activa() !== null;
    const nombrePlan = selPlan.options[selPlan.selectedIndex].text;
    const datos = { accion: 'guardar', id_membresia: selPlan.value, metodo_pago: selMetodo.value };

    // Bootstrap no apila bien dos modales: se cierra el formulario y luego se pide la confirmación
    $('#modalPlan').one('hidden.bs.modal', function () {
      abrirModal(cambio ? 'Cambiar plan' : 'Contratar plan',
        '¿Deseas ' + (cambio ? 'cambiar tu plan a' : 'contratar') + ' "' + nombrePlan + '"?',
        'Sí, confirmar', false, function () {
          return enviarPost(datos).then(function (r) {
            if (sesionExpirada(r)) return;
            $('#modalConfirmar').modal('hide');
            if (r.exito) {
              mostrarAlerta(r.mensaje, 'ok');            // confirmación de alta / cambio
              return cargar();
            }
            mostrarAlerta(r.mensaje || 'No se pudo guardar el plan.', 'err');
            $('#modalConfirmar').one('hidden.bs.modal', function () {
              $('#modalPlan').modal('show');             // reabre el formulario para corregir
              marcarErroresServidor(r.errores);
            });
          });
        });
    });
    $('#modalPlan').modal('hide');
  });

  // ================= Cancelar (eliminar) =================
  function pedirCancelar() {
    abrirModal('¿Confirmar cancelación?',
      '¿Estás seguro de que deseas cancelar tu suscripción actual? Perderás los beneficios del plan.',
      'Sí, cancelar', true, function () {
        return enviarPost({ accion: 'cancelar' }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            mostrarAlerta(r.mensaje, 'ok');              // confirmación de baja
            return cargar();
          }
          mostrarAlerta(r.mensaje || 'No se pudo cancelar la suscripción.', 'err');
        });
      });
  }

  // ================= Botón "Aceptar" del modal =================
  btnModalOk.addEventListener('click', function () {
    if (!accionPendiente) return;
    btnModalOk.disabled = true;                          // evita doble clic
    Promise.resolve(accionPendiente()).catch(function () {
      $('#modalConfirmar').modal('hide');
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
    });
  });

  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

  cargar();
});
