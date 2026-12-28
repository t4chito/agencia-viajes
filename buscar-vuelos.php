<?php
// Búsqueda de vuelos por origen, destino, fecha y cantidad de pasajeros
require_once __DIR__ . "/includes/plantilla.php";

$bd = conexion();

// Listas para los desplegables, tomadas de los vuelos registrados
$origenes = $bd->query("SELECT DISTINCT origen FROM VUELO ORDER BY origen")->fetchAll(PDO::FETCH_COLUMN);
$destinos = $bd->query("SELECT DISTINCT destino FROM VUELO ORDER BY destino")->fetchAll(PDO::FETCH_COLUMN);

$origen = trim($_GET["origen"] ?? "");
$destino = trim($_GET["destino"] ?? "");
$fecha = $_GET["fecha"] ?? date("Y-m-d");
$pasajeros = (int) ($_GET["pasajeros"] ?? 1);

$error = "";
if (!fechaValida($fecha)) {
    $error = "Ingresa una fecha válida.";
} elseif ($pasajeros < 1 || $pasajeros > 9) {
    $error = "La cantidad de pasajeros debe estar entre 1 y 9.";
} elseif ($origen !== "" && $origen === $destino) {
    $error = "El origen y el destino deben ser distintos.";
}

$vuelos = [];
if ($error === "") {
    // Vuelos desde la fecha elegida que tengan plazas para todos los pasajeros
    $sql = "SELECT id_vuelo, origen, destino, fecha, plazas_disponibles, precio
            FROM VUELO
            WHERE fecha >= :fecha AND plazas_disponibles >= :pasajeros";
    $parametros = [":fecha" => $fecha, ":pasajeros" => $pasajeros];

    if ($origen !== "") {
        $sql .= " AND origen = :origen";
        $parametros[":origen"] = $origen;
    }
    if ($destino !== "") {
        $sql .= " AND destino = :destino";
        $parametros[":destino"] = $destino;
    }
    $sql .= " ORDER BY fecha, precio";

    $consulta = $bd->prepare($sql);
    $consulta->execute($parametros);
    $vuelos = $consulta->fetchAll();
}

mostrarEncabezado("Buscar vuelos", "Encuentra el vuelo para tu próximo viaje", "buscar-vuelos.php");
?>
<section class="bloque">
  <h2>Buscar vuelos</h2>
  <form class="filtros" action="buscar-vuelos.php" method="get">
    <div>
      <label for="origen">Origen</label>
      <select id="origen" name="origen">
        <option value="">Cualquiera</option>
        <?php foreach ($origenes as $opcion): ?>
          <option value="<?= e($opcion) ?>" <?= $opcion === $origen ? "selected" : "" ?>><?= e($opcion) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="destino">Destino</label>
      <select id="destino" name="destino">
        <option value="">Cualquiera</option>
        <?php foreach ($destinos as $opcion): ?>
          <option value="<?= e($opcion) ?>" <?= $opcion === $destino ? "selected" : "" ?>><?= e($opcion) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="fecha">Desde la fecha</label>
      <input type="date" id="fecha" name="fecha" value="<?= e($fecha) ?>">
    </div>
    <div>
      <label for="pasajeros">Pasajeros</label>
      <input type="number" id="pasajeros" name="pasajeros" min="1" max="9" value="<?= e($pasajeros) ?>">
    </div>
    <button type="submit">Buscar</button>
  </form>

  <?php if ($error !== ""): ?>
    <p class="error"><?= e($error) ?></p>
  <?php elseif (!$vuelos): ?>
    <p class="vacio">No encontramos vuelos con esos datos. Prueba con otra fecha o destino.</p>
  <?php else: ?>
    <p class="contador"><?= count($vuelos) ?> <?= count($vuelos) === 1 ? "vuelo encontrado" : "vuelos encontrados" ?></p>
    <div id="results-container">
      <?php foreach ($vuelos as $vuelo): ?>
        <article class="card">
          <span class="card-type"><?= e(fechaChilena($vuelo["fecha"])) ?></span>
          <h3><?= e($vuelo["origen"]) ?> → <?= e($vuelo["destino"]) ?></h3>
          <p><?= e(pesos($vuelo["precio"])) ?> por pasajero</p>
          <p><?= e($vuelo["plazas_disponibles"]) ?> plazas disponibles</p>
          <p class="card-price">Total: <?= e(pesos($vuelo["precio"] * $pasajeros)) ?></p>
          <a class="boton" href="reservas.php">Reservar</a>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php
mostrarPie();
