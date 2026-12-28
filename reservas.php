<?php
// Registro de reservas usando los vuelos y hoteles ya ingresados (Actividad 3)
require_once __DIR__ . "/includes/plantilla.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrfValido()) {
        agregarAviso("La solicitud no es válida. Intenta nuevamente.", "error");
        redirigir("reservas.php");
    }

    $datos = [
        "id_cliente" => textoPost("id_cliente"),
        "fecha_reserva" => textoPost("fecha_reserva"),
        "id_vuelo" => textoPost("id_vuelo"),
        "id_hotel" => textoPost("id_hotel"),
    ];
    $errores = [];

    $idCliente = enteroEnRango($datos["id_cliente"], 1, 999999);
    if ($idCliente === null) {
        $errores["id_cliente"] = "El N° de cliente debe ser un entero entre 1 y 999999.";
    }
    if (!fechaValida($datos["fecha_reserva"])) {
        $errores["fecha_reserva"] = "Ingresa una fecha válida.";
    } elseif ($datos["fecha_reserva"] > date("Y-m-d")) {
        $errores["fecha_reserva"] = "La fecha de reserva no puede ser posterior a hoy.";
    }
    $idVuelo = $datos["id_vuelo"] === "" ? null : enteroEnRango($datos["id_vuelo"], 1, PHP_INT_MAX);
    $idHotel = $datos["id_hotel"] === "" ? null : enteroEnRango($datos["id_hotel"], 1, PHP_INT_MAX);
    if ($idVuelo === null && $idHotel === null) {
        $errores["id_vuelo"] = "Selecciona al menos un vuelo o un hotel.";
    }

    if (!$errores) {
        $bd = conexion();
        try {
            // Transacción: la reserva y el descuento de cupos se guardan juntos o no se guarda nada
            $bd->beginTransaction();
            $vuelo = null;

            if ($idVuelo !== null) {
                // FOR UPDATE bloquea la fila para que dos clientes no tomen la última plaza a la vez
                $consulta = $bd->prepare("SELECT destino, fecha, plazas_disponibles FROM VUELO WHERE id_vuelo = ? FOR UPDATE");
                $consulta->execute([$idVuelo]);
                $vuelo = $consulta->fetch();

                if (!$vuelo || $vuelo["plazas_disponibles"] < 1) {
                    $errores["id_vuelo"] = "El vuelo seleccionado no existe o ya no tiene plazas disponibles.";
                } elseif ($datos["fecha_reserva"] > $vuelo["fecha"]) {
                    $errores["id_vuelo"] = "No se puede reservar un vuelo que salió antes de la fecha de reserva.";
                } else {
                    $bd->prepare("UPDATE VUELO SET plazas_disponibles = plazas_disponibles - 1 WHERE id_vuelo = ?")
                       ->execute([$idVuelo]);
                }
            }

            if ($idHotel !== null) {
                $consulta = $bd->prepare("SELECT ubicacion, habitaciones_disponibles FROM HOTEL WHERE id_hotel = ? FOR UPDATE");
                $consulta->execute([$idHotel]);
                $hotel = $consulta->fetch();

                if (!$hotel || $hotel["habitaciones_disponibles"] < 1) {
                    $errores["id_hotel"] = "El hotel seleccionado no existe o ya no tiene habitaciones disponibles.";
                } elseif ($vuelo && mb_strtolower(trim($hotel["ubicacion"])) !== mb_strtolower(trim($vuelo["destino"]))) {
                    // Si la reserva incluye vuelo y hotel, el hotel debe estar en la ciudad de destino del vuelo
                    $errores["id_hotel"] = "El hotel debe estar en la ciudad de destino del vuelo ({$vuelo["destino"]}).";
                } else {
                    $bd->prepare("UPDATE HOTEL SET habitaciones_disponibles = habitaciones_disponibles - 1 WHERE id_hotel = ?")
                       ->execute([$idHotel]);
                }
            }

            if ($errores) {
                $bd->rollBack();
            } else {
                $insertar = $bd->prepare(
                    "INSERT INTO RESERVA (id_cliente, fecha_reserva, id_vuelo, id_hotel)
                     VALUES (:cliente, :fecha, :vuelo, :hotel)"
                );
                $insertar->bindValue(":cliente", $idCliente, PDO::PARAM_INT);
                $insertar->bindValue(":fecha", $datos["fecha_reserva"]);
                $insertar->bindValue(":vuelo", $idVuelo, $idVuelo === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $insertar->bindValue(":hotel", $idHotel, $idHotel === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $insertar->execute();
                $idReserva = $bd->lastInsertId();
                $bd->commit();

                agregarAviso("Reserva N° {$idReserva} registrada correctamente.");
                redirigir("reservas.php");
            }
        } catch (PDOException $error) {
            if ($bd->inTransaction()) {
                $bd->rollBack();
            }
            error_log("Error al registrar reserva: " . $error->getMessage());
            agregarAviso("No se pudo registrar la reserva. Intenta nuevamente.", "error");
            redirigir("reservas.php");
        }
    }

    guardarFormulario("reserva", $datos, $errores);
    agregarAviso("Revisa los campos marcados en rojo.", "error");
    redirigir("reservas.php");
}

[$valores, $errores] = tomarFormulario("reserva", [
    "id_cliente" => "", "fecha_reserva" => date("Y-m-d"), "id_vuelo" => "", "id_hotel" => "",
]);

$bd = conexion();
// Solo se ofrecen servicios con cupo: vuelos futuros con plazas y hoteles con habitaciones
$vuelosDisponibles = $bd->query(
    "SELECT id_vuelo, origen, destino, fecha, plazas_disponibles, precio
     FROM VUELO
     WHERE plazas_disponibles > 0 AND fecha >= CURDATE()
     ORDER BY fecha, destino"
)->fetchAll();
$hotelesDisponibles = $bd->query(
    "SELECT id_hotel, nombre, ubicacion, habitaciones_disponibles, tarifa_noche
     FROM HOTEL
     WHERE habitaciones_disponibles > 0
     ORDER BY ubicacion, nombre"
)->fetchAll();

// Consulta simple para mostrar el contenido de la tabla
$reservas = $bd->query("SELECT * FROM RESERVA ORDER BY id_reserva")->fetchAll();

mostrarEncabezado("Reservas", "Reserva de vuelos y hoteles", "reservas.php");
?>
<section class="layout">
  <form class="formulario" id="form-reserva" action="reservas.php" method="post" novalidate>
    <h2>Nueva reserva</h2>
    <?= campoCsrf() ?>

    <label for="id_cliente">N° de cliente</label>
    <input type="number" id="id_cliente" name="id_cliente" required min="1" max="999999" step="1" placeholder="Ej: 101"
           data-tipo="entero" value="<?= e($valores["id_cliente"]) ?>"<?= claseError($errores, "id_cliente") ?>>
    <?= mensajeError($errores, "id_cliente") ?>

    <label for="fecha_reserva">Fecha de reserva</label>
    <input type="date" id="fecha_reserva" name="fecha_reserva" required max="<?= date("Y-m-d") ?>"
           data-tipo="fecha-pasada" value="<?= e($valores["fecha_reserva"]) ?>"<?= claseError($errores, "fecha_reserva") ?>>
    <?= mensajeError($errores, "fecha_reserva") ?>

    <label for="id_vuelo">Vuelo</label>
    <select id="id_vuelo" name="id_vuelo" data-tipo="servicio" data-pareja="id_hotel"<?= claseError($errores, "id_vuelo") ?>>
      <option value="">Sin vuelo</option>
      <?php foreach ($vuelosDisponibles as $vuelo): ?>
        <option value="<?= e($vuelo["id_vuelo"]) ?>" data-destino="<?= e($vuelo["destino"]) ?>" <?=(string) $vuelo["id_vuelo"] === $valores["id_vuelo"] ? "selected" : "" ?>>
          #<?= e($vuelo["id_vuelo"]) ?> · <?= e($vuelo["origen"]) ?> → <?= e($vuelo["destino"]) ?> ·
          <?= e(fechaChilena($vuelo["fecha"])) ?> · <?= e(pesos($vuelo["precio"])) ?> (<?= e($vuelo["plazas_disponibles"]) ?> plazas)
        </option>
      <?php endforeach; ?>
    </select>
    <?= mensajeError($errores, "id_vuelo") ?>

    <label for="id_hotel">Hotel</label>
    <select id="id_hotel" name="id_hotel" data-tipo="servicio" data-pareja="id_vuelo"<?= claseError($errores, "id_hotel") ?>>
      <option value="">Sin hotel</option>
      <?php foreach ($hotelesDisponibles as $hotel): ?>
        <option value="<?= e($hotel["id_hotel"]) ?>" data-ubicacion="<?= e($hotel["ubicacion"]) ?>" <?=(string) $hotel["id_hotel"] === $valores["id_hotel"] ? "selected" : "" ?>>
          #<?= e($hotel["id_hotel"]) ?> · <?= e($hotel["nombre"]) ?> (<?= e($hotel["ubicacion"]) ?>) ·
          <?= e(pesos($hotel["tarifa_noche"])) ?>/noche (<?= e($hotel["habitaciones_disponibles"]) ?> hab.)
        </option>
      <?php endforeach; ?>
    </select>
    <?= mensajeError($errores, "id_hotel") ?>

    <p class="ayuda">Cada reserva descuenta 1 plaza del vuelo y 1 habitación del hotel elegidos.
      Si eliges ambos, el hotel debe estar en la ciudad de destino del vuelo.</p>
    <button type="submit">Registrar reserva</button>
  </form>

  <div class="tabla-contenedor">
    <h2>Tabla RESERVA <span class="contador"><?= count($reservas) ?> registros</span></h2>
    <p class="sql">SELECT * FROM RESERVA ORDER BY id_reserva;</p>
    <?php if (!$reservas): ?>
      <p class="vacio">Aún no hay reservas registradas.</p>
    <?php else: ?>
      <table>
        <thead>
          <tr><th>id_reserva</th><th>id_cliente</th><th>fecha_reserva</th><th>id_vuelo</th><th>id_hotel</th></tr>
        </thead>
        <tbody>
          <?php foreach ($reservas as $reserva): ?>
            <tr>
              <td><?= e($reserva["id_reserva"]) ?></td>
              <td><?= e($reserva["id_cliente"]) ?></td>
              <td><?= e(fechaChilena($reserva["fecha_reserva"])) ?></td>
              <td><?= $reserva["id_vuelo"] === null ? '<span class="nulo">NULL</span>' : e($reserva["id_vuelo"]) ?></td>
              <td><?= $reserva["id_hotel"] === null ? '<span class="nulo">NULL</span>' : e($reserva["id_hotel"]) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
<?php
mostrarPie();
