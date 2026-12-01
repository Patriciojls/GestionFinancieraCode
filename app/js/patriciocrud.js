// patriciocrud.js — validación y modales del CRUD de Testimonios (patriciocrud.php)
const form = document.getElementById('formTestimonio');
const comentario = document.getElementById('comentario');
const calificacion = document.getElementById('calificacion');
const accion = document.getElementById('accion');
const idTestimonio = document.getElementById('id_testimonio');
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
  quitarError(comentario);
  quitarError(calificacion);

  if (comentario.value.trim() === '') {
    mostrarError(comentario, 'El testimonio es obligatorio.');
    primerError = comentario;
  } else if (comentario.value.trim().length < 10) {
    mostrarError(comentario, 'El testimonio debe tener al menos 10 caracteres.');
    primerError = comentario;
  }

  if (calificacion.value === '') {
    mostrarError(calificacion, 'Selecciona una calificación.');
    if (primerError === null) primerError = calificacion;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Dejar el formulario en modo "Nuevo testimonio"
function modoNuevo() {
  form.reset();
  accion.value = 'crear';
  idTestimonio.value = '';
  titulo.textContent = 'Nuevo testimonio';
  btnGuardar.textContent = 'Publicar testimonio';
  btnCancelar.classList.add('d-none');
  quitarError(comentario);
  quitarError(calificacion);
}

// Al enviar: primero validar, luego pedir confirmación
form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validar()) {
    if (accion.value === 'crear') {
      document.getElementById('modalGuardarTitulo').textContent = 'Publicar testimonio';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas publicar este testimonio?';
    } else {
      document.getElementById('modalGuardarTitulo').textContent = 'Guardar cambios';
      document.getElementById('modalGuardarTexto').textContent = '¿Deseas guardar los cambios de este testimonio?';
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
    idTestimonio.value = boton.dataset.id;
    comentario.value = boton.dataset.comentario;
    calificacion.value = boton.dataset.calificacion;
    titulo.textContent = 'Editar testimonio';
    btnGuardar.textContent = 'Guardar cambios';
    btnCancelar.classList.remove('d-none');
    comentario.focus();
  });
});

btnCancelar.addEventListener('click', modoNuevo);

// Botones "Eliminar": ponen el id en el modal y lo abren
const botonesEliminar = document.querySelectorAll('.btn-eliminar');
botonesEliminar.forEach(function (boton) {
  boton.addEventListener('click', function () {
    document.getElementById('idEliminar').value = boton.dataset.id;
    modalEliminar.show();
  });
});
