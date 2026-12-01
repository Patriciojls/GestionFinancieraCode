// anitacrud.js — validación y modales del CRUD de Metas (anitacrud.php)
const form = document.getElementById('formMeta');
const nombre = document.getElementById('nombre');
const objetivo = document.getElementById('monto_objetivo');
const ahorrado = document.getElementById('monto_actual_ahorrado');
const grupoAhorrado = document.getElementById('grupoAhorrado');
const fecha = document.getElementById('fecha_limite');
const accion = document.getElementById('accion');
const idMeta = document.getElementById('id_meta');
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
  quitarError(nombre);
  quitarError(objetivo);
  quitarError(ahorrado);
  quitarError(fecha);

  if (nombre.value.trim() === '') {
    mostrarError(nombre, 'El nombre de la meta es obligatorio.');
    primerError = nombre;
  } else if (nombre.value.trim().length < 3) {
    mostrarError(nombre, 'El nombre debe tener al menos 3 caracteres.');
    primerError = nombre;
  }

  const patronDinero = /^[0-9]+(\.[0-9]{1,2})?$/;

  if (objetivo.value.trim() === '') {
    mostrarError(objetivo, 'El monto objetivo es obligatorio.');
    if (primerError === null) primerError = objetivo;
  } else if (!patronDinero.test(objetivo.value.trim()) || Number(objetivo.value) <= 0) {
    mostrarError(objetivo, 'Escribe un monto mayor a 0 (máximo 2 decimales).');
    if (primerError === null) primerError = objetivo;
  }

  // El monto ahorrado solo se revisa al editar
  if (accion.value === 'actualizar') {
    if (ahorrado.value.trim() === '') {
      mostrarError(ahorrado, 'El monto ahorrado es obligatorio (puede ser 0).');
      if (primerError === null) primerError = ahorrado;
    } else if (!patronDinero.test(ahorrado.value.trim())) {
      mostrarError(ahorrado, 'Escribe un monto de 0 o más (máximo 2 decimales).');
      if (primerError === null) primerError = ahorrado;
    } else if (Number(ahorrado.value) > Number(objetivo.value)) {
      mostrarError(ahorrado, 'Lo ahorrado no puede ser mayor al monto objetivo.');
      if (primerError === null) primerError = ahorrado;
    }
  }

  if (fecha.value === '') {
    mostrarError(fecha, 'La fecha límite es obligatoria.');
    if (primerError === null) primerError = fecha;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Dejar el formulario en modo "Nueva meta"
function modoNuevo() {
  form.reset();
  accion.value = 'crear';
  idMeta.value = '';
  titulo.textContent = 'Nueva meta';
  btnGuardar.textContent = 'Guardar meta';
  btnCancelar.classList.add('d-none');
  grupoAhorrado.classList.add('d-none');
  quitarError(nombre);
  quitarError(objetivo);
  quitarError(ahorrado);
  quitarError(fecha);
}

// Al enviar: primero validar, luego pedir confirmación
form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validar()) {
    if (accion.value === 'crear') {
      document.getElementById('modalGuardarTitulo').textContent = 'Guardar meta';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas guardar la meta "' + nombre.value.trim() + '"?';
    } else {
      document.getElementById('modalGuardarTitulo').textContent = 'Guardar cambios';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas guardar los cambios de la meta "' + nombre.value.trim() + '"?';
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
    idMeta.value = boton.dataset.id;
    nombre.value = boton.dataset.nombre;
    objetivo.value = boton.dataset.objetivo;
    ahorrado.value = boton.dataset.ahorrado;
    fecha.value = boton.dataset.fecha;
    titulo.textContent = 'Editar meta';
    btnGuardar.textContent = 'Guardar cambios';
    btnCancelar.classList.remove('d-none');
    grupoAhorrado.classList.remove('d-none');
    nombre.focus();
  });
});

btnCancelar.addEventListener('click', modoNuevo);

// Botones "Eliminar": ponen el id en el modal y lo abren
const botonesEliminar = document.querySelectorAll('.btn-eliminar');
botonesEliminar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    document.getElementById('idEliminar').value = boton.dataset.id;
    document.getElementById('textoEliminar').textContent = '¿Seguro que deseas eliminar la meta "' + boton.dataset.nombre + '"? Esta acción no se puede deshacer.';
    modalEliminar.show();
  });
});
