<?php
$code = $_GET['order_code'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Ticket</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body{ background:#0b1220; }
    .card{ background: rgba(255,255,255,.03); border:1px solid rgba(255,255,255,.08); }
  </style>
</head>
<body class="text-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1 class="h4 mb-0">🎟️ Ticket</h1>
      <div class="text-secondary small">Código: <?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
    <a class="btn btn-outline-light" href="index.php">Volver a cartelera</a>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-7">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body" id="ticketBox">
          Cargando…
        </div>
      </div>
    </div>
    <div class="col-12 col-lg-5">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-2">QR</h2>
          <div id="qrcode"></div>
          <div class="text-secondary small mt-2">
            Puedes escanear para validar (en una fase PRO hacemos “validador”).
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
  const ORDER_CODE = <?= json_encode($code) ?>;

  async function loadTicket(){
    const data = await apiGet(`../api/ticket_get.php?order_code=${encodeURIComponent(ORDER_CODE)}`);
    const box = document.querySelector("#ticketBox");
    if(!data.ok){ box.textContent = data.error || "Error"; return; }

    const t = data.ticket;
    const o = t.order;
    const seats = (t.seats||[]).join(", ");

    box.innerHTML = `
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <div class="h5 mb-1">${esc(o.movie_title)}</div>
          <div class="text-secondary small">${esc(o.room_name)} · ${esc(o.show_time)}</div>
        </div>
        <span class="badge ${o.status==='paid'?'text-bg-success':'text-bg-warning'}">${esc(o.status)}</span>
      </div>
      <hr>
      <div><b>Asientos:</b> ${esc(seats)}</div>
      <div><b>Total:</b> ${money(o.total_cents)}</div>
      <div class="text-secondary small mt-2">Orden: <b>${esc(o.order_code)}</b></div>
      <div class="text-secondary small">Creado: ${esc(o.created_at)}</div>
      <div class="text-secondary small">Pagado: ${esc(o.paid_at || '—')}</div>
    `;

    // QR content
    const qrData = JSON.stringify({ order_code: o.order_code, status: o.status });
    document.querySelector("#qrcode").innerHTML = "";
    new QRCode(document.querySelector("#qrcode"), { text: qrData, width: 180, height: 180 });
  }

  window.addEventListener("load", loadTicket);
</script>
</body>
</html>
