-- Base de datos AGENCIA: disponibilidad de vuelos y hoteles, y reservas de clientes
-- Ejecutar en MySQL 8 / MariaDB 10.4 o superior (phpMyAdmin > Importar, o: mysql -u root -p < agencia.sql)

CREATE DATABASE IF NOT EXISTS AGENCIA
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE AGENCIA;

CREATE TABLE IF NOT EXISTS VUELO (
  id_vuelo           INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  origen             VARCHAR(80)       NOT NULL,
  destino            VARCHAR(80)       NOT NULL,
  fecha              DATE              NOT NULL,
  plazas_disponibles SMALLINT UNSIGNED NOT NULL,
  precio             INT UNSIGNED      NOT NULL COMMENT 'Precio por pasajero en CLP',
  PRIMARY KEY (id_vuelo),
  INDEX idx_vuelo_destino_fecha (destino, fecha),
  CONSTRAINT chk_vuelo_ruta CHECK (origen <> destino)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS HOTEL (
  id_hotel                 INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  nombre                   VARCHAR(100)      NOT NULL,
  ubicacion                VARCHAR(80)       NOT NULL,
  habitaciones_disponibles SMALLINT UNSIGNED NOT NULL,
  tarifa_noche             INT UNSIGNED      NOT NULL COMMENT 'Tarifa por noche en CLP',
  PRIMARY KEY (id_hotel),
  INDEX idx_hotel_ubicacion (ubicacion)
) ENGINE = InnoDB;

-- Una reserva puede incluir vuelo, hotel o ambos, pero nunca ninguno
CREATE TABLE IF NOT EXISTS RESERVA (
  id_reserva    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_cliente    INT UNSIGNED NOT NULL,
  fecha_reserva DATE         NOT NULL,
  id_vuelo      INT UNSIGNED NULL,
  id_hotel      INT UNSIGNED NULL,
  PRIMARY KEY (id_reserva),
  CONSTRAINT fk_reserva_vuelo FOREIGN KEY (id_vuelo)
    REFERENCES VUELO (id_vuelo) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT fk_reserva_hotel FOREIGN KEY (id_hotel)
    REFERENCES HOTEL (id_hotel) ON UPDATE RESTRICT ON DELETE RESTRICT,
  CONSTRAINT chk_reserva_servicio CHECK (id_vuelo IS NOT NULL OR id_hotel IS NOT NULL)
) ENGINE = InnoDB;

-- Usuario con permisos mínimos para la aplicación (no usar root desde PHP)
CREATE USER IF NOT EXISTS 'agencia_app'@'localhost' IDENTIFIED BY 'cambia_esta_clave';
GRANT SELECT, INSERT, UPDATE ON AGENCIA.* TO 'agencia_app'@'localhost';
FLUSH PRIVILEGES;
