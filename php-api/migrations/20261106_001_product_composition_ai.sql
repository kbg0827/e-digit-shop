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
