let deudas = [
  {id:1, nombre:"Tarjeta BBVA", monto:18500, tasa:32.5, pago:1200},
  {id:2, nombre:"Crédito auto", monto:145000, tasa:11.2, pago:4300},
];
let nextId = 3, idEliminar = null;

// ----- Tabs -----
document.querySelectorAll(".tab-btn").forEach(btn=>{
  btn.addEventListener("click", ()=>{
    document.querySelectorAll(".tab-btn").forEach(b=>b.classList.remove("active"));
    document.querySelectorAll(".tab-content").forEach(c=>c.classList.remove("active"));
    btn.classList.add("active");
    document.getElementById("tab-"+btn.dataset.tab).classList.add("active");
  });
});

function irATab(nombre){
  document.querySelector(`.tab-btn[data-tab="${nombre}"]`).click();
}

function calcularMeses(monto, tasa, pago){
  const r = (tasa/100)/12;
  if(monto<=0) return "liquidada";
  if(pago<=0 || pago<=monto*r) return null;
  if(r===0) return Math.ceil(monto/pago);
  return Math.ceil(-Math.log(1-(r*monto)/pago)/Math.log(1+r));
}

function render(){
  const lista = document.getElementById("listaDeudas");
  lista.innerHTML = "";
  deudas.forEach(d=>{
    const meses = calcularMeses(d.monto, d.tasa, d.pago);
    const liquidada = meses === "liquidada";
    const estadoTexto = liquidada ? "Liquidada" : (meses===null ? "Sin liquidar" : meses+" meses restantes");

    lista.innerHTML += `
      <div class="deuda-item">
        <div class="deuda-info">
          <h4><span class="monto-deuda">$${d.monto.toFixed(2)}</span></h4>
          <div class="estado-badge ${liquidada ? 'liquidada' : ''}">
            <i class="fas fa-${liquidada ? 'check-circle' : 'clock'}"></i> ${estadoTexto}
          </div>
          <p>${d.nombre} — Tasa: ${d.tasa}% anual · Pago mensual: $${d.pago.toFixed(2)}</p>
          <small>ID: ${d.id}</small>
        </div>
        <div class="deuda-acciones">
          <button class="btn-icono" onclick="editar(${d.id})" title="Registrar pago"><i class="fas fa-pen"></i></button>
          <button class="btn-icono eliminar" onclick="pedirEliminar(${d.id})" title="Eliminar"><i class="fas fa-trash"></i></button>
        </div>
      </div>`;
  });

  const sel = document.getElementById("u_deuda");
  sel.innerHTML = deudas.map(d=>`<option value="${d.id}">${d.nombre}</option>`).join("");
}

document.getElementById("formCrear").addEventListener("submit", e=>{
  e.preventDefault();
  deudas.push({
    id: nextId++,
    nombre: document.getElementById("c_nombre").value,
    monto: parseFloat(document.getElementById("c_monto").value),
    tasa: parseFloat(document.getElementById("c_tasa").value),
    pago: parseFloat(document.getElementById("c_pago").value),
  });
  render();
  e.target.reset();
  irATab("leer");
});

document.getElementById("formPago").addEventListener("submit", e=>{
  e.preventDefault();
  const d = deudas.find(x=>x.id==document.getElementById("u_deuda").value);
  const abono = parseFloat(document.getElementById("u_abono").value);
  d.monto = Math.max(0, d.monto - abono);
  render();
  e.target.reset();
  alert("Pago registrado. Nuevo saldo: $" + d.monto.toFixed(2));
});

function editar(id){
  irATab("pago");
  document.getElementById("u_deuda").value = id;
}

function pedirEliminar(id){
  idEliminar = id;
  document.getElementById("modalNombre").textContent = deudas.find(d=>d.id==id).nombre;
  document.getElementById("modalEliminar").classList.add("show");
}

document.getElementById("btnCancelarEliminar").addEventListener("click", ()=>{
  document.getElementById("modalEliminar").classList.remove("show");
});

document.getElementById("btnConfirmar").addEventListener("click", ()=>{
  deudas = deudas.filter(d=>d.id!==idEliminar);
  render();
  document.getElementById("modalEliminar").classList.remove("show");
});

render();
