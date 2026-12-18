-- Association des glaciers du Canada
-- Données fictives de démonstration
-- À exécuter uniquement sur une base vide après schema.sql

SET NAMES utf8mb4;

START TRANSACTION;

-- Provinces
INSERT INTO provinces (id, name, code) VALUES
(1, 'Québec', 'QC'),
(2, 'Ontario', 'ON'),
(3, 'Colombie-Britannique', 'BC'),
(4, 'Alberta', 'AB'),
(5, 'Nouvelle-Écosse', 'NS'),
(6, 'Manitoba', 'MB');

-- Villes
INSERT INTO cities (id, province_id, name) VALUES
(1, 1, 'Magog'),
(2, 1, 'Sherbrooke'),
(3, 1, 'Montréal'),
(4, 1, 'Québec'),
(5, 2, 'Toronto'),
(6, 2, 'Ottawa'),
(7, 3, 'Vancouver'),
(8, 4, 'Calgary'),
(9, 4, 'Edmonton'),
(10, 5, 'Halifax'),
(11, 6, 'Winnipeg');

-- Comptes de démonstration
-- Mots de passe hachés avec bcrypt
INSERT INTO users
(id, first_name, last_name, email, password_hash, role)
VALUES
(
    1, 'Admin', 'Démo',
    'admin.demo@example.com',
    '$2y$12$JouZfTtWAZFxlNv0t5M07.CYOik9mlDrDsuABxNO0zczSqfRwByH.',
    'admin'
),
(
    2, 'Thomas', 'Démo',
    'client.demo@example.com',
    '$2y$12$S4cg2D3GeAqWylzIJpO4muMiXYULRXj3g1ZNb8DCkg9g6Q3hz5K6S',
    'customer'
),
(
    3, 'Marie', 'Démo',
    'autre.demo@example.com',
    '$2y$12$bMn0U/ovXKfrdIMlGp1itOn9Unhzuoa7643C0NQNBqcgHlfs5aLyi',
    'customer'
);

-- Profils clients
INSERT INTO customer_profiles
(user_id, city_id, address, postal_code)
VALUES
(2, 1, '100 rue Démonstration', 'J1X 1A1'),
(3, 2, '200 rue Démonstration', 'J1H 1A1');

-- Crèmeries et coordonnées GPS de démonstration
INSERT INTO shops
(id, owner_id, city_id, name, description,
 address, postal_code, latitude, longitude)
VALUES
(1, 1, 1, 'Les Délices de Magog',
 'Crèmerie artisanale proposant des glaces et des sorbets.',
 '100 rue Principale', 'J1X 1A1', 45.266800, -72.149000),

(2, 1, 2, 'La Glacerie de Sherbrooke',
 'Glaces artisanales et desserts glacés.',
 '125 rue King', 'J1H 1A1', 45.404200, -71.892900),

(3, 1, 1, 'Les Glaces du Lac',
 'Crèmerie artisanale avec vue sur le lac.',
 '150 rue Principale', 'J0B 1W0', 45.271500, -72.155000),

(4, 1, 3, 'Gelato Montréal',
 'Gelatos artisanaux et saveurs italiennes.',
 '100 rue Démonstration', 'H2X 1A1', 45.501700, -73.567300),

(5, 1, 4, 'Les Saveurs du Vieux-Québec',
 'Crèmes glacées artisanales et desserts gourmands.',
 '200 rue Démonstration', 'G1R 1A1', 46.813900, -71.208000),

(6, 1, 5, 'Toronto Ice Cream',
 'Découvrez nos nombreuses saveurs originales.',
 '100 Demo Street', 'M5V 1A1', 43.653200, -79.383200),

(7, 1, 6, 'La Fabrique des Glaces',
 'Sorbets fruités et glaces faites maison.',
 '200 Demo Street', 'K1P 1A1', 45.421500, -75.697200),

(8, 1, 7, 'Pacific Gelato',
 'Gelatos préparés avec des ingrédients de qualité.',
 '100 Demo Street', 'V6B 1A1', 49.282700, -123.120700),

(9, 1, 8, 'Rocky Mountain Ice Cream',
 'Des desserts glacés pour toute la famille.',
 '100 Demo Street', 'T2P 1A1', 51.044700, -114.071900),

(10, 1, 9, 'Glacier du Nord',
 'Crèmes glacées classiques et créations originales.',
 '200 Demo Street', 'T5J 1A1', 53.546100, -113.493800),

(11, 1, 10, 'Atlantic Creamery',
 'Des saveurs inspirées des provinces maritimes.',
 '100 Demo Street', 'B3J 1A1', 44.648800, -63.575200),

(12, 1, 11, 'Prairie Glacée',
 'Glaces artisanales et produits gourmands.',
 '100 Demo Street', 'R3C 1A1', 49.895100, -97.138400);

-- Images de démonstration provenant de Pexels
INSERT INTO shop_images (shop_id, image_url, position)
VALUES
(1, 'https://images.pexels.com/photos/5060287/pexels-photo-5060287.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(2, 'https://images.pexels.com/photos/2677814/pexels-photo-2677814.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(3, 'https://images.pexels.com/photos/5060289/pexels-photo-5060289.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(4, 'https://images.pexels.com/photos/5060892/pexels-photo-5060892.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(5, 'https://images.pexels.com/photos/9501344/pexels-photo-9501344.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(6, 'https://images.pexels.com/photos/24427095/pexels-photo-24427095.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(7, 'https://images.pexels.com/photos/5108030/pexels-photo-5108030.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(8, 'https://images.pexels.com/photos/5060898/pexels-photo-5060898.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(9, 'https://images.pexels.com/photos/17717452/pexels-photo-17717452.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(10, 'https://images.pexels.com/photos/7144269/pexels-photo-7144269.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(11, 'https://images.pexels.com/photos/17653878/pexels-photo-17653878.jpeg?auto=compress&cs=tinysrgb&w=800', 1),
(12, 'https://images.pexels.com/photos/29930366/pexels-photo-29930366.jpeg?auto=compress&cs=tinysrgb&w=800', 1);

-- Favoris
INSERT INTO favorites (user_id, shop_id) VALUES
(2, 1),
(2, 3),
(3, 2);

-- Avis fictifs
INSERT INTO reviews
(user_id, shop_id, rating, comment)
VALUES
(2, 1, 5, 'Excellentes glaces artisanales !'),
(3, 1, 4, 'Très belle expérience.'),
(2, 4, 4, 'De nombreuses saveurs à découvrir.'),
(3, 2, 5, 'Service agréable et desserts délicieux.');

-- Commandes fictives
INSERT INTO orders
(id, user_id, order_number, status)
VALUES
(1, 2, 'CMD-2026-001', 'paid'),
(2, 2, 'CMD-2026-002', 'cancelled'),
(3, 3, 'CMD-2026-003', 'paid');

-- Articles des commandes
INSERT INTO order_items
(order_id, product_name, quantity, unit_price)
VALUES
(1, 'Crème glacée vanille', 2, 4.50),
(1, 'Sundae chocolat', 1, 6.95),
(2, 'Sorbets aux fraises', 2, 5.25),
(3, 'Gelato pistache', 3, 5.50);

COMMIT;