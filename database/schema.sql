-- Projet Web 1 : modèle proposé (MySQL 8.0.16+)
CREATE DATABASE IF NOT EXISTS association_glaciers CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE association_glaciers;

CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 first_name VARCHAR(100) NOT NULL,
 last_name VARCHAR(100) NOT NULL,
 email VARCHAR(255) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('customer','owner','admin') NOT NULL DEFAULT 'customer',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE provinces (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(100) NOT NULL,
 code CHAR(2) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cities (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 province_id INT UNSIGNED NOT NULL,
 name VARCHAR(100) NOT NULL,
 UNIQUE KEY uq_city (province_id, name),
 FOREIGN KEY (province_id) REFERENCES provinces(id)
) ENGINE=InnoDB;

CREATE TABLE customer_profiles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL UNIQUE,
 phone VARCHAR(25),
 address VARCHAR(255),
 birth_date DATE,
 city_id INT UNSIGNED NOT NULL,
 postal_code VARCHAR(7),
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (city_id) REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE shops (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 owner_id INT UNSIGNED NOT NULL,
 city_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 address VARCHAR(255) NOT NULL,
 postal_code VARCHAR(7) NOT NULL,
 latitude DECIMAL(9,6),
 longitude DECIMAL(9,6),
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (owner_id) REFERENCES users(id),
 FOREIGN KEY (city_id) REFERENCES cities(id)
) ENGINE=InnoDB;

CREATE TABLE shop_images (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 shop_id INT UNSIGNED NOT NULL,
 image_url VARCHAR(2048) NOT NULL,
 position TINYINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_shop_position (shop_id, position),
 CONSTRAINT chk_image_position CHECK (position BETWEEN 1 AND 3),
 FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE favorites (
 user_id INT UNSIGNED NOT NULL,
 shop_id INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (user_id, shop_id),
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 shop_id INT UNSIGNED NOT NULL,
 rating TINYINT UNSIGNED NOT NULL,
 comment TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_user_shop_review (user_id, shop_id),
 CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 order_number VARCHAR(50) NOT NULL UNIQUE,
 status ENUM('paid','cancelled') NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE order_items (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id INT UNSIGNED NOT NULL,
 product_name VARCHAR(150) NOT NULL,
 quantity INT UNSIGNED NOT NULL,
 unit_price DECIMAL(10,2) NOT NULL,
 subtotal DECIMAL(20,2) GENERATED ALWAYS AS (quantity * unit_price) VIRTUAL,
 CONSTRAINT chk_quantity CHECK (quantity > 0),
 CONSTRAINT chk_unit_price CHECK (unit_price >= 0),
 FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- Le total de commande est calculé par SUM(subtotal), jamais stocké dans orders.
-- Les autorisations, la validation des formulaires et les règles métier sont aussi contrôlées en PHP.
