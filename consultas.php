<?php
// Consultas avanzadas: disponibilidad según preferencias y hoteles con más reservas (Actividad 3)
require_once __DIR__ . "/includes/plantilla.php";

$bd = conexion();

// ---------- Consulta 1: disponibilidad de vuelo + hotel según las preferencias del usuario ----------
$filtro = [
    "destino" => trim((string) ($_GET["destino"] ?? "")),
    "desde" => (string) ($_GET["desde"] ?? date("Y-m-d")),
    "hasta" => (string) ($_GET["hasta"] ?? date("Y-m-d", strtotime("+6 months"))),
    "personas" => (string) ($_GET["personas"] ?? "2"),
    "noches" => (string) ($_GET["noches"] ?? "5"),
    "presupuesto" => (string) ($_GET["presupuesto"] ?? ""),
];
$erroresFiltro = [];

if (mb_strlen($filtro["destino"]) > 80) {
    $erroresFiltro["destino"] = "El destino no puede superar 80 caracteres.";
}
if (!fechaValida($filtro["desde"])) {
    $erroresFiltro["desde"] = "Fecha inicial no válida.";
}
if (!fechaValida($filtro["hasta"])) {
    $erroresFiltro["hasta"] = "Fecha final no válida.";
} elseif (!isset($erroresFiltro["desde"]) && $filtro["hasta"] < $filtro["desde"]) {
    $erroresFiltro["hasta"] = "La fecha final debe ser igual o posterior a la inicial.";
}
$personas = enteroEnRango($filtro["personas"], 1, 9);
if ($personas === null) {
    $erroresFiltro["personas"] = "Entre 1 y 9 personas.";
}
$noches = enteroEnRango($filtro["noches"], 1, 30);
if ($noches === null) {
    $erroresFiltro["noches"] = "Entre 1 y 30 noches.";
}
$presupuesto = $filtro["presupuesto"] === "" ? null : enteroEnRango($filtro["presupuesto"], 1000, 100000000);
if ($filtro["presupuesto"] !== "" && $presupuesto === null) {
    $erroresFiltro["presupuesto"] = "Ingresa un presupuesto entre $1.000 y $100.000.000.";
}

$opciones = [];
if (!$erroresFiltro) {
    // JOIN entre VUELO y HOTEL: se combina cada vuelo con los hoteles ubicados en su ciudad de destino
    $sqlDisponibilidad = "
        SELECT v.id_vuelo, v.origen, v.destino, v.fecha, v.plazas_disponibles, v.precio,
               h.id_hotel, h.nombre, h.habitaciones_disponibles, h.tarifa_noche,
               (v.precio * :personas_costo + h.tarifa_noche * :noches_costo) AS costo_total
        FROM VUELO v
        INNER JOIN HOTEL h ON h.ubicacion = v.destino
        WHERE v.fecha BETWEEN :desde AND :hasta
          AND v.plazas_disponibles >= :personas_cupo
          AND h.habitaciones_disponibles > 0
          AND v.destino LIKE :destino
          AND (:sin_tope = 1 OR (v.precio * :personas_tope + h.tarifa_noche * :noches_tope) <= :presupuesto)
        ORDER BY costo_total ASC, v.fecha ASC";

    $consulta = $bd->prepare($sqlDisponibilidad);
    $consulta->execute([
        ":personas_costo" => $personas,
        ":noches_costo" => $noches,
        ":desde" => $filtro["desde"],
        ":hasta" => $filtro["hasta"],
        ":personas_cupo" => $personas,
        ":destino" => "%" . $filtro["destino"] . "%",
        ":sin_tope" => $presupuesto === null ? 1 : 0,
        ":personas_tope" => $personas,
        ":noches_tope" => $noches,
        ":presupuesto" => $presupuesto ?? 0,
    ]);
    $opciones = $consulta->fetchAll();
}

// ---------- Consulta 2: número de reservas por hotel, solo hoteles con más de N reservas ----------
$minimo = enteroEnRango((string) ($_GET["minimo"] ?? "2"), 0, 1000) ?? 2;

$sqlRanking = "
    SELECT h.id_hotel, h.nombre, h.ubicacion,
           COUNT(r.id_reserva)      AS total_reservas,
           MIN(r.fecha_reserva)     AS primera_reserva,
           MAX(r.fecha_reserva)     AS ultima_reserva,
           h.habitaciones_disponibles
    FROM HOTEL h
    INNER JOIN RESERVA r ON r.id_hotel = h.id_hotel
    GROUP BY h.id_hotel, h.nombre, h.ubicacion, h.habitaciones_disponibles
    HAVING COUNT(r.id_reserva) > :minimo
    ORDER BY total_reservas DESC, h.nombre ASC";

$consulta = $bd->prepare($sqlRanking);
$consulta->bindValue(":minimo", $minimo, PDO::PARAM_INT);
$consulta->execute();
$ranking = $consulta->fetchAll();

$destinos = $bd->query("SELECT DISTINCT destino FROM VUELO ORDER BY destino")->fetchAll(PDO::FETCH_COLUMN);

