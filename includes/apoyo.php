<?php
// Funciones de apoyo: sesión, token CSRF, avisos, escape de HTML y validación
require_once __DIR__ . "/conexion.php";

session_set_cookie_params(["httponly" => true, "samesite" => "Strict"]);
session_start();

function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, "UTF-8");
}

function redirigir(string $ruta): never
{
    header("Location: " . $ruta);
    exit;
}

function campoCsrf(): string
{
    $_SESSION["csrf"] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION["csrf"]) . '">';
}

function csrfValido(): bool
{
    return isset($_SESSION["csrf"], $_POST["csrf"])
        && is_string($_POST["csrf"])
        && hash_equals($_SESSION["csrf"], $_POST["csrf"]);
}

// Avisos que sobreviven a la redirección (patrón POST → redirección → GET)
function agregarAviso(string $texto, string $tipo = "exito"): void
{
    $_SESSION["avisos"][] = ["texto" => $texto, "tipo" => $tipo];
}

function tomarAvisos(): array
{
    $avisos = $_SESSION["avisos"] ?? [];
    unset($_SESSION["avisos"]);
    return $avisos;
}

// Guarda lo escrito y los errores para volver a mostrar el formulario sin perder datos
function guardarFormulario(string $nombre, array $datos, array $errores): void
{
    $_SESSION["formularios"][$nombre] = ["datos" => $datos, "errores" => $errores];
}

function tomarFormulario(string $nombre, array $valoresIniciales): array
{
    $guardado = $_SESSION["formularios"][$nombre] ?? ["datos" => [], "errores" => []];
    unset($_SESSION["formularios"][$nombre]);
    return [array_merge($valoresIniciales, $guardado["datos"]), $guardado["errores"]];
}

function textoPost(string $campo): string
{
    $valor = $_POST[$campo] ?? "";
    return is_string($valor) ? trim($valor) : "";
}

function textoValido(string $valor, int $minimo, int $maximo): bool
{
    $largo = mb_strlen($valor);
    return $largo >= $minimo && $largo <= $maximo
        && preg_match("/^[\p{L}][\p{L}\s.'-]*$/u", $valor) === 1;
}

function enteroEnRango(string $valor, int $minimo, int $maximo): ?int
{
    $numero = filter_var($valor, FILTER_VALIDATE_INT, ["options" => ["min_range" => $minimo, "max_range" => $maximo]]);
    return $numero === false ? null : $numero;
}

function fechaValida(string $valor): bool
{
    $fecha = DateTimeImmutable::createFromFormat("!Y-m-d", $valor);
    return $fecha !== false && $fecha->format("Y-m-d") === $valor;
}

function pesos(int|string $monto): string
{
    return "$" . number_format((int) $monto, 0, ",", ".");
}

function fechaChilena(string $fecha): string
{
    return date("d-m-Y", strtotime($fecha));
}

function claseError(array $errores, string $campo): string
{
    return isset($errores[$campo]) ? ' class="con-error"' : "";
}

function mensajeError(array $errores, string $campo): string
{
    return '<small class="error" data-error-de="' . e($campo) . '">' . e($errores[$campo] ?? "") . "</small>";
}
