CREATE DATABASE IF NOT EXISTS cinema_tickets CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinema_tickets;

-- ===== Movies
CREATE TABLE IF NOT EXISTS movies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  synopsis TEXT NULL,
  duration_min INT NOT NULL DEFAULT 90,
  rating VARCHAR(20) NULL,         -- PG, PG-13, R...
  poster_url VARCHAR(255) NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== Rooms
CREATE TABLE IF NOT EXISTS rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  rows_count INT NOT NULL DEFAULT 8,
  cols_count INT NOT NULL DEFAULT 10,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== Seats (pre-built per room)
CREATE TABLE IF NOT EXISTS seats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  seat_row INT NOT NULL,     -- 1..rows_count
  seat_col INT NOT NULL,     -- 1..cols_count
  seat_label VARCHAR(10) NOT NULL, -- e.g. A1
  is_disabled TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_room_seat (room_id, seat_row, seat_col),
  INDEX idx_room (room_id),
  CONSTRAINT fk_seat_room FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- ===== Shows (functions)
CREATE TABLE IF NOT EXISTS shows (
  id INT AUTO_INCREMENT PRIMARY KEY,
  movie_id INT NOT NULL,
  room_id INT NOT NULL,
  show_time DATETIME NOT NULL,
  base_price_cents INT NOT NULL DEFAULT 500, -- $5.00
  status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_show_time (show_time),
  INDEX idx_movie (movie_id),
  CONSTRAINT fk_show_movie FOREIGN KEY(movie_id) REFERENCES movies(id) ON DELETE CASCADE,
  CONSTRAINT fk_show_room  FOREIGN KEY(room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- ===== Orders
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_code CHAR(12) NOT NULL UNIQUE, -- e.g. AB12CD34EF56
  customer_name VARCHAR(120) NULL,
  customer_email VARCHAR(120) NULL,
  show_id INT NOT NULL,
  total_cents INT NOT NULL DEFAULT 0,
  status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  paid_at TIMESTAMP NULL DEFAULT NULL,
  INDEX idx_order_show (show_id),
  CONSTRAINT fk_order_show FOREIGN KEY(show_id) REFERENCES shows(id) ON DELETE CASCADE
);

-- ===== Order seats
CREATE TABLE IF NOT EXISTS order_seats (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  seat_id INT NOT NULL,
  price_cents INT NOT NULL DEFAULT 0,
  UNIQUE KEY uq_order_seat (order_id, seat_id),
  INDEX idx_seat (seat_id),
  CONSTRAINT fk_os_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_seat  FOREIGN KEY(seat_id) REFERENCES seats(id) ON DELETE RESTRICT
);

-- ===== Optional: seat locks (to avoid double selecting)
CREATE TABLE IF NOT EXISTS seat_locks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  show_id INT NOT NULL,
  seat_id INT NOT NULL,
  lock_code CHAR(24) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_show_seat (show_id, seat_id),
  INDEX idx_expires (expires_at),
  CONSTRAINT fk_lock_show FOREIGN KEY(show_id) REFERENCES shows(id) ON DELETE CASCADE,
  CONSTRAINT fk_lock_seat FOREIGN KEY(seat_id) REFERENCES seats(id) ON DELETE CASCADE
);

-- =============================
-- Seed demo data
-- =============================

INSERT INTO rooms(name, rows_count, cols_count) VALUES
('Sala 1', 8, 10),
('Sala 2', 6, 8);

INSERT INTO movies(title, synopsis, duration_min, rating, poster_url, status) VALUES
('Interstellar', 'Un viaje épico para salvar a la humanidad.', 169, 'PG-13', NULL, 'active'),
('Inception', 'Un ladrón roba secretos a través de sueños.', 148, 'PG-13', NULL, 'active'),
('Toy Story', 'Juguetes con vida y aventuras.', 81, 'G', NULL, 'active');

-- Build seats for each room (A..)
-- Sala 1: 8x10
INSERT INTO seats(room_id, seat_row, seat_col, seat_label)
SELECT 1, r, c, CONCAT(CHAR(64+r), c)
FROM (
  SELECT 1 r UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8
) rr
CROSS JOIN (
  SELECT 1 c UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9 UNION SELECT 10
) cc;

-- Sala 2: 6x8
INSERT INTO seats(room_id, seat_row, seat_col, seat_label)
SELECT 2, r, c, CONCAT(CHAR(64+r), c)
FROM (
  SELECT 1 r UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6
) rr
CROSS JOIN (
  SELECT 1 c UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8
) cc;

-- Shows (hoy + mañana)
INSERT INTO shows(movie_id, room_id, show_time, base_price_cents, status) VALUES
(1, 1, DATE_ADD(NOW(), INTERVAL 2 HOUR), 650, 'active'),
(1, 1, DATE_ADD(NOW(), INTERVAL 1 DAY), 650, 'active'),
(2, 2, DATE_ADD(NOW(), INTERVAL 4 HOUR), 600, 'active'),
(3, 2, DATE_ADD(NOW(), INTERVAL 1 DAY), 450, 'active');
