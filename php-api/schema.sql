CREATE DATABASE IF NOT EXISTS edigit_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edigit_shop;

CREATE TABLE IF NOT EXISTS settings (
    `key` VARCHAR(100) PRIMARY KEY,
    `value` LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id VARCHAR(120) PRIMARY KEY,
    label VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS markets (
    id VARCHAR(120) PRIMARY KEY,
    label VARCHAR(255) NOT NULL,
    country VARCHAR(255) NULL,
    currency VARCHAR(16) NOT NULL DEFAULT 'USD',
    currency_label VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS delivery_rates (
    id VARCHAR(120) PRIMARY KEY,
    commune VARCHAR(120) NOT NULL,
    amount DECIMAL(12,2) NULL,
    distance_km DECIMAL(8,2) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(180) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(120) NOT NULL,
    badge VARCHAR(120) NULL,
    price DECIMAL(12,2) NULL,
    price_label VARCHAR(120) NULL,
    bv DECIMAL(12,2) NULL,
    quantity INT NULL,
    stock VARCHAR(120) NULL,
    image VARCHAR(500) NULL,
    source_url VARCHAR(500) NULL,
    short TEXT NULL,
    description LONGTEXT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at VARCHAR(40) NOT NULL,
    updated_at VARCHAR(40) NOT NULL,
    CONSTRAINT fk_products_category FOREIGN KEY (category) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_prices (
    product_id VARCHAR(180) NOT NULL,
    market_id VARCHAR(120) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (product_id, market_id),
    CONSTRAINT fk_pp_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_market FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_highlights (
    product_id VARCHAR(180) NOT NULL,
    position INT NOT NULL,
    text TEXT NOT NULL,
    PRIMARY KEY (product_id, position),
    CONSTRAINT fk_ph_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_compositions (
    product_id VARCHAR(180) PRIMARY KEY,
    official_ingredients LONGTEXT NULL,
    active_ingredients LONGTEXT NULL,
    serving_info VARCHAR(255) NULL,
    allergens LONGTEXT NULL,
    precautions LONGTEXT NULL,
    source_url VARCHAR(500) NULL,
    verified_at VARCHAR(40) NULL,
    updated_at VARCHAR(40) NOT NULL,
    CONSTRAINT fk_product_compositions_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS discounts (
    rules JSON NULL,
    code VARCHAR(100) PRIMARY KEY,
    type VARCHAR(20) NOT NULL,
    value DECIMAL(12,2) NOT NULL,
    note VARCHAR(500) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at VARCHAR(40) NOT NULL,
    updated_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(120) NULL,
    last_name VARCHAR(120) NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(120) NULL,
    address1 VARCHAR(255) NULL,
    address2 VARCHAR(255) NULL,
    city VARCHAR(120) NULL,
    country VARCHAR(120) NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at VARCHAR(40) NOT NULL,
    updated_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(190) PRIMARY KEY,
    applied_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at VARCHAR(40) NULL,
    created_at VARCHAR(40) NOT NULL,
    updated_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sessions (
    token_hash VARCHAR(120) PRIMARY KEY,
    role VARCHAR(20) NOT NULL,
    customer_id BIGINT NULL,
    expires_at BIGINT NOT NULL,
    created_at VARCHAR(40) NOT NULL,
    CONSTRAINT fk_sessions_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    delivery_snapshot JSON NULL,
    promotion_snapshot JSON NULL,
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(80) UNIQUE,
    customer_id BIGINT NULL,
    first_name VARCHAR(120) NOT NULL,
    last_name VARCHAR(120) NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(120) NOT NULL,
    address1 VARCHAR(255) NOT NULL,
    address2 VARCHAR(255) NULL,
    city VARCHAR(120) NULL,
    country VARCHAR(120) NULL,
    market_id VARCHAR(120) NOT NULL,
    discount_code VARCHAR(100) NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_bv DECIMAL(12,2) NOT NULL DEFAULT 0,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    contains_quote TINYINT(1) NOT NULL DEFAULT 0,
    status VARCHAR(40) NOT NULL DEFAULT 'nouvelle',
    notes TEXT NULL,
    created_at VARCHAR(40) NOT NULL,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    product_id VARCHAR(180) NULL,
    product_name VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(12,2) NULL,
    line_total DECIMAL(12,2) NULL,
    bv DECIMAL(12,2) NULL,
    line_bv DECIMAL(12,2) NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_activity (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT NOT NULL,
    action VARCHAR(120) NOT NULL,
    details TEXT NULL,
    created_at VARCHAR(40) NOT NULL,
    CONSTRAINT fk_customer_activity_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customer_favorites (
    customer_id BIGINT NOT NULL,
    product_id VARCHAR(180) NOT NULL,
    created_at VARCHAR(40) NOT NULL,
    PRIMARY KEY (customer_id, product_id),
    CONSTRAINT fk_customer_favorites_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_favorites_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS formation_inscriptions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(120) NOT NULL,
    training_type VARCHAR(255) NOT NULL,
    message TEXT NULL,
    created_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS consultations_bzzworld (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    phone VARCHAR(120) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    preferred_date VARCHAR(120) NULL,
    preferred_format VARCHAR(120) NULL,
    message TEXT NULL,
    created_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS testimonials (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(120) NOT NULL,
    city VARCHAR(120) NULL,
    rating TINYINT NOT NULL DEFAULT 5,
    message TEXT NOT NULL,
    approved TINYINT(1) NOT NULL DEFAULT 0,
    created_at VARCHAR(40) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notification_outbox (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(80) NOT NULL,
    payload LONGTEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    attempts INT NOT NULL DEFAULT 0,
    available_at BIGINT NOT NULL,
    created_at VARCHAR(40) NOT NULL,
    processed_at VARCHAR(40) NULL,
    last_error TEXT NULL,
    INDEX idx_notification_outbox_pending (status, available_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS testimonial_publication_consents (
    testimonial_id BIGINT PRIMARY KEY,
    accepted_at VARCHAR(40) NOT NULL,
    policy_version VARCHAR(40) NOT NULL,
    CONSTRAINT fk_testimonial_consent FOREIGN KEY (testimonial_id) REFERENCES testimonials(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
