// anitacrud.js — CRUD de Metas de ahorro (anitacrud.php)
// Flujo de cada formulario:  validar -> modal de confirmación -> enviar al servidor -> mensaje de éxito
document.addEventListener('DOMContentLoaded', function () {

  const API  = '../../controllers/MetaController.php';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const formCrear  = document.getElementById('formCrear');
  const formEditar = document.getElementById('formEditar');
  const lista      = document.getElementById('listaMetas');
  const selMeta    = document.getElementById('u_meta');
  const alerta     = document.getElementById('alertaGlobal');
  const btnModalOk = document.getElementById('btnModalOk');

  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  let metas = [];               // lo último que devolvió el servidor
  let accionPendiente = null;   // función que se ejecuta al pulsar "Aceptar" en el modal
  let timerAlerta = null;

  // ================= Pestañas =================
  document.querySelectorAll('.tab-btn').forEach(function (btn) {
    btn.addEventListener('click', function () { irATab(btn.dataset.tab); });
  });

  function irATab(nombre) {
    document.querySelectorAll('.tab-btn').forEach(function (b) {
      b.classList.toggle('active', b.dataset.tab === nombre);
    });
    document.querySelectorAll('.tab-content').forEach(function (c) {
      c.classList.toggle('active', c.id === 'tab-' + nombre);
    });
  }

  // ================= Utilidades =================
  function mostrarAlerta(texto, tipo) {           // mensaje de confirmación (verde) o de error (rojo)
    alerta.textContent = texto;
    alerta.className = tipo === 'ok' ? 'ok' : 'err';
    alerta.style.display = 'block';
    clearTimeout(timerAlerta);
    timerAlerta = setTimeout(function () { alerta.style.display = 'none'; }, 4000);
  }

  function el(tag, clase, texto) {                // crea un elemento; textContent evita inyectar HTML
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto !== undefined) e.textContent = texto;
    return e;
  }

  function fechaLegible(iso) {                    // 2026-12-15 -> 15/12/2026
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  // El mensaje de error de cada campo está en un <div id="err-<id del campo>">
  function marcarError(input, mensaje) {          // recuadro rojo + mensaje debajo del campo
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
  // Cada regla devuelve '' si el valor es válido, o el mensaje de error.
  function reglaNombre(v) {
    if (v === '') return 'El nombre de la meta es obligatorio.';
    if (v.length < 3) return 'El nombre debe tener al menos 3 caracteres.';
    return '';
  }
  function reglaObjetivo(v) {
    if (v === '') return 'El monto objetivo es obligatorio.';
    if (!/^\d+(\.\d{1,2})?$/.test(v) || parseFloat(v) <= 0 || parseFloat(v) > 99999999.99) return 'Escribe un monto mayor a 0 (máximo 2 decimales).';
    return '';
  }
  function reglaFecha(v) {
    if (v === '') return 'La fecha límite es obligatoria.';
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v) || isNaN(Date.parse(v))) return 'Escribe una fecha válida.';
    return '';
  }

  const camposCrear = [
    { el: document.getElementById('c_nombre'), validar: reglaNombre },
    { el: document.getElementById('c_monto'),  validar: reglaObjetivo },
    { el: document.getElementById('c_fecha'),  validar: reglaFecha }
  ];

  const inNombreEd   = document.getElementById('u_nombre');
  const inObjetivoEd = document.getElementById('u_monto');
  const inAhorradoEd = document.getElementById('u_ahorrado');
  const inFechaEd    = document.getElementById('u_fecha');

  const camposEditar = [
    { el: selMeta, validar: function (v) { return v === '' ? 'Selecciona una meta.' : ''; } },
    { el: inNombreEd,   validar: reglaNombre },
    { el: inObjetivoEd, validar: reglaObjetivo },
    { el: inAhorradoEd, validar: function (v) {
        if (v === '') return 'El monto ahorrado es obligatorio (puede ser 0).';
        if (!/^\d+(\.\d{1,2})?$/.test(v)) return 'Escribe un monto de 0 o más (máximo 2 decimales).';
        if (reglaObjetivo(inObjetivoEd.value.trim()) === '' && parseFloat(v) > parseFloat(inObjetivoEd.value)) return 'Lo ahorrado no puede ser mayor al monto objetivo.';
        return '';
    }},
    { el: inFechaEd, validar: reglaFecha }
  ];

  // Valida una lista de campos. Marca los errores y lleva el foco al primero. Devuelve true si todo es válido.
  function validarCampos(campos) {
    let primero = null;
    campos.forEach(function (c) {
      const msg = c.validar(c.el.value.trim());
      if (msg) {
        marcarError(c.el, msg);
        if (!primero) primero = c.el;
      } else {
        limpiarError(c.el);
      }
    });
    if (primero) { primero.focus(); return false; }
    return true;
  }

  // El error desaparece en cuanto el usuario corrige el campo
  camposCrear.concat(camposEditar).forEach(function (c) {
    c.el.addEventListener(c.el.tagName === 'SELECT' ? 'change' : 'input', function () { limpiarError(c.el); });
  });

  // ================= Comunicación con el servidor =================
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

  // El servidor rechazó campos: marcarlos en el formulario correspondiente
  function marcarErroresServidor(form, errores) {
    let primero = null;
    Object.keys(errores || {}).forEach(function (nombre) {
      const input = form.querySelector('[name="' + nombre + '"]');
      if (input) {
        marcarError(input, errores[nombre]);
        if (!primero) primero = input;
      }
    });
    if (primero) primero.focus();
  }

  // ================= Leer =================
  function cargar() {
    return llamar({ method: 'GET' }, API + '?accion=listar')
      .then(function (r) {
        if (sesionExpirada(r)) return;
        if (!r.exito) { mostrarAlerta(r.mensaje || 'No se pudo cargar la información.', 'err'); return; }
        metas = r.metas;
        pintarLista();
        llenarSelect();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  function pintarLista() {
    lista.innerHTML = '';
    if (metas.length === 0) {
      lista.appendChild(el('p', 'sin-datos', 'Aún no tienes metas. Crea la primera en la pestaña "Nueva Meta".'));
      return;
    }
    metas.forEach(function (m) {
      const objetivo = parseFloat(m.monto_objetivo);
      const ahorrado = parseFloat(m.monto_actual_ahorrado);
      const pct = Math.min(100, Math.round((ahorrado / objetivo) * 100));

      const item = el('div', 'meta-item');
      const arriba = el('div', 'meta-info-top');
      const info = el('div', 'meta-info');

      info.appendChild(el('h4', '', m.nombre));
      const p = el('p');
      p.appendChild(el('span', 'monto-meta', dinero.format(ahorrado)));
      p.appendChild(document.createTextNode(' de ' + dinero.format(objetivo)));
      info.appendChild(p);
      info.appendChild(el('small', '', 'Fecha límite: ' + fechaLegible(m.fecha_limite)));

      const acciones = el('div', 'meta-acciones');

      const btnEditar = el('button', 'btn-icono');
      btnEditar.type = 'button'; btnEditar.title = 'Editar';
      btnEditar.appendChild(el('i', 'fas fa-pen'));
      btnEditar.addEventListener('click', function () { irAEditar(m.id_meta); });

      const btnEliminar = el('button', 'btn-icono eliminar');
      btnEliminar.type = 'button'; btnEliminar.title = 'Eliminar';
      btnEliminar.appendChild(el('i', 'fas fa-trash'));
      btnEliminar.addEventListener('click', function () { pedirEliminar(m); });

      acciones.appendChild(btnEditar);
      acciones.appendChild(btnEliminar);
      arriba.appendChild(info);
      arriba.appendChild(acciones);

      const pista = el('div', 'progreso-track');
      const relleno = el('div', 'progreso-fill', pct + '%');
      relleno.style.width = pct + '%';
      pista.appendChild(relleno);

      item.appendChild(arriba);
      item.appendChild(pista);
      lista.appendChild(item);
    });
  }

  // ----- Select de "Editar Meta" -----
  function llenarSelect() {
    const anterior = selMeta.value;
    selMeta.innerHTML = '';
    const vacia = el('option', '', metas.length ? 'Selecciona una meta...' : 'No tienes metas registradas');
    vacia.value = '';
    selMeta.appendChild(vacia);
    metas.forEach(function (m) {
      const o = el('option', '', m.nombre);
      o.value = m.id_meta;
      selMeta.appendChild(o);
    });
    if (anterior && metas.some(function (m) { return String(m.id_meta) === anterior; })) selMeta.value = anterior;
    cargarEnFormulario(selMeta.value);
  }

  // Pone en el formulario de editar los datos de la meta elegida (o lo vacía)
  function cargarEnFormulario(id) {
    const m = metas.find(function (x) { return String(x.id_meta) === String(id); });
    inNombreEd.value   = m ? m.nombre : '';
    inObjetivoEd.value = m ? parseFloat(m.monto_objetivo).toFixed(2) : '';
    inAhorradoEd.value = m ? parseFloat(m.monto_actual_ahorrado).toFixed(2) : '';
    inFechaEd.value    = m ? m.fecha_limite : '';
  }

  selMeta.addEventListener('change', function () {
    cargarEnFormulario(selMeta.value);
    [inNombreEd, inObjetivoEd, inAhorradoEd, inFechaEd].forEach(limpiarError);
  });

  function irAEditar(id) {                        // botón del lápiz en la lista
    irATab('editar');
    selMeta.value = String(id);
    cargarEnFormulario(id);
    camposEditar.forEach(function (c) { limpiarError(c.el); });
    inNombreEd.focus();
  }

  document.getElementById('btnCancelarEditar').addEventListener('click', function () {
    camposEditar.forEach(function (c) { limpiarError(c.el); });
    irATab('leer');
  });

  // ================= Crear =================
  formCrear.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos(camposCrear)) return;

    abrirModal('Guardar meta', '¿Deseas guardar esta meta de ahorro?', 'Sí, guardar', false, function () {
      return enviarPost({
        accion: 'crear',
        nombre: document.getElementById('c_nombre').value.trim(),
        monto_objetivo: document.getElementById('c_monto').value.trim(),
        fecha_limite: document.getElementById('c_fecha').value.trim()
      }).then(function (r) {
        if (sesionExpirada(r)) return;
        $('#modalConfirmar').modal('hide');
        if (r.exito) {
          formCrear.reset();
          camposCrear.forEach(function (c) { limpiarError(c.el); });
          mostrarAlerta(r.mensaje, 'ok');          // confirmación de alta
          irATab('leer');
          return cargar();
        }
        marcarErroresServidor(formCrear, r.errores);
        mostrarAlerta(r.mensaje || 'No se pudo guardar la meta.', 'err');
      });
    });
  });

  // ================= Editar =================
  formEditar.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos(camposEditar)) return;

    abrirModal('Actualizar meta', '¿Deseas guardar los cambios de esta meta?', 'Sí, actualizar', false, function () {
      return enviarPost({
        accion: 'actualizar',
        id_meta: selMeta.value,
        nombre: inNombreEd.value.trim(),
        monto_objetivo: inObjetivoEd.value.trim(),
        monto_actual_ahorrado: inAhorradoEd.value.trim(),
        fecha_limite: inFechaEd.value.trim()
      }).then(function (r) {
        if (sesionExpirada(r)) return;
        $('#modalConfirmar').modal('hide');
        if (r.exito) {
          mostrarAlerta(r.mensaje, 'ok');          // confirmación de cambio
          irATab('leer');
          return cargar();
        }
        marcarErroresServidor(formEditar, r.errores);
        mostrarAlerta(r.mensaje || 'No se pudo actualizar la meta.', 'err');
      });
    });
  });

  // ================= Eliminar =================
  function pedirEliminar(m) {
    abrirModal('Eliminar meta',
      '¿Seguro que deseas eliminar "' + m.nombre + '"? Esta acción no se puede deshacer.',
      'Sí, eliminar', true, function () {
        return enviarPost({ accion: 'eliminar', id_meta: m.id_meta }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            mostrarAlerta(r.mensaje, 'ok');        // confirmación de baja
            return cargar();
          }
          mostrarAlerta(r.mensaje || 'No se pudo eliminar la meta.', 'err');
        });
      });
  }

  // ================= Botón "Aceptar" del modal =================
  btnModalOk.addEventListener('click', function () {
    if (!accionPendiente) return;
    btnModalOk.disabled = true;                    // evita doble clic
    Promise.resolve(accionPendiente()).catch(function () {
      $('#modalConfirmar').modal('hide');
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
    });
  });

  // Si el navegador restaura la página desde caché (botón "atrás"), recargar
  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

  // ================= Inicio =================
  cargar();
});
