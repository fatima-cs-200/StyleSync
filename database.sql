-- ============================================================
-- STYLESYNC — COMPLETE DATABASE SCHEMA
-- Run this file in MySQL to set up all tables
-- Command: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS StyleSync CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE StyleSync;

-- ── USERS TABLE ───────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    role       ENUM('user','admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- ── PRODUCTS TABLE (Extended) ─────────────────────────────
CREATE TABLE IF NOT EXISTS products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150)  NOT NULL,
    description TEXT,
    price       DECIMAL(10,2) NOT NULL,
    image       VARCHAR(255),
    type        ENUM('clothing','shoes','jewelry','accessories') NOT NULL DEFAULT 'clothing',
    color       VARCHAR(50)   DEFAULT '',
    occasions   VARCHAR(255)  DEFAULT '',   -- Comma-separated: casual,formal,party
    style       VARCHAR(100)  DEFAULT '',
    badge       VARCHAR(50)   DEFAULT '',
    popularity  INT           DEFAULT 80,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_type  (type),
    INDEX idx_color (color)
) ENGINE=InnoDB;

-- ── CART TABLE ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS cart (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    quantity   INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart_item (user_id, product_id),
    CONSTRAINT fk_cart_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── ORDERS TABLE (Extended) ───────────────────────────────
CREATE TABLE IF NOT EXISTS orders (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT NOT NULL,
    total_price      DECIMAL(10,2) NOT NULL,
    status           ENUM('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
    shipping_address TEXT,
    payment_method   VARCHAR(50) DEFAULT 'card',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status  (status)
) ENGINE=InnoDB;

-- ── ORDER ITEMS TABLE ─────────────────────────────────────
CREATE TABLE IF NOT EXISTS order_items (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    order_id   INT NOT NULL,
    product_id INT NOT NULL,
    quantity   INT NOT NULL,
    price      DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_orderitems_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_orderitems_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── WISHLIST TABLE ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS wishlist (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (user_id, product_id),
    CONSTRAINT fk_wish_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    CONSTRAINT fk_wish_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── SEED: SAMPLE PRODUCTS ─────────────────────────────────
INSERT INTO products (name, description, price, image, type, color, occasions, style, badge, popularity) VALUES
('Classic White Button-Up Shirt',  'Crisp 100% cotton. Cornerstone of any wardrobe.',              49.99,  'https://images.unsplash.com/photo-1598032895397-b9472444bf93?w=600', 'clothing', 'white',  'formal,work,casual',  'classic',  'Best Seller', 95),
('Navy Blue Blazer',               'Tailored navy blazer in premium wool-blend.',                  129.99, 'https://images.unsplash.com/photo-1594938298603-c8148c4dae35?w=600', 'clothing', 'navy',   'formal,work',         'formal',   'Premium',     88),
('Red Cocktail Dress',             'A statement red dress for every special occasion.',             89.99,  'https://images.unsplash.com/photo-1572804013309-59a88b7e92f1?w=600', 'clothing', 'red',    'party,date',          'elegant',  'Trending',    92),
('Black Leather Jacket',           'Genuine leather moto jacket. An enduring icon.',               159.99, 'https://images.unsplash.com/photo-1551028719-00167b16eac5?w=600', 'clothing', 'black',  'casual,party',        'edgy',     'Editor Pick', 96),
('Beige Cashmere Sweater',         'Pure cashmere in warm beige. Featherlight luxury.',             89.99,  'https://images.unsplash.com/photo-1576566588028-4147f3842f27?w=600', 'clothing', 'beige',  'casual,work',         'cozy',     'Cozy',        87),
('Pink Silk Blouse',               'Fluid silk blouse with subtle sheen.',                          69.99,  'https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=600', 'clothing', 'pink',   'work,date',           'feminine', 'Elegant',     84),
('Green Cargo Pants',              'Relaxed cargo pants in washed olive green.',                    59.99,  'https://images.unsplash.com/photo-1517438476312-10d79c077509?w=600', 'clothing', 'green',  'casual,beach',        'casual',   'New',         79),
('Blue Denim Jeans',               'Perfect straight-cut jean in mid-wash blue.',                   79.99,  'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?w=600', 'clothing', 'blue',   'casual,work',         'classic',  'Classic',     94),
('Black Leather Loafers',          'Hand-stitched Italian leather loafers.',                        89.99,  'https://images.unsplash.com/photo-1533867617858-e7b97e060509?w=600', 'shoes',    'black',  'formal,work',         'formal',   'Best Seller', 91),
('White Sneakers',                 'Clean white leather sneakers. Always right.',                   69.99,  'https://images.unsplash.com/photo-1549298916-b41d501d3772?w=600', 'shoes',    'white',  'casual,beach',        'casual',   'Trending',    97),
('Red High Heels',                 'Scarlet stiletto heels. A declaration.',                        79.99,  'https://images.unsplash.com/photo-1543163521-1bf539c55dd2?w=600', 'shoes',    'red',    'party,date',          'elegant',  'Hot',         89),
('Brown Leather Boots',            'Full-grain leather Chelsea boots. Built to last.',              99.99,  'https://images.unsplash.com/photo-1542838858-2dfc8e5a5d5f?w=600', 'shoes',    'brown',  'casual,work',         'rugged',   'Durable',     86),
('Gold Chain Necklace',            '18k gold-plated chain. Timeless layering piece.',               49.99,  'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?w=600', 'jewelry',  'gold',   'formal,work,party',   'elegant',  'Classic',     93),
('Silver Hoop Earrings',           'Polished sterling silver hoops. Modern and clean.',             29.99,  'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=600', 'jewelry',  'silver', 'casual,work,party',   'modern',   'Trending',    94),
('Pearl Stud Earrings',            'Cultured pearl studs in sterling silver.',                      39.99,  'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=600', 'jewelry',  'white',  'formal,work',         'classic',  'Elegant',     90),
('Rose Gold Bracelet',             'Delicate rose gold chain bracelet.',                            34.99,  'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?w=600', 'jewelry',  'gold',   'casual,date,party',   'feminine', 'New',         87),
('Statement Pendant',              'Bold geometric pendant. One piece to transform a look.',        59.99,  'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?w=600', 'jewelry',  'gold',   'party,date',          'bold',     'Statement',   86),
('Minimalist Ring Set',            'Set of three stackable sterling silver rings.',                 24.99,  'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?w=600', 'jewelry',  'silver', 'casual,work',         'minimal',  'Minimal',     89);
