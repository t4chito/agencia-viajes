<?php
// Formulario para registrar hoteles y listado de la tabla HOTEL (Actividad 2)
require_once __DIR__ . "/includes/plantilla.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrfValido()) {
        agregarAviso("La solicitud no es válida. Intenta nuevamente.", "error");
        redirigir("hoteles.php");
    }

    $datos = [
        "nombre" => textoPost("nombre"),
        "ubicacion" => textoPost("ubicacion"),
        "habitaciones_disponibles" => textoPost("habitaciones_disponibles"),
        "tarifa_noche" => textoPost("tarifa_noche"),
    ];
    $errores = [];

    $largoNombre = mb_strlen($datos["nombre"]);
    if ($largoNombre < 3 || $largoNombre > 100 || preg_match("/^[\p{L}\d][\p{L}\d\s.&'-]*$/u", $datos["nombre"]) !== 1) {
        $errores["nombre"] = "Ingresa un nombre válido (3 a 100 caracteres, letras y números).";
    }
    if (!textoValido($datos["ubicacion"], 3, 80)) {
        $errores["ubicacion"] = "Ingresa una ubicación válida (solo letras, 3 a 80 caracteres).";
    }
    $habitaciones = enteroEnRango($datos["habitaciones_disponibles"], 1, 1000);
    if ($habitaciones === null) {
        $errores["habitaciones_disponibles"] = "Las habitaciones deben ser un número entero entre 1 y 1000.";
    }
    $tarifa = enteroEnRango($datos["tarifa_noche"], 1000, 5000000);
    if ($tarifa === null) {
        $errores["tarifa_noche"] = "La tarifa debe estar entre $1.000 y $5.000.000.";
    }

    if ($errores) {
        guardarFormulario("hotel", $datos, $errores);
        agregarAviso("Revisa los campos marcados en rojo.", "error");
        redirigir("hoteles.php");
    }

    $sentencia = conexion()->prepare(
        "INSERT INTO HOTEL (nombre, ubicacion, habitaciones_disponibles, tarifa_noche)
         VALUES (:nombre, :ubicacion, :habitaciones, :tarifa)"
    );
    $sentencia->execute([
        ":nombre" => $datos["nombre"],
        ":ubicacion" => $datos["ubicacion"],
        ":habitaciones" => $habitaciones,
        ":tarifa" => $tarifa,
    ]);

    agregarAviso("Hotel N° " . conexion()->lastInsertId() . " registrado correctamente.");
    redirigir("hoteles.php");
}

[$valores, $errores] = tomarFormulario("hotel", [
    "nombre" => "", "ubicacion" => "", "habitaciones_disponibles" => "", "tarifa_noche" => "",
]);

$hoteles = conexion()->query("SELECT * FROM HOTEL ORDER BY id_hotel")->fetchAll();

mostrarEncabezado("Hoteles", "Registro de hoteles disponibles", "hoteles.php");
?>
<section class="layout">
  <form class="formulario" id="form-hotel" action="hoteles.php" method="post" novalidate>
    <h2>Nuevo hotel</h2>
    <?= campoCsrf() ?>

    <label for="nombre">Nombre del hotel</label>
    <input type="text" id="nombre" name="nombre" maxlength="100" required placeholder="Ej: Hotel Palermo Soho"
           data-tipo="nombre" value="<?= e($valores["nombre"]) ?>"<?= claseError($errores, "nombre") ?>>
    <?= mensajeError($errores, "nombre") ?>

    <label for="ubicacion">Ubicación (ciudad)</label>
    <input type="text" id="ubicacion" name="ubicacion" maxlength="80" required placeholder="Ej: Buenos Aires"
           data-tipo="texto" value="<?= e($valores["ubicacion"]) ?>"<?= claseError($errores, "ubicacion") ?>>
    <?= mensajeError($errores, "ubicacion") ?>

    <label for="habitaciones_disponibles">Habitaciones disponibles</label>
    <input type="number" id="habitaciones_disponibles" name="habitaciones_disponibles" required min="1" max="1000" step="1"
           data-tipo="entero" value="<?= e($valores["habitaciones_disponibles"]) ?>"<?= claseError($errores, "habitaciones_disponibles") ?>>
    <?= mensajeError($errores, "habitaciones_disponibles") ?>

    <label for="tarifa_noche">Tarifa por noche (CLP)</label>
    <input type="number" id="tarifa_noche" name="tarifa_noche" required min="1000" max="5000000" step="1"
           data-tipo="entero" value="<?= e($valores["tarifa_noche"]) ?>"<?= claseError($errores, "tarifa_noche") ?>>
    <?= mensajeError($errores, "tarifa_noche") ?>

    <button type="submit">Registrar hotel</button>
  </form>

  <div class="tabla-contenedor">
    <h2>Tabla HOTEL <span class="contador"><?= count($hoteles) ?> registros</span></h2>
    <p class="sql">SELECT * FROM HOTEL ORDER BY id_hotel;</p>
    <?php if (!$hoteles): ?>
      <p class="vacio">Aún no hay hoteles registrados.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>id_hotel</th><th>nombre</th><th>ubicacion</th><th>habitaciones_disponibles</th><th>tarifa_noche</th></tr>
        </thead>
        <tbody>
          <?php foreach ($hoteles as $hotel): ?>
            <tr>
              <td><?= e($hotel["id_hotel"]) ?></td>
              <td><?= e($hotel["nombre"]) ?></td>
              <td><?= e($hotel["ubicacion"]) ?></td>
              <td class="num"><?= e($hotel["habitaciones_disponibles"]) ?></td>
              <td class="num"><?= e(pesos($hotel["tarifa_noche"])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
<?php
mostrarPie();
