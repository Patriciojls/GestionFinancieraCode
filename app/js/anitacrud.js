let metas = [
  {id:1, nombre:"Comprar Laptop Nueva", objetivo:1200.00, ahorrado:600.00, fecha:"2026-12-15"},
  {id:2, nombre:"Viaje de Vacaciones", objetivo:3000.00, ahorrado:2250.00, fecha:"2026-08-30"},
];
let nextId = 3, idEliminar = null;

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

function formatearFecha(iso){
  const [y,m,d] = iso.split("-");
  return `${d}/${m}/${y}`;
}

function render(){
  const lista = document.getElementById("listaMetas");
  lista.innerHTML = "";
  metas.forEach(m=>{
    const pct = Math.min(100, Math.round((m.ahorrado / m.objetivo) * 100));
    lista.innerHTML += `
      <div class="meta-item">
        <div class="meta-info-top">
          <div class="meta-info">
            <h4>${m.nombre}</h4>
            <p><span class="monto-meta">$${m.ahorrado.toFixed(2)}</span> de $${m.objetivo.toFixed(2)}</p>
            <small>Fecha límite: ${formatearFecha(m.fecha)}</small>
          </div>
          <div class="meta-acciones">
            <button class="btn-icono" onclick="editar(${m.id})" title="Editar"><i class="fas fa-pen"></i></button>
            <button class="btn-icono eliminar" onclick="pedirEliminar(${m.id})" title="Eliminar"><i class="fas fa-trash"></i></button>
          </div>
        </div>
        <div class="progreso-track">
          <div class="progreso-fill" style="width:${pct}%;">${pct}%</div>
        </div>
      </div>`;
  });

  const sel = document.getElementById("u_meta");
  sel.innerHTML = metas.map(m=>`<option value="${m.id}">${m.nombre}</option>`).join("");
}

document.getElementById("formCrear").addEventListener("submit", e=>{
  e.preventDefault();
  metas.push({
    id: nextId++,
    nombre: document.getElementById("c_nombre").value,
    objetivo: parseFloat(document.getElementById("c_monto").value),
    ahorrado: 0,
    fecha: document.getElementById("c_fecha").value,
  });
  render();
  e.target.reset();
  irATab("leer");
  alert("✓ Simulación: meta guardada con éxito.");
});

function cargarEditar(id){
  const m = metas.find(x=>x.id==id);
  document.getElementById("u_meta").value = m.id;
  document.getElementById("u_nombre").value = m.nombre;
  document.getElementById("u_monto").value = m.objetivo;
  document.getElementById("u_fecha").value = m.fecha;
}

document.getElementById("u_meta").addEventListener("change", e=>{
  cargarEditar(e.target.value);
});

document.getElementById("formEditar").addEventListener("submit", e=>{
  e.preventDefault();
  const id = document.getElementById("u_meta").value;
  const m = metas.find(x=>x.id==id);
  m.nombre = document.getElementById("u_nombre").value;
  m.objetivo = parseFloat(document.getElementById("u_monto").value);
  m.fecha = document.getElementById("u_fecha").value;
  render();
  irATab("leer");
  alert("✓ Simulación: meta actualizada correctamente.");
});

document.getElementById("btnCancelarEditar").addEventListener("click", ()=>{
  irATab("leer");
});

function editar(id){
  irATab("editar");
  cargarEditar(id);
}

function pedirEliminar(id){
  idEliminar = id;
  document.getElementById("modalNombre").textContent = metas.find(m=>m.id==id).nombre;
  document.getElementById("modalEliminar").classList.add("show");
}

document.getElementById("btnCancelarEliminar").addEventListener("click", ()=>{
  document.getElementById("modalEliminar").classList.remove("show");
});

document.getElementById("btnConfirmar").addEventListener("click", ()=>{
  metas = metas.filter(m=>m.id!==idEliminar);
  render();
  document.getElementById("modalEliminar").classList.remove("show");
});

render();
