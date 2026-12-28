// Validaciones básicas en el navegador antes de enviar los formularios.
// PHP vuelve a validar todo en el servidor: esto solo mejora la experiencia del usuario.

const SOLO_LETRAS = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ][A-Za-zÁÉÍÓÚÜÑáéíóúüñ\s.'-]*$/;
const NOMBRE_HOTEL = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9][A-Za-zÁÉÍÓÚÜÑáéíóúüñ0-9\s.&'-]*$/;

function hoy() {
  const fecha = new Date();
  fecha.setMinutes(fecha.getMinutes() - fecha.getTimezoneOffset());
  return fecha.toISOString().slice(0, 10);
}

function formatearPesos(valor) {
  return "$" + Number(valor).toLocaleString("es-CL");
}

// Devuelve el mensaje de error del campo, o "" si es válido
function validarCampo(campo) {
  const valor = campo.value.trim();
  const formulario = campo.form;

  if (campo.required && valor === "") {
    return "Este campo es obligatorio.";
  }
  if (valor === "" && campo.dataset.tipo !== "servicio") {
    return "";
  }

  switch (campo.dataset.tipo) {
    case "texto":
      if (valor.length < 3 || !SOLO_LETRAS.test(valor)) {
        return "Usa solo letras y al menos 3 caracteres.";
      }
      break;
    case "nombre":
      if (valor.length < 3 || !NOMBRE_HOTEL.test(valor)) {
        return "Usa letras o números y al menos 3 caracteres.";
      }
      break;
    case "entero": {
      const numero = Number(valor);
      const minimo = Number(campo.min);
      const maximo = Number(campo.max);
      if (!Number.isInteger(numero)) {
        return "Ingresa un número entero.";
      }
      if (campo.min !== "" && numero < minimo) {
        return "El valor mínimo es " + (minimo >= 1000 ? formatearPesos(minimo) : minimo) + ".";
      }
      if (campo.max !== "" && numero > maximo) {
        return "El valor máximo es " + (maximo >= 1000 ? formatearPesos(maximo) : maximo) + ".";
      }
      break;
    }
    case "fecha-futura":
      if (valor < hoy()) {
        return "La fecha no puede ser anterior a hoy.";
      }
      break;
    case "fecha-pasada":
      if (valor > hoy()) {
        return "La fecha no puede ser posterior a hoy.";
      }
      break;
    case "servicio": {
      const pareja = formulario.elements[campo.dataset.pareja];
      if (valor === "" && pareja.value === "") {
        return "Selecciona al menos un vuelo o un hotel.";
      }
      if (campo.name === "id_hotel" && valor !== "" && pareja.value !== "") {
        const destino = pareja.selectedOptions[0].dataset.destino;
        const ubicacion = campo.selectedOptions[0].dataset.ubicacion;
        if (destino.toLowerCase() !== ubicacion.toLowerCase()) {
          return "El hotel debe estar en la ciudad de destino del vuelo (" + destino + ").";
        }
      }
      break;
    }
  }

  if (campo.dataset.distintoDe) {
    const otro = formulario.elements[campo.dataset.distintoDe];
    if (valor.toLowerCase() === otro.value.trim().toLowerCase()) {
      return "El destino debe ser distinto del origen.";
    }
  }
  if (campo.dataset.noAntesDe) {
    const otro = formulario.elements[campo.dataset.noAntesDe];
    if (otro.value !== "" && valor < otro.value) {
      return "Debe ser igual o posterior a la fecha inicial.";
    }
  }
  return "";
}

function mostrarError(campo, mensaje) {
  const aviso = campo.form.querySelector('[data-error-de="' + campo.name + '"]');
  campo.classList.toggle("con-error", mensaje !== "");
  campo.setAttribute("aria-invalid", mensaje !== "" ? "true" : "false");
  if (aviso) {
    aviso.textContent = mensaje;
  }
}

function validarFormulario(formulario) {
  let primerError = null;
  formulario.querySelectorAll("input:not([type=hidden]), select").forEach((campo) => {
    const mensaje = validarCampo(campo);
    mostrarError(campo, mensaje);
    if (mensaje && !primerError) {
      primerError = campo;
    }
  });
  if (primerError) {
    primerError.focus();
  }
  return primerError === null;
}

document.querySelectorAll("form[novalidate]").forEach((formulario) => {
  formulario.addEventListener("submit", (evento) => {
    if (!validarFormulario(formulario)) {
      evento.preventDefault();
    }
  });

  // Revisa cada campo al salir de él y limpia el error mientras se corrige
  formulario.querySelectorAll("input:not([type=hidden]), select").forEach((campo) => {
    campo.addEventListener("blur", () => mostrarError(campo, validarCampo(campo)));
    campo.addEventListener("input", () => {
      if (campo.classList.contains("con-error")) {
        mostrarError(campo, validarCampo(campo));
      }
    });
    if (campo.dataset.tipo === "servicio") {
      campo.addEventListener("change", () => {
        const pareja = formulario.elements[campo.dataset.pareja];
        mostrarError(campo, validarCampo(campo));
        mostrarError(pareja, "");
      });
    }
  });
});

// Reservas: al elegir un vuelo, solo se muestran los hoteles de su ciudad de destino
function filtrarHoteles() {
  const vuelo = document.getElementById("id_vuelo");
  const hotel = document.getElementById("id_hotel");
  const destino = vuelo.value === "" ? "" : vuelo.selectedOptions[0].dataset.destino.toLowerCase();

  Array.from(hotel.options).forEach((opcion) => {
    const ubicacion = (opcion.dataset.ubicacion || "").toLowerCase();
    opcion.hidden = destino !== "" && opcion.value !== "" && ubicacion !== destino;
  });
  if (hotel.selectedOptions[0].hidden) {
    hotel.value = ""; // el hotel elegido no está en el nuevo destino
  }
}

if (document.getElementById("id_vuelo")) {
  document.getElementById("id_vuelo").addEventListener("change", filtrarHoteles);
  filtrarHoteles();
}

// Cierre de notificaciones
document.querySelectorAll(".toast-close").forEach((boton) => {
  boton.addEventListener("click", () => boton.parentElement.remove());
});
