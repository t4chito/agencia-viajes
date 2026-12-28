<?php
// Página de inicio: resumen de la base de datos AGENCIA
require_once __DIR__ . "/includes/plantilla.php";

$resumen = conexion()->query(
    "SELECT
        (SELECT COUNT(*) FROM VUELO)                                   AS vuelos,
        (SELECT COALESCE(SUM(plazas_disponibles), 0) FROM VUELO)       AS plazas,
        (SELECT COUNT(*) FROM HOTEL)                                   AS hoteles,
        (SELECT COALESCE(SUM(habitaciones_disponibles), 0) FROM HOTEL) AS habitaciones,
        (SELECT COUNT(*) FROM RESERVA)                                 AS reservas"
)->fetch();

mostrarEncabezado("Inicio", "Gestión de vuelos, hoteles y reservas", "index.php");
?>
<section class="resumen">
  <a class="tile" href="vuelos.php">
    <span class="tile-valor"><?= e($resumen["vuelos"]) ?></span>
    <span class="tile-texto">vuelos · <?= e($resumen["plazas"]) ?> plazas libres</span>
  </a>
  <a class="tile" href="hoteles.php">
    <span class="tile-valor"><?= e($resumen["hoteles"]) ?></span>
    <span class="tile-texto">hoteles · <?= e($resumen["habitaciones"]) ?> habitaciones libres</span>
  </a>
  <a class="tile" href="reservas.php">
    <span class="tile-valor"><?= e($resumen["reservas"]) ?></span>
    <span class="tile-texto">reservas registradas</span>
  </a>
  <a class="tile" href="consultas.php">
    <span class="tile-valor">SQL</span>
    <span class="tile-texto">disponibilidad y hoteles más reservados</span>
  </a>
</section>
<p class="estado-conexion">Conexión con MySQL establecida correctamente mediante PDO.</p>
<?php
mostrarPie();
