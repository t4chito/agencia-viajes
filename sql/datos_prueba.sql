-- Datos de respaldo (opcional). Lo normal es ingresarlos desde los formularios de la aplicación.
-- Deja 3 hoteles con más de dos reservas para probar la consulta avanzada.
USE AGENCIA;

INSERT INTO VUELO (origen, destino, fecha, plazas_disponibles, precio) VALUES
  ('Santiago', 'Buenos Aires',   '2027-01-15', 40, 189000),
  ('Santiago', 'Lima',           '2027-01-20', 35, 215000),
  ('Santiago', 'Rio de Janeiro', '2027-02-05', 50, 349000),
  ('Santiago', 'Cusco',          '2027-02-12', 20, 279000);

INSERT INTO HOTEL (nombre, ubicacion, habitaciones_disponibles, tarifa_noche) VALUES
  ('Hotel Palermo Soho',    'Buenos Aires',   15, 68000),
  ('Miraflores Park',       'Lima',           12, 74000),
  ('Copacabana Mar',        'Rio de Janeiro', 20, 92000),
  ('Casa Andina Cusco',     'Cusco',          10, 55000);

-- 10 reservas (las plazas y habitaciones se descuentan abajo, como lo hace reservas.php)
INSERT INTO RESERVA (id_cliente, fecha_reserva, id_vuelo, id_hotel) VALUES
  (101, '2026-12-01', 1,    1),
  (102, '2026-12-02', 1,    1),
  (103, '2026-12-03', NULL, 1),
  (104, '2026-12-03', 2,    2),
  (105, '2026-12-04', 2,    2),
  (106, '2026-12-05', NULL, 2),
  (107, '2026-12-06', 3,    3),
  (108, '2026-12-07', 3,    3),
  (109, '2026-12-08', 3,    3),
  (110, '2026-12-09', 4,    4);

UPDATE VUELO v
SET v.plazas_disponibles = v.plazas_disponibles - (SELECT COUNT(*) FROM RESERVA r WHERE r.id_vuelo = v.id_vuelo);

UPDATE HOTEL h
SET h.habitaciones_disponibles = h.habitaciones_disponibles - (SELECT COUNT(*) FROM RESERVA r WHERE r.id_hotel = h.id_hotel);
