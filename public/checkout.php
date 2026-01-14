<?php
$show_id = (int)($_GET['show_id'] ?? 0);
$seat_ids = $_GET['seat_ids'] ?? '';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Checkout</title>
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
      <h1 class="h4 mb-0">💳 Checkout</h1>
      <div class="text-secondary small" id="meta">Cargando…</div>
    </div>
    <a class="btn btn-outline-light" href="show.php?id=<?= (int)$show_id ?>">← Volver</a>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-6">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-2">Datos del comprador</h2>

          <form id="formOrder" class="row g-2">
            <input type="hidden" name="show_id" value="<?= (int)$show_id ?>">
            <input type="hidden" name="seat_ids" value="<?= htmlspecialchars($seat_ids, ENT_QUOTES, 'UTF-8') ?>">

            <div class="col-12">
              <label class="form-label">Nombre</label>
              <input class="form-control" name="customer_name" maxlength="120" placeholder="Opcional">
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input class="form-control" name="customer_email" maxlength="120" placeholder="Opcional">
            </div>

            <div class="col-12 d-grid mt-2">
              <button class="btn btn-primary">Crear orden</button>
            </div>

            <div class="text-secondary small mt-2" id="msg"></div>
          </form>

          <div id="payBox" style="display:none;" class="mt-3">
            <div class="alert alert-secondary">
              <div><b>Orden:</b> <span id="orderCode">—</span></div>
              <div><b>Total:</b> <span id="orderTotal">—</span></div>
              <div class="text-secondary small">Pago simulado: al pagar cambia estado a <b>paid</b>.</div>
            </div>
            <button class="btn btn-success w-100" id="btnPay" type="button">Pagar ahora</button>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-2">Resumen</h2>
          <div class="text-secondary small" id="sum">Asientos: <?= htmlspecialchars($seat_ids, ENT_QUOTES, 'UTF-8') ?></div>
          <div class="mt-2"><b>Nota:</b> Si un asiento ya fue tomado, te avisará al crear orden.</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/app.js"></script>
<script>
  const SHOW_ID = <?= (int)$show_id ?>;
  let orderCode = "";

  async function loadMeta(){
    const data = await apiGet(`../api/show_get.php?id=${SHOW_ID}`);
    if(!data.ok) return;
    const s = data.show;
    document.querySelector("#meta").textContent = `${s.movie_title} · ${s.room_name} · ${s.show_time}`;
  }

  document.querySelector("#formOrder").addEventListener("submit", async (e)=>{
    e.preventDefault();
    const fd = new FormData(e.target);

    const data = await apiPost("../api/order_create.php", fd);
    const msg = document.querySelector("#msg");
    if(!data.ok){
      msg.textContent = data.error || "Error";
      return;
    }
    orderCode = data.order_code;
    msg.textContent = "Orden creada ✅";

    document.querySelector("#payBox").style.display = "block";
    document.querySelector("#orderCode").textContent = orderCode;
    document.querySelector("#orderTotal").textContent = money(data.total_cents);
  });

  document.querySelector("#btnPay").addEventListener("click", async ()=>{
    const fd = new FormData();
    fd.append("order_code", orderCode);

    const data = await apiPost("../api/order_pay.php", fd);
    if(!data.ok) return alert(data.error || "Error");

    location.href = `ticket.php?order_code=${encodeURIComponent(orderCode)}`;
  });

  window.addEventListener("load", loadMeta);
</script>
</body>
</html>
