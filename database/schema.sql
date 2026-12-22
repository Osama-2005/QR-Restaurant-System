-- ============================================================
-- Database schema + demo data for the QR Restaurant System.
-- Contains the tables of all 7 user stories.
-- MySQL runs this file only when the database volume is empty.
-- Reset with: docker compose down -v
-- ============================================================

SET NAMES utf8mb4;

-- Tables of the restaurant, each one has its own QR token.
-- Used by: US-01 (identify the customer's table), US-02, US-05.
CREATE TABLE restaurant_tables (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT NOT NULL UNIQUE,
    qr_token VARCHAR(64) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Menu sections.
-- Used by: US-01 (view menu).
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Food and drinks on the menu.
-- Used by: US-01 (view menu), US-02 (prices), US-06 (preparation time), US-07.
CREATE TABLE menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    price DECIMAL(8,2) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    prep_time_minutes INT NOT NULL DEFAULT 10,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per order placed by a table.
-- Used by: US-02 (place order), US-03 (kitchen), US-04 (track status), US-05, US-06, US-07.
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_id INT NOT NULL,
    status ENUM('pending','preparing','ready','served','cancelled') NOT NULL DEFAULT 'pending',
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    notes VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (table_id) REFERENCES restaurant_tables(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Items inside an order. unit_price keeps the price at the time of ordering.
-- Used by: US-02 (place order), US-03, US-04, US-05, US-06, US-07.
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- INTEGRATION: staff accounts, owned by Ubay Barakat.
-- Used by: US-03 (kitchen, chef login), US-07 (reports, manager login).
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('chef','manager') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Demo data
-- ------------------------------------------------------------

INSERT INTO restaurant_tables (table_number, qr_token) VALUES
    (1, 'table-1-a7f3'),
    (2, 'table-2-b9k2'),
    (3, 'table-3-c4m8'),
    (4, 'table-4-d1q5'),
    (5, 'table-5-e6r9');

-- Ids are written explicitly because menu_items refers to them below.
INSERT INTO categories (id, name, sort_order) VALUES
    (1, 'Hot Drinks', 1),
    (2, 'Cold Drinks', 2),
    (3, 'Main Dishes', 3),
    (4, 'Desserts', 4);

INSERT INTO menu_items (category_id, name, description, price, is_available, prep_time_minutes) VALUES
    (1, 'Turkish Coffee', 'Traditional strong coffee with cardamom.', 1.50, 1, 5),
    (1, 'Cappuccino', 'Espresso with steamed milk and thick foam.', 2.50, 1, 5),
    (1, 'Mint Tea', 'Black tea with fresh mint leaves.', 1.25, 1, 4),
    (2, 'Fresh Lemon Mint', 'Freshly squeezed lemon blended with mint and ice.', 2.75, 1, 5),
    (2, 'Iced Latte', 'Chilled espresso with cold milk over ice.', 3.00, 1, 5),
    (3, 'Chicken Shawarma', 'Marinated chicken with garlic sauce, pickles and fries.', 5.50, 1, 15),
    (3, 'Beef Burger', 'Grilled beef patty with cheese, lettuce, tomato and fries.', 6.00, 1, 18),
    (3, 'Mansaf', 'Lamb cooked in jameed yogurt sauce, served over rice.', 9.00, 0, 30),
    (4, 'Kunafa', 'Warm cheese pastry with sugar syrup and pistachios.', 3.50, 1, 10),
    (4, 'Chocolate Cake', 'A rich slice of cake with chocolate frosting.', 3.25, 1, 3);
