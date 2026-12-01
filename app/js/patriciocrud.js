// patriciocrud.js — CRUD de Testimonios (patriciocrud.php)
// Flujo:  validar -> modal de confirmación -> enviar al servidor -> mensaje de éxito
document.addEventListener('DOMContentLoaded', function () {

  const API  = '../../controllers/TestimonioController.php';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const form       = document.getElementById('formTestimonio');
  const inId       = document.getElementById('id_testimonio');
  const inComent   = document.getElementById('t_comentario');
  const inCalif    = document.getElementById('t_calificacion');
  const lista      = document.getElementById('listaTestimonios');
  const alerta     = document.getElementById('alertaGlobal');
  const btnModalOk = document.getElementById('btnModalOk');
  const btnCancelarEd = document.getElementById('btnCancelarEdicion');

  let testimonios = [];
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
  function fechaLegible(iso) {
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }
  function marcarError(input, mensaje) {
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
    { el: inComent, validar: function (v) {
        if (v === '') return 'El testimonio es obligatorio.';
        if (v.length < 10) return 'El testimonio debe tener al menos 10 caracteres.';
        if (v.length > 1000) return 'El testimonio no puede pasar de 1000 caracteres.';
        return '';
    }},
    { el: inCalif, validar: function (v) { return /^[1-5]$/.test(v) ? '' : 'Selecciona una calificación.'; } }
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
    c.el.addEventListener(c.el.tagName === 'SELECT' ? 'change' : 'input', function () { limpiarError(c.el); });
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
  function enviarPost(datos) { return llamar({ method: 'POST', body: new URLSearchParams(datos) }); }
  function sesionExpirada(r) {
    if (r.sesion_expirada) { window.location.replace('../login.php'); return true; }
    return false;
  }
  function marcarErroresServidor(errores) {
    const campo = { comentario: inComent, calificacion: inCalif };
    let primero = null;
    Object.keys(errores || {}).forEach(function (n) {
      if (campo[n]) { marcarError(campo[n], errores[n]); if (!primero) primero = campo[n]; }
    });
    if (primero) primero.focus();
  }

  // ================= Leer =================
  function cargar() {
    return llamar({ method: 'GET' }, API + '?accion=listar')
      .then(function (r) {
        if (sesionExpirada(r)) return;
        if (!r.exito) { mostrarAlerta(r.mensaje || 'No se pudo cargar la información.', 'err'); return; }
        testimonios = r.testimonios;
        pintarLista();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  function pintarLista() {
    lista.innerHTML = '';
    if (testimonios.length === 0) {
      lista.appendChild(el('p', 'sin-datos', 'Aún no has escrito testimonios.'));
      return;
    }
    testimonios.forEach(function (t) {
      const item = el('div', 'testimonio-item');
      const info = el('div', 'testimonio-info');
      info.appendChild(el('h4', '', t.nombre));
      const n = parseInt(t.calificacion, 10);
      info.appendChild(el('div', 'estrellas', '★'.repeat(n) + '☆'.repeat(5 - n)));
      info.appendChild(el('p', '', t.comentario));
      info.appendChild(el('small', '', fechaLegible(t.fecha_publicacion)));

      const acciones = el('div', 'testimonio-acciones');
      const bEd = el('button', 'btn-icono'); bEd.type = 'button'; bEd.title = 'Editar';
      bEd.appendChild(el('i', 'fas fa-pen'));
      bEd.addEventListener('click', function () { editar(t); });
      const bEl = el('button', 'btn-icono eliminar'); bEl.type = 'button'; bEl.title = 'Eliminar';
      bEl.appendChild(el('i', 'fas fa-trash'));
      bEl.addEventListener('click', function () { pedirEliminar(t); });
      acciones.appendChild(bEd); acciones.appendChild(bEl);

      item.appendChild(info); item.appendChild(acciones);
      lista.appendChild(item);
    });
  }

  // ================= Crear / Editar (mismo formulario) =================
  function modoNuevo() {
    form.reset();
    inId.value = '';
    campos.forEach(function (c) { limpiarError(c.el); });
    document.getElementById('tituloForm').textContent = 'Nuevo testimonio';
    btnCancelarEd.style.display = 'none';
  }

  function editar(t) {                            // lápiz de la lista
    inId.value = t.id_testimonio;
    inComent.value = t.comentario;
    inCalif.value = String(t.calificacion);
    campos.forEach(function (c) { limpiarError(c.el); });
    document.getElementById('tituloForm').textContent = 'Editar testimonio';
    btnCancelarEd.style.display = 'block';
    inComent.focus();
  }
  btnCancelarEd.addEventListener('click', modoNuevo);

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos()) return;

    const editando = inId.value !== '';
    const datos = {
      accion: editando ? 'actualizar' : 'crear',
      comentario: inComent.value.trim(),
      calificacion: inCalif.value
    };
    if (editando) datos.id_testimonio = inId.value;

    abrirModal(editando ? 'Actualizar testimonio' : 'Guardar testimonio',
      editando ? '¿Deseas guardar los cambios de este testimonio?' : '¿Deseas guardar este testimonio?',
      editando ? 'Sí, actualizar' : 'Sí, guardar', false, function () {
        return enviarPost(datos).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            modoNuevo();
            mostrarAlerta(r.mensaje, 'ok');          // confirmación de alta / cambio
            return cargar();
          }
          marcarErroresServidor(r.errores);
          mostrarAlerta(r.mensaje || 'No se pudo guardar el testimonio.', 'err');
        });
      });
  });

  // ================= Eliminar =================
  function pedirEliminar(t) {
    abrirModal('Eliminar testimonio', '¿Seguro que deseas eliminar este testimonio? Esta acción no se puede deshacer.',
      'Sí, eliminar', true, function () {
        return enviarPost({ accion: 'eliminar', id_testimonio: t.id_testimonio }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            if (inId.value === String(t.id_testimonio)) modoNuevo();
            mostrarAlerta(r.mensaje, 'ok');          // confirmación de baja
            return cargar();
          }
          mostrarAlerta(r.mensaje || 'No se pudo eliminar el testimonio.', 'err');
        });
      });
  }

  btnModalOk.addEventListener('click', function () {
    if (!accionPendiente) return;
    btnModalOk.disabled = true;
    Promise.resolve(accionPendiente()).catch(function () {
      $('#modalConfirmar').modal('hide');
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
    });
  });

  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

  cargar();
});
