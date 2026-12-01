// egresoscrud.js — validación y modales del CRUD de Egresos (egresoscrud.php)
const form = document.getElementById('formEgreso');
const monto = document.getElementById('monto');
const fecha = document.getElementById('fecha');
const categoria = document.getElementById('categoria');
const descripcion = document.getElementById('descripcion');
const accion = document.getElementById('accion');
const idGasto = document.getElementById('id_gasto');
const titulo = document.getElementById('tituloFormulario');
const btnGuardar = document.getElementById('btnGuardar');
const btnCancelar = document.getElementById('btnCancelar');

const modalGuardar = new bootstrap.Modal(document.getElementById('modalGuardar'));
const modalEliminar = new bootstrap.Modal(document.getElementById('modalEliminar'));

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

// Revisa los campos; devuelve true si todo está bien
function validar() {
  let primerError = null;
  quitarError(monto);
  quitarError(fecha);
  quitarError(categoria);
  quitarError(descripcion);

  const valorMonto = monto.value.trim();
  if (valorMonto === '') {
    mostrarError(monto, 'El monto es obligatorio.');
    primerError = monto;
  } else if (!/^[0-9]+(\.[0-9]{1,2})?$/.test(valorMonto) || Number(valorMonto) <= 0) {
    mostrarError(monto, 'Escribe un monto mayor a 0 (máximo 2 decimales).');
    primerError = monto;
  }

  if (fecha.value === '') {
    mostrarError(fecha, 'La fecha es obligatoria.');
    if (primerError === null) primerError = fecha;
  }

  if (categoria.value === '') {
    mostrarError(categoria, 'Selecciona una categoría.');
    if (primerError === null) primerError = categoria;
  }

  if (descripcion.value.length > 255) {
    mostrarError(descripcion, 'La descripción no puede pasar de 255 caracteres.');
    if (primerError === null) primerError = descripcion;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Dejar el formulario en modo "Nuevo egreso"
function modoNuevo() {
  form.reset();
  accion.value = 'crear';
  idGasto.value = '';
  titulo.textContent = 'Nuevo egreso';
  btnGuardar.textContent = 'Agregar egreso';
  btnCancelar.classList.add('d-none');
  quitarError(monto);
  quitarError(fecha);
  quitarError(categoria);
  quitarError(descripcion);
}

// Al enviar: primero validar, luego pedir confirmación
form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validar()) {
    if (accion.value === 'crear') {
      document.getElementById('modalGuardarTitulo').textContent = 'Agregar egreso';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas agregar este egreso de $' + monto.value.trim() + '?';
    } else {
      document.getElementById('modalGuardarTitulo').textContent = 'Guardar cambios';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas guardar los cambios de este egreso?';
    }
    modalGuardar.show();
  }
});

// Si confirma en el modal, se envía al servidor
document.getElementById('btnConfirmarGuardar').addEventListener('click', function () {
  form.submit();
});

// Botones "Editar": llenan el formulario con los data-* del botón
const botonesEditar = document.querySelectorAll('.btn-editar');
botonesEditar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    modoNuevo();
    accion.value = 'actualizar';
    idGasto.value = boton.dataset.id;
    monto.value = boton.dataset.monto;
    fecha.value = boton.dataset.fecha;
    categoria.value = boton.dataset.categoria;
    descripcion.value = boton.dataset.descripcion;
    titulo.textContent = 'Editar egreso';
    btnGuardar.textContent = 'Guardar cambios';
    btnCancelar.classList.remove('d-none');
    monto.focus();
  });
});

btnCancelar.addEventListener('click', modoNuevo);

// Botones "Eliminar": ponen el id en el modal y lo abren
const botonesEliminar = document.querySelectorAll('.btn-eliminar');
botonesEliminar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    document.getElementById('idEliminar').value = boton.dataset.id;
    document.getElementById('textoEliminar').textContent = '¿Seguro que deseas eliminar el egreso de $' + boton.dataset.monto + '? Esta acción no se puede deshacer.';
    modalEliminar.show();
  });
});
