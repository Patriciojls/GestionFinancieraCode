// aldrickcrud.js — CRUD de Ingresos (aldrickcrud.php)
document.addEventListener('DOMContentLoaded', function () {

  const API   = '../../controllers/IngresoController.php';
  const CSRF  = document.querySelector('meta[name="csrf-token"]').content;

  const form        = document.getElementById('formIngreso');
  const inId        = document.getElementById('inputId');
  const inFecha     = document.getElementById('inputFecha');
  const inMonto     = document.getElementById('inputMonto');
  const inCategoria = document.getElementById('inputCategoria');
  const inDesc      = document.getElementById('inputDescripcion');
  const tituloForm  = document.getElementById('tituloForm');
  const btnGuardar  = document.getElementById('btnGuardar');
  const btnCancelar = document.getElementById('btnCancelarEdicion');
  const lista       = document.getElementById('listaIngresos');
  const alerta      = document.getElementById('alertaGlobal');
  const btnModalOk  = document.getElementById('btnModalOk');

  const CATEGORIAS = {
    salario:     { nombre: 'Salario',     icono: 'fa-briefcase' },
    freelance:   { nombre: 'Freelance',   icono: 'fa-laptop-code' },
    ventas:      { nombre: 'Ventas',      icono: 'fa-shopping-cart' },
    inversiones: { nombre: 'Inversiones', icono: 'fa-chart-line' },
    otros:       { nombre: 'Otros',       icono: 'fa-coins' }
  };

  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  let ingresos = [];            // copia local de lo que devolvió el servidor
  let accionPendiente = null;   // función que se ejecuta al aceptar el modal
  let timerAlerta = null;

  // ================= Utilidades de interfaz =================
  function hoy() {
    const d = new Date();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + mm + '-' + dd;
  }

  function fechaLegible(iso) {            // 2026-07-08 -> 08/07/2026 (sin zonas horarias)
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  function mostrarAlerta(texto, tipo) {   // mensaje de confirmación / error
    alerta.textContent = texto;
    alerta.className = tipo === 'ok' ? 'ok' : 'err';
    alerta.style.display = 'block';
    clearTimeout(timerAlerta);
    timerAlerta = setTimeout(function () { alerta.style.display = 'none'; }, 4000);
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

  function abrirModal(titulo, texto, textoBoton, peligro, alAceptar) {
    document.getElementById('modalTitulo').textContent = titulo;
    document.getElementById('modalTexto').textContent  = texto;
    btnModalOk.textContent = textoBoton;
    btnModalOk.classList.toggle('peligro', !!peligro);
    btnModalOk.disabled = false;
    accionPendiente = alAceptar;
    $('#modalConfirmar').modal('show');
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
    if (v === '') return 'Selecciona una fuente.';
    if (!CATEGORIAS[v]) return 'La fuente seleccionada no es válida.';
    return '';
  }
  function validarDescripcion(v) {
    if (v.length > 255) return 'La descripción no puede pasar de 255 caracteres.';
    return '';
  }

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
    if (primero) { primero.focus(); return false; }
    return true;
  }

  campos.forEach(function (c) {
    const evento = c.el.tagName === 'SELECT' ? 'change' : 'input';
    c.el.addEventListener(evento, function () { limpiarError(c.el); });
  });

  // ================= Comunicación con el servidor =================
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
    if (datos.sesion_expirada) {
      window.location.replace('../login.php');
      return true;
    }
    return false;
  }

  // ================= Leer (listar + resumen) =================
  function cargar() {
    return llamar({ method: 'GET' }, API + '?accion=listar')
      .then(function (datos) {
        if (sesionExpirada(datos)) return;
        if (!datos.exito) { mostrarAlerta(datos.mensaje || 'No se pudo cargar la información.', 'err'); return; }
        ingresos = datos.ingresos;
        pintarResumen(datos.resumen);
        pintarLista();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  function pintarResumen(r) {
    document.getElementById('resTotalMes').textContent  = dinero.format(r.total_mes);
    document.getElementById('resPromedio').textContent  = dinero.format(r.promedio_mes);
    document.getElementById('resTotalAnio').textContent = dinero.format(r.total_anio);
  }

  function el(tag, clase, texto) {
    const e = document.createElement(tag);
    if (clase) e.className = clase;
    if (texto !== undefined) e.textContent = texto;     // textContent: nunca interpreta HTML
    return e;
  }

  function pintarLista() {
    lista.innerHTML = '';
    if (ingresos.length === 0) {
      lista.appendChild(el('p', 'sin-datos', 'Aún no tienes ingresos registrados. Agrega el primero con el formulario.'));
      return;
    }
    ingresos.forEach(function (ing) {
      const cat = CATEGORIAS[ing.categoria] || { nombre: ing.categoria, icono: 'fa-coins' };

      const item = el('div', 'ingreso-item');
      const info = el('div', 'ingreso-info');

      const h4 = el('h4');
      h4.appendChild(el('span', 'monto-ingreso', '+' + dinero.format(parseFloat(ing.monto))));
      info.appendChild(h4);

      const badge = el('div', 'categoria-badge');
      const icono = el('i', 'fas ' + cat.icono);
      badge.appendChild(icono);
      badge.appendChild(document.createTextNode(' ' + cat.nombre));
      info.appendChild(badge);

      if (ing.descripcion) info.appendChild(el('p', '', ing.descripcion));
      info.appendChild(el('small', '', fechaLegible(ing.fecha)));

      const acciones = el('div', 'ingreso-acciones');
      const btnEditar = el('button', 'btn-icono');
      btnEditar.type = 'button';
      btnEditar.title = 'Editar';
      btnEditar.appendChild(el('i', 'fas fa-pen'));
      btnEditar.addEventListener('click', function () { iniciarEdicion(ing); });

      const btnEliminar = el('button', 'btn-icono eliminar');
      btnEliminar.type = 'button';
      btnEliminar.title = 'Eliminar';
      btnEliminar.appendChild(el('i', 'fas fa-trash'));
      btnEliminar.addEventListener('click', function () { pedirEliminar(ing); });

      acciones.appendChild(btnEditar);
      acciones.appendChild(btnEliminar);

      item.appendChild(info);
      item.appendChild(acciones);
      lista.appendChild(item);
    });
  }

  // ================= Crear / Actualizar =================
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarFormulario()) return;

    const editando = inId.value !== '';
    abrirModal(
      editando ? 'Actualizar ingreso' : 'Guardar ingreso',
      editando ? '¿Deseas guardar los cambios de este ingreso?' : '¿Deseas registrar este ingreso?',
      editando ? 'Sí, actualizar' : 'Sí, guardar',
      false,
      guardar
    );
  });

  function guardar() {
    const editando = inId.value !== '';
    const datos = {
      accion:      editando ? 'actualizar' : 'crear',
      id_ingreso:  inId.value,
      fecha:       inFecha.value.trim(),
      monto:       inMonto.value.trim(),
      categoria:   inCategoria.value,
      descripcion: inDesc.value.trim()
    };

    return enviarPost(datos).then(function (r) {
      if (sesionExpirada(r)) return;
      $('#modalConfirmar').modal('hide');

      if (r.exito) {
        resetFormulario();
        mostrarAlerta(r.mensaje, 'ok');            // confirmación de add / edit
        return cargar();
      }
      if (r.errores) {                              // el servidor rechazó algún campo
        let primero = null;
        campos.forEach(function (c) {
          if (r.errores[c.el.name]) {
            marcarError(c.el, r.errores[c.el.name]);
            if (!primero) primero = c.el;
          }
        });
        if (primero) primero.focus();
      }
      mostrarAlerta(r.mensaje || 'No se pudo guardar el ingreso.', 'err');
    });
  }

  // ================= Editar =================
  function iniciarEdicion(ing) {
    inId.value        = ing.id_ingreso;
    inFecha.value     = ing.fecha;
    inMonto.value     = parseFloat(ing.monto).toFixed(2);
    inCategoria.value = ing.categoria;
    inDesc.value      = ing.descripcion || '';
    campos.forEach(function (c) { limpiarError(c.el); });

    tituloForm.textContent = 'Editar ingreso';
    btnGuardar.innerHTML = '<i class="fas fa-save"></i> Guardar cambios';
    btnCancelar.style.display = 'block';
    inMonto.focus();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  btnCancelar.addEventListener('click', resetFormulario);

  function resetFormulario() {
    form.reset();
    inId.value = '';
    inFecha.value = hoy();
    campos.forEach(function (c) { limpiarError(c.el); });
    tituloForm.textContent = 'Nuevo ingreso';
    btnGuardar.innerHTML = '<i class="fas fa-save"></i> Guardar';
    btnCancelar.style.display = 'none';
  }

  // ================= Eliminar =================
  function pedirEliminar(ing) {
    abrirModal(
      'Eliminar ingreso',
      '¿Seguro que deseas eliminar el ingreso de ' + dinero.format(parseFloat(ing.monto)) +
        ' del ' + fechaLegible(ing.fecha) + '? Esta acción no se puede deshacer.',
      'Sí, eliminar',
      true,
      function () {
        return enviarPost({ accion: 'eliminar', id_ingreso: ing.id_ingreso }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            if (inId.value === String(ing.id_ingreso)) resetFormulario();
            mostrarAlerta(r.mensaje, 'ok');        // confirmación de delete
            return cargar();
          }
          mostrarAlerta(r.mensaje || 'No se pudo eliminar el ingreso.', 'err');
        });
      }
    );
  }

  // ================= Botón aceptar del modal =================
  btnModalOk.addEventListener('click', function () {
    if (!accionPendiente) return;
    btnModalOk.disabled = true;                       // evita doble clic
    Promise.resolve(accionPendiente()).catch(function () {
      $('#modalConfirmar').modal('hide');
      mostrarAlerta('No se pudo conectar con el servidor.', 'err');
    });
  });

  // Si el navegador restaura la página desde caché (botón "atrás"), recargar
  window.addEventListener('pageshow', function (e) { if (e.persisted) window.location.reload(); });

  // ================= Inicio =================
  inFecha.value = hoy();
  cargar();
});
