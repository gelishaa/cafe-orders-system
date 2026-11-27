CREATE DATABASE IF NOT EXISTS cafe_orders
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cafe_orders;

CREATE TABLE IF NOT EXISTS menu_items (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(100) NOT NULL,
    price DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    table_number INT NOT NULL,
    status       VARCHAR(20) NOT NULL DEFAULT 'new',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity     INT NOT NULL,
    price        DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

INSERT INTO menu_items (name, price) VALUES
    ('Еспресо', 45), ('Американо', 55), ('Капучино', 65), ('Лате', 70),
    ('Чай', 40), ('Круасан', 50), ('Чізкейк', 90), ('Сендвіч з куркою', 110);

-- Логін: admin, пароль: CafeAdmin2026
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          VARCHAR(20)  NOT NULL DEFAULT 'admin'
) ENGINE=InnoDB;

INSERT IGNORE INTO users (username, password_hash, role) VALUES
    ('admin', '$6$uIJqRbEtPEk9ob2b$O/Tol6GzgAuv9/KoT7Jv5ziqodQesqw5L2bHe7SypXnjbYBiG.WR2y3iNBjLbnG9vmsrOJrxeOOEWQjOuY91m0', 'admin');