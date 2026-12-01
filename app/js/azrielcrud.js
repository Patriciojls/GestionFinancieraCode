// azrielcrud.js — CRUD de Deudas (azrielcrud.php)
// Flujo de cada formulario:  validar -> modal de confirmación -> enviar al servidor -> mensaje de éxito
document.addEventListener('DOMContentLoaded', function () {

  const API  = '../../controllers/DeudaController.php';
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;

  const formCrear = document.getElementById('formCrear');
  const formPago  = document.getElementById('formPago');
  const lista     = document.getElementById('listaDeudas');
  const selDeuda  = document.getElementById('u_deuda');
  const infoSaldo = document.getElementById('infoSaldo');
  const alerta    = document.getElementById('alertaGlobal');
  const btnModalOk = document.getElementById('btnModalOk');

  const dinero = new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' });

  let deudas = [];              // lo último que devolvió el servidor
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
  function hoy() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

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

  function marcarError(input, mensaje) {          // recuadro rojo + mensaje debajo del campo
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

  // ================= Validación =================
  // Cada regla devuelve '' si el valor es válido, o el mensaje de error.
  function esMonto(v) { return /^\d+(\.\d{1,2})?$/.test(v) && parseFloat(v) > 0 && parseFloat(v) <= 99999999.99; }

  const camposCrear = [
    { el: document.getElementById('c_nombre'), validar: function (v) {
        if (v === '') return 'El nombre es obligatorio.';
        if (v.length < 3) return 'El nombre debe tener al menos 3 caracteres.';
        return '';
    }},
    { el: document.getElementById('c_monto'), validar: function (v) {
        if (v === '') return 'El monto total es obligatorio.';
        if (!esMonto(v)) return 'Escribe un monto mayor a 0 (máximo 2 decimales).';
        return '';
    }},
    { el: document.getElementById('c_tasa'), validar: function (v) {
        if (v === '') return 'La tasa de interés es obligatoria.';
        if (!/^\d+(\.\d{1,2})?$/.test(v) || parseFloat(v) > 100) return 'Escribe una tasa entre 0 y 100 (máximo 2 decimales).';
        return '';
    }},
    { el: document.getElementById('c_pago'), validar: function (v) {
        if (v === '') return 'El pago mensual es obligatorio.';
        if (!esMonto(v)) return 'Escribe un pago mayor a 0 (máximo 2 decimales).';
        return '';
    }},
    { el: document.getElementById('c_fecha'), validar: function (v) {
        if (v === '') return 'La fecha de inicio es obligatoria.';
        if (!/^\d{4}-\d{2}-\d{2}$/.test(v) || isNaN(Date.parse(v))) return 'Escribe una fecha válida.';
        return '';
    }}
  ];

  const camposPago = [
    { el: selDeuda, validar: function (v) {
        if (v === '') return 'Selecciona una deuda.';
        return '';
    }},
    { el: document.getElementById('u_abono'), validar: function (v) {
        if (v === '') return 'El monto del abono es obligatorio.';
        if (!esMonto(v)) return 'Escribe un abono mayor a 0 (máximo 2 decimales).';
        const d = deudaSeleccionada();
        if (d && parseFloat(v) > parseFloat(d.saldo_pendiente)) return 'El abono no puede ser mayor al saldo pendiente (' + dinero.format(parseFloat(d.saldo_pendiente)) + ').';
        return '';
    }}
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
  camposCrear.concat(camposPago).forEach(function (c) {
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
        deudas = r.deudas;
        pintarLista();
        llenarSelect();
      })
      .catch(function () { mostrarAlerta('No se pudo conectar con el servidor.', 'err'); });
  }

  // Meses que faltan para liquidar (fórmula de amortización). null = el pago no cubre los intereses.
  function calcularMeses(saldo, tasaAnual, pago) {
    const r = (tasaAnual / 100) / 12;
    if (saldo <= 0) return 'liquidada';
    if (pago <= 0 || pago <= saldo * r) return null;
    if (r === 0) return Math.ceil(saldo / pago);
    return Math.ceil(-Math.log(1 - (r * saldo) / pago) / Math.log(1 + r));
  }

  function pintarLista() {
    lista.innerHTML = '';
    if (deudas.length === 0) {
      lista.appendChild(el('p', 'sin-datos', 'Aún no tienes deudas registradas. Agrega la primera en la pestaña "Registrar".'));
      return;
    }
    deudas.forEach(function (d) {
      const saldo = parseFloat(d.saldo_pendiente);
      const meses = calcularMeses(saldo, parseFloat(d.tasa_interes_anual), parseFloat(d.pago_mensual));
      const liquidada = meses === 'liquidada';
      const estado = liquidada ? 'Liquidada' : (meses === null ? 'Sin liquidar con este pago' : meses + ' meses restantes');

      const item = el('div', 'deuda-item');
      const info = el('div', 'deuda-info');

      const h4 = el('h4');
      h4.appendChild(el('span', 'monto-deuda', dinero.format(saldo)));
      info.appendChild(h4);

      const badge = el('div', 'estado-badge' + (liquidada ? ' liquidada' : ''));
      badge.appendChild(el('i', 'fas fa-' + (liquidada ? 'check-circle' : 'clock')));
      badge.appendChild(document.createTextNode(' ' + estado));
      info.appendChild(badge);

      info.appendChild(el('p', '', d.nombre + ' — Tasa: ' + d.tasa_interes_anual + '% anual · Pago mensual: ' + dinero.format(parseFloat(d.pago_mensual))));
      info.appendChild(el('small', '', 'Monto original: ' + dinero.format(parseFloat(d.monto_total)) + ' · Inicio: ' + fechaLegible(d.fecha_inicio)));

      const acciones = el('div', 'deuda-acciones');

      const btnPago = el('button', 'btn-icono');
      btnPago.type = 'button'; btnPago.title = 'Registrar pago';
      btnPago.appendChild(el('i', 'fas fa-pen'));
      btnPago.addEventListener('click', function () { irAPago(d.id_deuda); });

      const btnEliminar = el('button', 'btn-icono eliminar');
      btnEliminar.type = 'button'; btnEliminar.title = 'Eliminar';
      btnEliminar.appendChild(el('i', 'fas fa-trash'));
      btnEliminar.addEventListener('click', function () { pedirEliminar(d); });

      acciones.appendChild(btnPago);
      acciones.appendChild(btnEliminar);
      item.appendChild(info);
      item.appendChild(acciones);
      lista.appendChild(item);
    });
  }

  function fechaLegible(iso) {                    // 2026-07-08 -> 08/07/2026
    const p = String(iso).split('-');
    return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : iso;
  }

  // ----- Select de "Registrar pago" -----
  function llenarSelect() {
    const anterior = selDeuda.value;
    selDeuda.innerHTML = '';
    const vacia = el('option', '', deudas.length ? 'Selecciona una deuda...' : 'No tienes deudas registradas');
    vacia.value = '';
    selDeuda.appendChild(vacia);
    deudas.forEach(function (d) {
      const o = el('option', '', d.nombre);
      o.value = d.id_deuda;
      selDeuda.appendChild(o);
    });
    if (anterior && deudas.some(function (d) { return String(d.id_deuda) === anterior; })) selDeuda.value = anterior;
    actualizarInfoSaldo();
  }

  function deudaSeleccionada() {
    return deudas.find(function (d) { return String(d.id_deuda) === selDeuda.value; });
  }

  function actualizarInfoSaldo() {
    const d = deudaSeleccionada();
    infoSaldo.textContent = d
      ? 'Saldo pendiente: ' + dinero.format(parseFloat(d.saldo_pendiente)) + ' · Pago mensual: ' + dinero.format(parseFloat(d.pago_mensual))
      : '';
  }
  selDeuda.addEventListener('change', actualizarInfoSaldo);

  function irAPago(id) {                          // botón del lápiz en la lista
    irATab('pago');
    selDeuda.value = String(id);
    actualizarInfoSaldo();
    limpiarError(selDeuda);
    document.getElementById('u_abono').focus();
  }

  // ================= Crear =================
  formCrear.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos(camposCrear)) return;

    abrirModal('Registrar deuda', '¿Deseas registrar esta deuda?', 'Sí, registrar', false, function () {
      return enviarPost({
        accion: 'crear',
        nombre: document.getElementById('c_nombre').value.trim(),
        monto_total: document.getElementById('c_monto').value.trim(),
        tasa_interes_anual: document.getElementById('c_tasa').value.trim(),
        pago_mensual: document.getElementById('c_pago').value.trim(),
        fecha_inicio: document.getElementById('c_fecha').value.trim()
      }).then(function (r) {
        if (sesionExpirada(r)) return;
        $('#modalConfirmar').modal('hide');
        if (r.exito) {
          resetCrear();
          mostrarAlerta(r.mensaje, 'ok');          // confirmación de alta
          irATab('leer');
          return cargar();
        }
        marcarErroresServidor(formCrear, r.errores);
        mostrarAlerta(r.mensaje || 'No se pudo registrar la deuda.', 'err');
      });
    });
  });

  function resetCrear() {
    formCrear.reset();
    document.getElementById('c_fecha').value = hoy();
    camposCrear.forEach(function (c) { limpiarError(c.el); });
  }

  // ================= Registrar pago (actualizar) =================
  formPago.addEventListener('submit', function (e) {
    e.preventDefault();
    if (!validarCampos(camposPago)) return;

    const d = deudaSeleccionada();
    const abono = document.getElementById('u_abono').value.trim();
    abrirModal('Registrar pago',
      '¿Deseas registrar un pago de ' + dinero.format(parseFloat(abono)) + ' a "' + d.nombre + '"?',
      'Sí, registrar pago', false, function () {
        return enviarPost({ accion: 'abonar', id_deuda: d.id_deuda, abono: abono }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            formPago.reset();
            camposPago.forEach(function (c) { limpiarError(c.el); });
            mostrarAlerta(r.mensaje + ' Nuevo saldo: ' + dinero.format(r.saldo), 'ok');   // confirmación de cambio
            irATab('leer');
            return cargar();
          }
          marcarErroresServidor(formPago, r.errores);
          mostrarAlerta(r.mensaje || 'No se pudo registrar el pago.', 'err');
        });
      });
  });

  // ================= Eliminar =================
  function pedirEliminar(d) {
    abrirModal('Eliminar deuda',
      '¿Seguro que deseas eliminar "' + d.nombre + '"? Esta acción no se puede deshacer.',
      'Sí, eliminar', true, function () {
        return enviarPost({ accion: 'eliminar', id_deuda: d.id_deuda }).then(function (r) {
          if (sesionExpirada(r)) return;
          $('#modalConfirmar').modal('hide');
          if (r.exito) {
            mostrarAlerta(r.mensaje, 'ok');        // confirmación de baja
            return cargar();
          }
          mostrarAlerta(r.mensaje || 'No se pudo eliminar la deuda.', 'err');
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
  document.getElementById('c_fecha').value = hoy();
  cargar();
});
