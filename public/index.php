<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Cine - Cartelera</title>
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
      <h1 class="h3 mb-0">🎬 Cine — Cartelera</h1>
      <div class="text-secondary small">Elige una función y selecciona asientos</div>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-12 col-lg-4">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <h2 class="h5 mb-2">Películas</h2>
          <div id="movies"></div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="card rounded-4 shadow-sm">
        <div class="card-body">
          <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
            <h2 class="h5 mb-0">Funciones</h2>
            <div class="text-secondary small" id="hint">Mostrando próximas funciones</div>
          </div>
          <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>Película</th>
                  <th>Sala</th>
                  <th>Fecha/Hora</th>
                  <th>Precio</th>
                  <th class="text-end">Acción</th>
                </tr>
              </thead>
              <tbody id="shows"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="assets/app.js"></script>
<script>
  let selectedMovie = 0;

  async function loadMovies(){
    const data = await apiGet("../api/movies_list.php");
    const box = document.querySelector("#movies");
    box.innerHTML = "";
    if(!data.ok){ box.textContent = data.error || "Error"; return; }

    const items = data.movies || [];
    items.forEach(m=>{
      box.insertAdjacentHTML("beforeend", `
        <button class="btn btn-outline-light w-100 text-start mb-2"
          onclick="selectMovie(${m.id})">
          <div class="fw-semibold">${esc(m.title)}</div>
          <div class="text-secondary small">${esc(m.rating||"")} · ${esc(m.duration_min)} min</div>
        </button>
      `);
    });
  }

  async function loadShows(){
    const url = selectedMovie ? `../api/shows_list.php?movie_id=${selectedMovie}` : `../api/shows_list.php`;
    const data = await apiGet(url);
    const tb = document.querySelector("#shows");
    tb.innerHTML = "";

    if(!data.ok){
      tb.innerHTML = `<tr><td colspan="5">${esc(data.error||"Error")}</td></tr>`;
      return;
    }

    const rows = data.shows || [];
    rows.forEach(s=>{
      tb.insertAdjacentHTML("beforeend", `
        <tr>
          <td><b>${esc(s.movie_title)}</b></td>
          <td class="text-secondary">${esc(s.room_name)}</td>
          <td>${esc(s.show_time)}</td>
          <td>${money(s.base_price_cents)}</td>
          <td class="text-end">
            <a class="btn btn-sm btn-primary" href="show.php?id=${s.id}">Elegir asientos</a>
          </td>
        </tr>
      `);
    });

    if(rows.length===0){
      tb.innerHTML = `<tr><td colspan="5" class="text-secondary">Sin funciones próximas.</td></tr>`;
    }
  }

  function selectMovie(id){
    selectedMovie = id;
    document.querySelector("#hint").textContent = "Filtrando por película #" + id;
    loadShows();
  }

  window.addEventListener("load", async ()=>{
    await loadMovies();
    await loadShows();
  });
</script>
</body>
</html>
