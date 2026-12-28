<?php
// Parámetros de conexión. Se pueden sobrescribir con variables de entorno
// para no dejar contraseñas reales dentro del código fuente.
return [
    "host" => getenv("AGENCIA_DB_HOST") ?: "127.0.0.1",
    "puerto" => (int) (getenv("AGENCIA_DB_PORT") ?: 3306),
    "base" => getenv("AGENCIA_DB_NAME") ?: "AGENCIA",
    "usuario" => getenv("AGENCIA_DB_USER") ?: "agencia_app",
    "clave" => getenv("AGENCIA_DB_PASS") ?: "cambia_esta_clave",
    "charset" => "utf8mb4",
];
