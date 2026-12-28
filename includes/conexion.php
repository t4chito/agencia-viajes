<?php
// Conexión segura a MySQL con PDO (Actividad 1)

function conexion(): PDO
{
    static $pdo = null; // una sola conexión por petición

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = require __DIR__ . "/config.php";
    $dsn = sprintf(
        "mysql:host=%s;port=%d;dbname=%s;charset=%s",
        $config["host"],
        $config["puerto"],
        $config["base"],
        $config["charset"]
    );

    try {
        $pdo = new PDO($dsn, $config["usuario"], $config["clave"], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // los errores lanzan excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // filas como arreglos asociativos
            PDO::ATTR_EMULATE_PREPARES => false,               // sentencias preparadas reales (anti inyección SQL)
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (PDOException $error) {
        // El detalle queda en el log del servidor; al usuario no se le muestran datos internos
        error_log("Error de conexión a MySQL: " . $error->getMessage());
        http_response_code(503);
        exit("No fue posible conectar con la base de datos. Intenta más tarde.");
    }

    return $pdo;
}
