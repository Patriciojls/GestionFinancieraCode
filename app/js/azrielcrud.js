// azrielcrud.js — validación y modales del CRUD de Deudas (azrielcrud.php)
const formDeuda = document.getElementById('formDeuda');
const nombre = document.getElementById('nombre');
const montoTotal = document.getElementById('monto_total');
const tasa = document.getElementById('tasa_interes_anual');
const pagoMensual = document.getElementById('pago_mensual');
const fechaInicio = document.getElementById('fecha_inicio');

const formAbono = document.getElementById('formAbono');
const idDeuda = document.getElementById('id_deuda');
const abono = document.getElementById('abono');

const modalGuardar = new bootstrap.Modal(document.getElementById('modalGuardar'));
const modalEliminar = new bootstrap.Modal(document.getElementById('modalEliminar'));

// Aquí se guarda cuál formulario está esperando la confirmación
let formPendiente = null;

// Poner el recuadro rojo y el mensaje debajo del campo
function mostrarError(input, mensaje) {
  input.classList.add('is-invalid');
  document.getElementById('error-' + input.id).textContent = mensaje;
}

// Quitar el error de un campo
function quitarError(input) {
  input.classList.remove('is-invalid');
  document.getElementById('error-' + input.id).textContent = '';
}

// Revisa el formulario de nueva deuda; devuelve true si todo está bien
function validarDeuda() {
  let primerError = null;
  quitarError(nombre);
  quitarError(montoTotal);
  quitarError(tasa);
  quitarError(pagoMensual);
  quitarError(fechaInicio);

  if (nombre.value.trim() === '') {
    mostrarError(nombre, 'El nombre es obligatorio.');
    primerError = nombre;
  } else if (nombre.value.trim().length < 3) {
    mostrarError(nombre, 'El nombre debe tener al menos 3 caracteres.');
    primerError = nombre;
  }

  const patronDinero = /^[0-9]+(\.[0-9]{1,2})?$/;

  if (montoTotal.value.trim() === '') {
    mostrarError(montoTotal, 'El monto total es obligatorio.');
    if (primerError === null) primerError = montoTotal;
  } else if (!patronDinero.test(montoTotal.value.trim()) || Number(montoTotal.value) <= 0) {
    mostrarError(montoTotal, 'Escribe un monto mayor a 0 (máximo 2 decimales).');
    if (primerError === null) primerError = montoTotal;
  }

  if (tasa.value.trim() === '') {
    mostrarError(tasa, 'La tasa de interés es obligatoria.');
    if (primerError === null) primerError = tasa;
  } else if (!patronDinero.test(tasa.value.trim()) || Number(tasa.value) > 100) {
    mostrarError(tasa, 'Escribe una tasa entre 0 y 100.');
    if (primerError === null) primerError = tasa;
  }

  if (pagoMensual.value.trim() === '') {
    mostrarError(pagoMensual, 'El pago mensual es obligatorio.');
    if (primerError === null) primerError = pagoMensual;
  } else if (!patronDinero.test(pagoMensual.value.trim()) || Number(pagoMensual.value) <= 0) {
    mostrarError(pagoMensual, 'Escribe un pago mayor a 0 (máximo 2 decimales).');
    if (primerError === null) primerError = pagoMensual;
  }

  if (fechaInicio.value === '') {
    mostrarError(fechaInicio, 'La fecha de inicio es obligatoria.');
    if (primerError === null) primerError = fechaInicio;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Revisa el formulario de abono; devuelve true si todo está bien
function validarAbono() {
  let primerError = null;
  quitarError(idDeuda);
  quitarError(abono);

  if (idDeuda.value === '') {
    mostrarError(idDeuda, 'Selecciona una deuda.');
    primerError = idDeuda;
  }

  if (abono.value.trim() === '') {
    mostrarError(abono, 'El monto del abono es obligatorio.');
    if (primerError === null) primerError = abono;
  } else if (!/^[0-9]+(\.[0-9]{1,2})?$/.test(abono.value.trim()) || Number(abono.value) <= 0) {
    mostrarError(abono, 'Escribe un abono mayor a 0 (máximo 2 decimales).');
    if (primerError === null) primerError = abono;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Al enviar "nueva deuda": validar y pedir confirmación
formDeuda.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validarDeuda()) {
    formPendiente = formDeuda;
    document.getElementById('modalGuardarTitulo').textContent = 'Registrar deuda';
    document.getElementById('modalGuardarTexto').textContent = '¿Deseas registrar la deuda "' + nombre.value.trim() + '"?';
    modalGuardar.show();
  }
});

// Al enviar "abono": validar y pedir confirmación
formAbono.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validarAbono()) {
    formPendiente = formAbono;
    document.getElementById('modalGuardarTitulo').textContent = 'Registrar abono';
    document.getElementById('modalGuardarTexto').textContent = '¿Deseas registrar un abono de $' + abono.value.trim() + '?';
    modalGuardar.show();
  }
});

// Si confirma en el modal, se envía el formulario que estaba esperando
document.getElementById('btnConfirmarGuardar').addEventListener('click', function () {
  formPendiente.submit();
});

// Botones "Abonar": eligen la deuda en el select y llevan el foco al monto
const botonesAbonar = document.querySelectorAll('.btn-abonar');
botonesAbonar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    idDeuda.value = boton.dataset.id;
    quitarError(idDeuda);
    abono.focus();
  });
});

// Botones "Eliminar": ponen el id en el modal y lo abren
const botonesEliminar = document.querySelectorAll('.btn-eliminar');
botonesEliminar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    document.getElementById('idEliminar').value = boton.dataset.id;
    document.getElementById('textoEliminar').textContent = '¿Seguro que deseas eliminar la deuda "' + boton.dataset.nombre + '"? Esta acción no se puede deshacer.';
    modalEliminar.show();
  });
});
