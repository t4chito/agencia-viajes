<?php
// Formulario para registrar vuelos y listado de la tabla VUELO (Actividad 2)
require_once __DIR__ . "/includes/plantilla.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrfValido()) {
        agregarAviso("La solicitud no es válida. Intenta nuevamente.", "error");
        redirigir("vuelos.php");
    }

    $datos = [
        "origen" => textoPost("origen"),
        "destino" => textoPost("destino"),
        "fecha" => textoPost("fecha"),
        "plazas_disponibles" => textoPost("plazas_disponibles"),
        "precio" => textoPost("precio"),
    ];
    $errores = [];

    // Validación en el servidor: nunca se confía solo en la validación de JavaScript
    if (!textoValido($datos["origen"], 3, 80)) {
        $errores["origen"] = "Ingresa una ciudad de origen válida (solo letras, 3 a 80 caracteres).";
    }
    if (!textoValido($datos["destino"], 3, 80)) {
        $errores["destino"] = "Ingresa una ciudad de destino válida (solo letras, 3 a 80 caracteres).";
    } elseif (mb_strtolower($datos["destino"]) === mb_strtolower($datos["origen"])) {
        $errores["destino"] = "El destino debe ser distinto del origen.";
    }
    if (!fechaValida($datos["fecha"])) {
        $errores["fecha"] = "Ingresa una fecha válida.";
    } elseif ($datos["fecha"] < date("Y-m-d")) {
        $errores["fecha"] = "La fecha del vuelo no puede ser anterior a hoy.";
    }
    $plazas = enteroEnRango($datos["plazas_disponibles"], 1, 500);
    if ($plazas === null) {
        $errores["plazas_disponibles"] = "Las plazas deben ser un número entero entre 1 y 500.";
    }
    $precio = enteroEnRango($datos["precio"], 1000, 10000000);
    if ($precio === null) {
        $errores["precio"] = "El precio debe estar entre $1.000 y $10.000.000.";
    }

    if ($errores) {
        guardarFormulario("vuelo", $datos, $errores);
        agregarAviso("Revisa los campos marcados en rojo.", "error");
        redirigir("vuelos.php");
    }

    // Sentencia preparada: los datos viajan separados del SQL (evita inyección SQL)
    $sentencia = conexion()->prepare(
        "INSERT INTO VUELO (origen, destino, fecha, plazas_disponibles, precio)
         VALUES (:origen, :destino, :fecha, :plazas, :precio)"
    );
    $sentencia->execute([
        ":origen" => $datos["origen"],
        ":destino" => $datos["destino"],
        ":fecha" => $datos["fecha"],
        ":plazas" => $plazas,
        ":precio" => $precio,
    ]);

    agregarAviso("Vuelo N° " . conexion()->lastInsertId() . " registrado correctamente.");
    redirigir("vuelos.php");
}

[$valores, $errores] = tomarFormulario("vuelo", [
    "origen" => "Santiago", "destino" => "", "fecha" => "", "plazas_disponibles" => "", "precio" => "",
]);

// Consulta simple para mostrar el contenido de la tabla
$vuelos = conexion()->query("SELECT * FROM VUELO ORDER BY id_vuelo")->fetchAll();

mostrarEncabezado("Vuelos", "Registro de vuelos disponibles", "vuelos.php");
?>
<section class="layout">
  <form class="formulario" id="form-vuelo" action="vuelos.php" method="post" novalidate>
    <h2>Nuevo vuelo</h2>
    <?= campoCsrf() ?>

    <label for="origen">Origen</label>
    <input type="text" id="origen" name="origen" maxlength="80" required
           data-tipo="texto" value="<?= e($valores["origen"]) ?>"<?= claseError($errores, "origen") ?>>
    <?= mensajeError($errores, "origen") ?>

    <label for="destino">Destino</label>
    <input type="text" id="destino" name="destino" maxlength="80" required placeholder="Ej: Buenos Aires"
           data-tipo="texto" data-distinto-de="origen" value="<?= e($valores["destino"]) ?>"<?= claseError($errores, "destino") ?>>
    <?= mensajeError($errores, "destino") ?>

    <label for="fecha">Fecha del vuelo</label>
    <input type="date" id="fecha" name="fecha" required min="<?= date("Y-m-d") ?>"
           data-tipo="fecha-futura" value="<?= e($valores["fecha"]) ?>"<?= claseError($errores, "fecha") ?>>
    <?= mensajeError($errores, "fecha") ?>

    <label for="plazas_disponibles">Plazas disponibles</label>
    <input type="number" id="plazas_disponibles" name="plazas_disponibles" required min="1" max="500" step="1"
           data-tipo="entero" value="<?= e($valores["plazas_disponibles"]) ?>"<?= claseError($errores, "plazas_disponibles") ?>>
    <?= mensajeError($errores, "plazas_disponibles") ?>

    <label for="precio">Precio por pasajero (CLP)</label>
    <input type="number" id="precio" name="precio" required min="1000" max="10000000" step="1"
           data-tipo="entero" value="<?= e($valores["precio"]) ?>"<?= claseError($errores, "precio") ?>>
    <?= mensajeError($errores, "precio") ?>

    <button type="submit">Registrar vuelo</button>
  </form>

  <div class="tabla-contenedor">
    <h2>Tabla VUELO <span class="contador"><?= count($vuelos) ?> registros</span></h2>
    <p class="sql">SELECT * FROM VUELO ORDER BY id_vuelo;</p>
    <?php if (!$vuelos): ?>
      <p class="vacio">Aún no hay vuelos registrados.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>id_vuelo</th><th>origen</th><th>destino</th><th>fecha</th><th>plazas_disponibles</th><th>precio</th></tr>
        </thead>
        <tbody>
          <?php foreach ($vuelos as $vuelo): ?>
            <tr>
              <td><?= e($vuelo["id_vuelo"]) ?></td>
              <td><?= e($vuelo["origen"]) ?></td>
              <td><?= e($vuelo["destino"]) ?></td>
              <td><?= e(fechaChilena($vuelo["fecha"])) ?></td>
              <td class="num"><?= e($vuelo["plazas_disponibles"]) ?></td>
              <td class="num"><?= e(pesos($vuelo["precio"])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
<?php
mostrarPie();
