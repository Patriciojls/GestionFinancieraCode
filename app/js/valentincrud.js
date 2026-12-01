// valentincrud.js — validación y modales de Suscripción (valentincrud.php)
const form = document.getElementById('formSuscripcion');
const plan = document.getElementById('id_membresia');
const metodo = document.getElementById('metodo_pago');
const btnCancelarPlan = document.getElementById('btnCancelarPlan');

const modalGuardar = new bootstrap.Modal(document.getElementById('modalGuardar'));
const modalCancelar = new bootstrap.Modal(document.getElementById('modalCancelar'));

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
  quitarError(plan);
  quitarError(metodo);

  if (plan.value === '') {
    mostrarError(plan, 'Selecciona un plan.');
    primerError = plan;
  }

  if (metodo.value === '') {
    mostrarError(metodo, 'Selecciona un método de pago.');
    if (primerError === null) primerError = metodo;
  }

  if (primerError !== null) {
    primerError.focus();
    return false;
  }
  return true;
}

// Al enviar: primero validar, luego pedir confirmación
form.addEventListener('submit', function (e) {
  e.preventDefault();
  if (validar()) {
    const nombrePlan = plan.options[plan.selectedIndex].text;
    document.getElementById('modalGuardarTexto').textContent = '¿Deseas contratar "' + nombrePlan + '" pagando con ' + metodo.value + '?';
    modalGuardar.show();
  }
});

// Si confirma en el modal, se envía al servidor
document.getElementById('btnConfirmarGuardar').addEventListener('click', function () {
  form.submit();
});

// El botón "Cancelar suscripción" solo existe si hay un plan activo
if (btnCancelarPlan !== null) {
  btnCancelarPlan.addEventListener('click', function () {
    modalCancelar.show();
  });
}
