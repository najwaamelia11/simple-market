-- File: database.sql
CREATE DATABASE simple_market;
USE simple_market;

-- Hanya 3 tabel saja
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE,
    password_hash VARCHAR(255),
    email VARCHAR(100),
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100),
    price DECIMAL(10,2),
    stock INT,
    image VARCHAR(255) DEFAULT 'default.jpg'
);

CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    product_id INT,
    quantity INT,
    total_price DECIMAL(10,2),
    status ENUM('pending', 'completed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Data contoh
INSERT INTO users (username, password_hash, email, role) VALUES 
('admin', '$2y$10$HASHED_PASSWORD_HERE', 'admin@market.com', 'admin');

INSERT INTO products (name, price, stock) VALUES
('Beras 5kg', 65000, 100),
('Minyak Goreng 2L', 35000, 50),
('Telur 1kg', 28000, 200),
('Gula 1kg', 15000, 80);