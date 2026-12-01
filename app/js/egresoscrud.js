// egresoscrud.js — CRUD de Egresos (egresoscrud.php)
document.addEventListener('DOMContentLoaded', function () {

  const API  = '../../controllers/GastoController.php';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const form        = document.getElementById('formEgreso');
  const inId        = document.getElementById('inputId');
  const inFecha     = document.getElementById('inputFecha');
  const inMonto     = document.getElementById('inputMonto');
  const inCategoria = document.getElementById('inputCategoria');
  const inDesc      = document.getElementById('inputDescripcion');
  const tituloForm  = document.getElementById('tituloFormEgreso');
  const tbody       = document.getElementById('tbodyEgresos');
  const alerta      = document.getElementById('alertaGlobal');
  const btnOkGuardar  = document.getElementById('btnConfirmarGuardar');
  const btnOkEliminar = document.getElementById('btnConfirmarEliminar');

  const CATEGORIAS = {
    renta:           { nombre: 'Renta',           icono: 'fa-home' },
    alimentacion:    { nombre: 'Alimentación',    icono: 'fa-utensils' },
    transporte:      { nombre: 'Transporte',      icono: 'fa-gas-pump' },
    servicios:       { nombre: 'Servicios',       icono: 'fa-bolt' },
    entretenimiento: { nombre: 'Entretenimiento', icono: 'fa-film' },
    otros:           { nombre: 'Otros',           icono: 'fa-box' }
  };

  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  let egresos = [];
  let reabrirFormulario = false;   // true = si se cancela la confirmación, volver al formulario
  let egresoAEliminar = null;
  let timerAlerta = null;

  // ================= Utilidades =================
  function hoy() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  function fechaLegible(iso) {
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }
  function mostrarAlerta(texto, tipo) {
    alerta.textContent = texto;
    alerta.className = tipo === 'ok' ? 'ok' : 'err';
    alerta.style.display = 'block';
    clearTimeout(timerAlerta);
    timerAlerta = setTimeout(function () { alerta.style.display = 'none'; }, 4000);
  }
  function el(tag, clase, texto) {
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto !== undefined) e.textContent = texto;      // textContent: nunca interpreta HTML
    return e;
  }

  // Cambia de un modal a otro esperando a que el primero termine de cerrarse
  function cambiarModal(ocultar, mostrar, despues) {
    $(ocultar).one('hidden.bs.modal', function () {
      $(mostrar).one('shown.bs.modal', function () { if (despues) despues(); });
      $(mostrar).modal('show');
    });
    $(ocultar).modal('hide');
  }

  function marcarError(input, mensaje) {
    const fb = document.getElementById('err-' + input.name);
    input.classList.add('is-invalid');
    fb.textContent = mensaje;
    fb.classList.add('d-block');
  }
  function limpiarError(input) {
    const fb = document.getElementById('err-' + input.name);
    input.classList.remove('is-invalid');
    fb.textContent = '';
    fb.classList.remove('d-block');
  }

  // ================= Validación en el cliente =================
  const campos = [
    { el: inFecha,     validar: validarFecha },
    { el: inMonto,     validar: validarMonto },
    { el: inCategoria, validar: validarCategoria },
    { el: inDesc,      validar: validarDescripcion }
  ];

  function validarFecha(v) {
    if (v === '') return 'La fecha es obligatoria.';
    if (!/^\d{4}-\d{2}-\d{2}$/.test(v) || isNaN(Date.parse(v))) return 'Escribe una fecha válida.';
    return '';
  }
  function validarMonto(v) {
    if (v === '') return 'El monto es obligatorio.';
    if (!/^\d+(\.\d{1,2})?$/.test(v) || parseFloat(v) <= 0) return 'Escribe un monto mayor a 0 (máximo 2 decimales).';
    if (parseFloat(v) > 99999999.99) return 'El monto es demasiado grande.';
    return '';
  }
  function validarCategoria(v) {
    if (v === '') return 'Selecciona una categoría.';
    if (!CATEGORIAS[v]) return 'La categoría seleccionada no es válida.';
    return '';
  }
  function validarDescripcion(v) {
    if (v.length > 255) return 'La descripción no puede pasar de 255 caracteres.';
    return '';
  }

  // Valida todo; marca errores y devuelve el primer campo inválido (o null)
  function validarFormulario() {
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
    return primero;
  }

  campos.forEach(function (c) {
    const evento = c.el.tagName === 'SELECT' ? 'change' : 'input';
    c.el.addEventListener(evento, function () { limpiarError(c.el); });
  });

  // ================= Servidor =================
  function llamar(opciones, url) {
    return fetch(url || API, Object.assign({
      credentials: 'same-origin',
      headers: { 'X-CSRF-Token': CSRF }
    }, opciones)).then(function (resp) {
      return resp.json().catch(function () { return { exito: false, mensaje: 'Respuesta inválida del servidor.' }; })
        .then(function (datos) { datos._status = resp.status; return datos; });
    });
  }
  function enviarPost(datos) {
    return llamar({ method: 'POST', body: new URLSearchParams(datos) });
  }
  function sesionExpirada(datos) {
    if (datos.sesion_expirada) { window.location.replace('../login.php'); return true; }
    return false;
  }

  // ================= Leer =================
  function cargar() {
    return llamar({ method: 'GET' }, API + '?accion=listar')
      .then(function (datos) {
        if (sesionExpirada(datos)) return;
        if (!datos.exito) { mostrarAlerta(datos.mensaje || 'No se pudo cargar la información.', 'err'); return; }
        egresos = datos.egresos;
        pintarResumen(datos.resumen);
        pintarTabla();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  function pintarResumen(r) {
    document.getElementById('resTotalMes').textContent  = dinero.format(r.total_mes);
    document.getElementById('resPromedio').textContent  = dinero.format(r.promedio_mes);
    document.getElementById('resTotalAnio').textContent = dinero.format(r.total_anio);
  }

  function pintarTabla() {
    tbody.innerHTML = '';
    if (egresos.length === 0) {
      const tr = el('tr');
      const td = el('td', 'sin-datos', 'Aún no tienes egresos registrados. Usa "Registrar Egreso" para agregar el primero.');
      td.colSpan = 5;
      tr.appendChild(td);
      tbody.appendChild(tr);
      return;
    }
    egresos.forEach(function (eg) {
      const cat = CATEGORIAS[eg.categoria] || { nombre: eg.categoria, icono: 'fa-box' };
      const tr = el('tr');

      tr.appendChild(el('td', '', fechaLegible(eg.fecha)));

      const tdCat = el('td');
      const badge = el('span', 'categoria-badge');
      badge.appendChild(el('i', 'fas ' + cat.icono));
      badge.appendChild(document.createTextNode(' ' + cat.nombre));
      tdCat.appendChild(badge);
      tr.appendChild(tdCat);

      const tdDesc = el('td', '', eg.descripcion || '—');
      tdDesc.style.color = '#ccc';
      tr.appendChild(tdDesc);

      tr.appendChild(el('td', 'text-right monto-egreso', '-' + dinero.format(parseFloat(eg.monto))));

      const tdAcc = el('td');
      const caja = el('div', 'acciones-cell justify-content-end');

      const btnEditar = el('button', 'btn-action edit');
      btnEditar.type = 'button'; btnEditar.title = 'Editar';
      btnEditar.appendChild(el('i', 'fas fa-edit'));
      btnEditar.addEventListener('click', function () { abrirFormulario(eg); });

      const btnEliminar = el('button', 'btn-action delete');
      btnEliminar.type = 'button'; btnEliminar.title = 'Eliminar';
      btnEliminar.appendChild(el('i', 'fas fa-trash'));
      btnEliminar.addEventListener('click', function () { pedirEliminar(eg); });

      caja.appendChild(btnEditar);
      caja.appendChild(btnEliminar);
      tdAcc.appendChild(caja);
      tr.appendChild(tdAcc);

      tbody.appendChild(tr);
    });
  }

  // ================= Abrir el formulario (nuevo / editar) =================
  function abrirFormulario(eg) {
    form.reset();
    campos.forEach(function (c) { limpiarError(c.el); });

    if (eg) {
      inId.value        = eg.id_gasto;
      inFecha.value     = eg.fecha;
      inMonto.value     = parseFloat(eg.monto).toFixed(2);
      inCategoria.value = eg.categoria;
      inDesc.value      = eg.descripcion || '';
      tituloForm.innerHTML = '<i class="fas fa-edit" style="color:#f4a820;"></i> Editar Egreso';
    } else {
      inId.value = '';
      inFecha.value = hoy();
      tituloForm.innerHTML = '<i class="fas fa-plus-circle" style="color:#ff4444;"></i> Registrar Nuevo Egreso';
    }
    $('#modalFormEgreso').one('shown.bs.modal', function () { inFecha.focus(); });
    $('#modalFormEgreso').modal('show');
  }

  document.getElementById('btnNuevoEgreso').addEventListener('click', function () { abrirFormulario(null); });

  // ================= Guardar: validar -> confirmar -> enviar =================
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const primero = validarFormulario();
    if (primero) { primero.focus(); return; }          // recuadro rojo + foco

    const editando = inId.value !== '';
    document.getElementById('textoConfirmar').textContent = editando
      ? '¿Deseas guardar los cambios de este egreso?'
      : '¿Deseas registrar este egreso de ' + dinero.format(parseFloat(inMonto.value)) + '?';
    btnOkGuardar.disabled = false;
    reabrirFormulario = true;                          // si cancela, vuelve al formulario con sus datos
    cambiarModal('#modalFormEgreso', '#modalConfirmar');
  });

  // Cancelar / cerrar la confirmación -> regresar al formulario
  $('#modalConfirmar').on('hidden.bs.modal', function () {
    if (reabrirFormulario) {
      reabrirFormulario = false;
      $('#modalFormEgreso').modal('show');
    }
  });

  btnOkGuardar.addEventListener('click', function () {
    btnOkGuardar.disabled = true;                      // evita doble clic
    reabrirFormulario = false;

    const editando = inId.value !== '';
    enviarPost({
      accion:      editando ? 'actualizar' : 'crear',
      id_gasto:    inId.value,
      fecha:       inFecha.value.trim(),
      monto:       inMonto.value.trim(),
      categoria:   inCategoria.value,
      descripcion: inDesc.value.trim()
    }).then(function (r) {
      if (sesionExpirada(r)) return;

      if (r.exito) {
        $('#modalConfirmar').modal('hide');
        mostrarAlerta(r.mensaje, 'ok');                // confirmación de add / edit
        return cargar();
      }

      // El servidor rechazó algo: volver al formulario con los errores marcados
      let primero = null;
      if (r.errores) {
        campos.forEach(function (c) {
          if (r.errores[c.el.name]) {
            marcarError(c.el, r.errores[c.el.name]);
            if (!primero) primero = c.el;
          }
        });
      }
      mostrarAlerta(r.mensaje || 'No se pudo guardar el egreso.', 'err');
      cambiarModal('#modalConfirmar', '#modalFormEgreso', function () { if (primero) primero.focus(); });
    }).catch(function () {
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
      cambiarModal('#modalConfirmar', '#modalFormEgreso');
    });
  });

  // ================= Eliminar =================
  function pedirEliminar(eg) {
    egresoAEliminar = eg;
    document.getElementById('textoEliminar').textContent =
      '¿Estás seguro de que deseas eliminar el egreso de ' + dinero.format(parseFloat(eg.monto)) +
      ' del ' + fechaLegible(eg.fecha) + '?';
    btnOkEliminar.disabled = false;
    $('#modalEliminarEgreso').modal('show');
  }

  btnOkEliminar.addEventListener('click', function () {
    if (!egresoAEliminar) return;
    btnOkEliminar.disabled = true;
    enviarPost({ accion: 'eliminar', id_gasto: egresoAEliminar.id_gasto }).then(function (r) {
      if (sesionExpirada(r)) return;
      $('#modalEliminarEgreso').modal('hide');
      if (r.exito) {
        mostrarAlerta(r.mensaje, 'ok');                // confirmación de delete
        return cargar();
      }
      mostrarAlerta(r.mensaje || 'No se pudo eliminar el egreso.', 'err');
    }).catch(function () {
      $('#modalEliminarEgreso').modal('hide');
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
    });
  });

  // Si el navegador restaura la página desde caché (botón "atrás"), recargar
  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

  // ================= Inicio =================
  cargar();
});
