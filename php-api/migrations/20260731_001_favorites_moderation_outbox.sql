CREATE TABLE IF NOT EXISTS customer_favorites (
    customer_id BIGINT NOT NULL,
    product_id VARCHAR(180) NOT NULL,
    created_at VARCHAR(40) NOT NULL,
    PRIMARY KEY (customer_id, product_id),
    CONSTRAINT fk_customer_favorites_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_customer_favorites_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE testimonials
    MODIFY approved TINYINT(1) NOT NULL DEFAULT 0;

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