mostrarEncabezado("Consultas", "Disponibilidad de servicios y estadísticas de reservas", "consultas.php");
?>
<section class="bloque">
  <h2>1. Disponibilidad de vuelo + hotel según tus preferencias</h2>
  <form class="filtros" id="form-disponibilidad" action="consultas.php" method="get" novalidate>
    <div>
      <label for="destino">Destino</label>
      <input type="text" id="destino" name="destino" list="lista-destinos" maxlength="80" placeholder="Todos"
             value="<?= e($filtro["destino"]) ?>"<?= claseError($erroresFiltro, "destino") ?>>
      <datalist id="lista-destinos">
        <?php foreach ($destinos as $destino): ?>
          <option value="<?= e($destino) ?>">
        <?php endforeach; ?>
      </datalist>
      <?= mensajeError($erroresFiltro, "destino") ?>
    </div>
    <div>
      <label for="desde">Viajar desde</label>
      <input type="date" id="desde" name="desde" required data-tipo="fecha"
             value="<?= e($filtro["desde"]) ?>"<?= claseError($erroresFiltro, "desde") ?>>
      <?= mensajeError($erroresFiltro, "desde") ?>
    </div>
    <div>
      <label for="hasta">Hasta</label>
      <input type="date" id="hasta" name="hasta" required data-tipo="fecha" data-no-antes-de="desde"
             value="<?= e($filtro["hasta"]) ?>"<?= claseError($erroresFiltro, "hasta") ?>>
      <?= mensajeError($erroresFiltro, "hasta") ?>
    </div>
    <div>
      <label for="personas">Personas</label>
      <input type="number" id="personas" name="personas" required min="1" max="9" step="1" data-tipo="entero"
             value="<?= e($filtro["personas"]) ?>"<?= claseError($erroresFiltro, "personas") ?>>
      <?= mensajeError($erroresFiltro, "personas") ?>
    </div>
    <div>
      <label for="noches">Noches</label>
      <input type="number" id="noches" name="noches" required min="1" max="30" step="1" data-tipo="entero"
             value="<?= e($filtro["noches"]) ?>"<?= claseError($erroresFiltro, "noches") ?>>
      <?= mensajeError($erroresFiltro, "noches") ?>
    </div>
    <div>
      <label for="presupuesto">Presupuesto máx. (CLP)</label>
      <input type="number" id="presupuesto" name="presupuesto" min="1000" max="100000000" step="1" placeholder="Sin límite"
             data-tipo="entero" value="<?= e($filtro["presupuesto"]) ?>"<?= claseError($erroresFiltro, "presupuesto") ?>>
      <?= mensajeError($erroresFiltro, "presupuesto") ?>
    </div>
    <input type="hidden" name="minimo" value="<?= e($minimo) ?>">
    <button type="submit">Buscar disponibilidad</button>
  </form>

  <?php if ($erroresFiltro): ?>
    <p class="vacio">Corrige los filtros marcados para ver resultados.</p>
  <?php elseif (!$opciones): ?>
    <p class="vacio">No hay combinaciones de vuelo y hotel disponibles con esas preferencias.</p>
  <?php else: ?>
    <p class="contador"><?= count($opciones) ?> opciones encontradas · costo total = vuelo × <?= e($personas) ?> personas + hotel × <?= e($noches) ?> noches</p>
    <div id="results-container">
      <?php foreach ($opciones as $opcion): ?>
        <article class="card">
          <span class="card-type"><?= e(fechaChilena($opcion["fecha"])) ?></span>
          <h3><?= e($opcion["origen"]) ?> → <?= e($opcion["destino"]) ?></h3>
          <p>Vuelo #<?= e($opcion["id_vuelo"]) ?> · <?= e(pesos($opcion["precio"])) ?> c/u · <?= e($opcion["plazas_disponibles"]) ?> plazas</p>
          <p>Hotel #<?= e($opcion["id_hotel"]) ?>: <strong><?= e($opcion["nombre"]) ?></strong></p>
          <p><?= e(pesos($opcion["tarifa_noche"])) ?>/noche · <?= e($opcion["habitaciones_disponibles"]) ?> hab. libres</p>
          <p class="card-price"><?= e(pesos($opcion["costo_total"])) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="bloque">
  <h2>2. Hoteles con más de <?= e($minimo) ?> reservas</h2>
  <form class="filtros" action="consultas.php" method="get">
    <?php foreach (["destino", "desde", "hasta", "personas", "noches", "presupuesto"] as $campo): ?>
      <input type="hidden" name="<?= e($campo) ?>" value="<?= e($filtro[$campo]) ?>">
    <?php endforeach; ?>
    <div>
      <label for="minimo">Mostrar hoteles con más de</label>
      <input type="number" id="minimo" name="minimo" min="0" max="1000" step="1" value="<?= e($minimo) ?>">
    </div>
    <button type="submit">Calcular</button>
  </form>

  <details>
    <summary>Ver consulta SQL</summary>
    <pre class="sql"><?= e(trim(preg_replace("/^ {4}/m", "", $sqlRanking))) ?></pre>
  </details>

  <?php if (!$ranking): ?>
    <p class="vacio">Ningún hotel tiene más de <?= e($minimo) ?> reservas.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr><th>id_hotel</th><th>nombre</th><th>ubicacion</th><th>total_reservas</th><th>primera reserva</th><th>última reserva</th><th>habitaciones libres</th></tr>
      </thead>
      <tbody>
        <?php foreach ($ranking as $fila): ?>
          <tr>
            <td><?= e($fila["id_hotel"]) ?></td>
            <td><?= e($fila["nombre"]) ?></td>
            <td><?= e($fila["ubicacion"]) ?></td>
            <td class="num"><strong><?= e($fila["total_reservas"]) ?></strong></td>
            <td><?= e(fechaChilena($fila["primera_reserva"])) ?></td>
            <td><?= e(fechaChilena($fila["ultima_reserva"])) ?></td>
            <td class="num"><?= e($fila["habitaciones_disponibles"]) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>
<?php
mostrarPie();
