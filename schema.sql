-- Create the database if it doesn't exist and select it
CREATE DATABASE IF NOT EXISTS smart_canteen;
USE smart_canteen;

-- Drop existing tables to avoid errors
DROP TABLE IF EXISTS cart;
DROP TABLE IF EXISTS placed_orders;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS restaurants;
DROP TABLE IF EXISTS users;

-- 1. Create the Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) DEFAULT 'student', -- 'student' or 'admin'
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Create the Restaurants Table
CREATE TABLE restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_name VARCHAR(100) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Create the Dynamic Menu Items Table
CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dish_name VARCHAR(100) NOT NULL,
    restaurant_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) DEFAULT 'Veg', -- 'Veg' or 'Non-Veg'
    is_available TINYINT(1) DEFAULT 1,  -- 1 = In Stock, 0 = Out of Stock
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_name) REFERENCES restaurants(restaurant_name) ON UPDATE CASCADE ON DELETE CASCADE
);

-- 4. Create the Cart Table (For managing live choices per user session)
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    dish_name VARCHAR(100) NOT NULL,
    restaurant_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Create the Placed Orders Table
CREATE TABLE placed_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    dish_name VARCHAR(100) NOT NULL,
    restaurant_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(50) DEFAULT 'Pending', -- 'Pending' or 'Delivered'
    token_number INT NOT NULL,            -- 4-digit token for counter pick-up
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);


-- Seed initial restaurant outlets
INSERT INTO restaurants (restaurant_name) VALUES
('Surf and Turf'),
('Cafe Mingos');

-- Seed menu cards mapped to their respective restaurants
INSERT INTO menu (dish_name, restaurant_name, price, category, is_available) VALUES
('Masala Dosa', 'Surf and Turf', 60.00, 'Veg', 1),
('Paneer Butter Masala with Naan', 'Surf and Turf', 140.00, 'Veg', 1),
('Chicken Dum Biryani', 'Surf and Turf', 160.00, 'Non-Veg', 1),
('Samosa (2 Pcs)', 'Cafe Mingos', 30.00, 'Veg', 1),
('Filter Coffee', 'Cafe Mingos', 25.00, 'Veg', 1),
('Mango Lassi', 'Cafe Mingos', 50.00, 'Veg', 1);

-- Seed the Admin Account
-- Admin Email: ad@cn.com
-- Admin Plain text password (Pre-hashed): 123456
INSERT INTO users (name, email, password, role)
VALUES ('Canteen Administrator', 'ad@cn.com', '$2y$10$.NCsHlXJaeRyEUjqNpFIfOkOGDhWasyEsjt3q7muULJEQDsxUO3ee', 'admin');
