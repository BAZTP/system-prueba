<?php
$id = (int)($_GET['id'] ?? 0);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Seleccionar asientos</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{ background:#0b1220; }
    .card{ background: rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.08); }
    .seat{
      width: 38px; height: 38px; border-radius: 10px;
      display:flex; align-items:center; justify-content:center;
      cursor:pointer; user-select:none;
      border:1px solid rgba(255,255,255,.2);
      background: rgba(255,255,255,.05);
      font-size: 12px;
    }
    .seat.selected{ outline:2px solid #0d6efd; }
    .seat.occupied{ opacity:.35; cursor:not-allowed; }
    .seat.disabled{ opacity:.25; cursor:not-allowed; }
    .grid{ display:grid; gap:8px; }
    .screen{
      height:10px; border-radius:999px;
      background: rgba(255,255,255,.18);
      margin: 6px 0 16px;
    }
  </style>
</head>
<body class="text-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="h4 mb-0">🪑 Selección de asientos</h1>
      <div class="text-secondary small" id="meta">Cargando…</div>
    </div>
    <a class="btn btn-outline-light" href="index.php">← Volver</a>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-8">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <div class="screen"></div>
          <div id="seatWrap"></div>
          <div class="text-secondary small mt-2">Tip: máximo 8 asientos.</div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-4">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-2">Resumen</h2>
          <div class="text-secondary small mb-2" id="sumLine">—</div>
          <div class="mb-2"><b>Asientos:</b> <span id="selSeats">—</span></div>
          <div class="mb-3"><b>Total:</b> <span id="total">$0.00</span></div>

          <button class="btn btn-primary w-100" id="btnCheckout" type="button" disabled>Continuar</button>

          <div class="text-secondary small mt-3">
            Estados: <span class="badge text-bg-secondary">Libre</span>
            <span class="badge text-bg-primary">Seleccionado</span>
            <span class="badge text-bg-dark">Ocupado</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/app.js"></script>
<script>
  const SHOW_ID = <?= (int)$id ?>;
  let BASE = 0;
  let selected = new Map(); // seat_id -> label

  async function loadShow(){
    const data = await apiGet(`../api/show_get.php?id=${SHOW_ID}`);
    if(!data.ok) return alert(data.error||"Error");
    const s = data.show;
    BASE = Number(s.base_price_cents||0);

    document.querySelector("#meta").textContent =
      `${s.movie_title} · ${s.room_name} · ${s.show_time} · ${money(BASE)}`;

    document.querySelector("#sumLine").textContent = `Precio por asiento: ${money(BASE)}`;
  }

  async function loadSeats(){
    const data = await apiGet(`../api/seats_map.php?show_id=${SHOW_ID}`);
    if(!data.ok) return alert(data.error||"Error");

    const seats = data.seats || [];
    const occ = new Set((data.occupied||[]).map(Number));

    // calcular filas/cols
    const maxR = Math.max(...seats.map(s=>Number(s.seat_row)));
    const maxC = Math.max(...seats.map(s=>Number(s.seat_col)));

    const wrap = document.querySelector("#seatWrap");
    wrap.innerHTML = `<div class="grid" style="grid-template-columns: repeat(${maxC}, 38px);"></div>`;
    const grid = wrap.firstElementChild;

    seats.forEach(se=>{
      const seatId = Number(se.id);
      const label = se.seat_label;
      const disabled = Number(se.is_disabled)===1;
      const occupied = occ.has(seatId);

      const div = document.createElement("div");
      div.className = "seat";
      if(disabled) div.classList.add("disabled");
      if(occupied) div.classList.add("occupied");
      div.textContent = label;
      div.title = label;

      div.addEventListener("click", ()=>{
        if(disabled || occupied) return;
        if(selected.has(seatId)){
          selected.delete(seatId);
          div.classList.remove("selected");
        }else{
          if(selected.size >= 8) return alert("Máximo 8 asientos.");
          selected.set(seatId, label);
          div.classList.add("selected");
        }
        updateSummary();
      });

      grid.appendChild(div);
    });

    updateSummary();
  }

  function updateSummary(){
    const labels = Array.from(selected.values()).sort();
    document.querySelector("#selSeats").textContent = labels.length ? labels.join(", ") : "—";

    const total = BASE * selected.size;
    document.querySelector("#total").textContent = money(total);

    const btn = document.querySelector("#btnCheckout");
    btn.disabled = selected.size===0;
  }

  document.querySelector("#btnCheckout").addEventListener("click", ()=>{
    const ids = Array.from(selected.keys()).join(",");
    const url = `checkout.php?show_id=${SHOW_ID}&seat_ids=${encodeURIComponent(ids)}`;
    location.href = url;
  });

  window.addEventListener("load", async ()=>{
    await loadShow();
    await loadSeats();
  });
</script>
</body>
</html>
