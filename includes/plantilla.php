<?php
// Encabezado y pie comunes a todas las páginas
require_once __DIR__ . "/apoyo.php";

function mostrarEncabezado(string $titulo, string $subtitulo, string $activa): void
{
    $paginas = [
        "index.php" => "Inicio",
        "buscar-vuelos.php" => "Buscar vuelos",
        "vuelos.php" => "Vuelos",
        "hoteles.php" => "Hoteles",
        "reservas.php" => "Reservas",
        "consultas.php" => "Consultas",
    ];
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="styles.css">
<title><?= e($titulo) ?> | Agencia de Viajes</title>
</head>
<body>

<header class="header">
  <h1>Agencia de Viajes</h1>
  <p><?= e($subtitulo) ?></p>
  <nav class="menu">
    <?php foreach ($paginas as $archivo => $texto): ?>
      <a href="<?= e($archivo) ?>"<?= $archivo === $activa ? ' aria-current="page"' : "" ?>><?= e($texto) ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<div id="notifications" aria-live="polite">
  <?php foreach (tomarAvisos() as $aviso): ?>
    <div class="toast toast-<?= e($aviso["tipo"]) ?>" role="status">
      <span><?= e($aviso["texto"]) ?></span>
      <button type="button" class="toast-close" aria-label="Cerrar notificación">×</button>
    </div>
  <?php endforeach; ?>
</div>

<main class="contenido">
    <?php
}

function mostrarPie(): void
{
    ?>
</main>
<footer class="pie">Agencia de Viajes · Proyecto Programación Web II</footer>
<script src="validaciones.js"></script>
</body>
</html>
    <?php
}
