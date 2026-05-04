-- migrations/001_create_company_discounts.sql
-- Run with: mysql -u root -p demo_db < migrations/001_create_company_discounts.sql

CREATE TABLE IF NOT EXISTS company_discounts
(
    id               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    product_id       INT UNSIGNED    NOT NULL COMMENT 'FK → products.id',
    company_id       INT UNSIGNED    NOT NULL COMMENT 'FK → companies.id',
    discount_percent DECIMAL(5, 2)   NOT NULL COMMENT 'Discount in percent, 0–100',
    valid_from       DATE            NULL     COMMENT 'NULL = valid from the beginning',
    valid_to         DATE            NULL     COMMENT 'NULL = valid indefinitely',
    created_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                              ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_company_discounts
        PRIMARY KEY (id),

    CONSTRAINT chk_discount_range
        CHECK (discount_percent BETWEEN 0 AND 100),

    CONSTRAINT chk_valid_date_order
        CHECK (valid_from IS NULL OR valid_to IS NULL OR valid_from <= valid_to),

    -- Speeds up the MAX(discount_percent) query in DiscountRepository
    INDEX idx_product_company_date (product_id, company_id, valid_from, valid_to),

    CONSTRAINT fk_cd_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    CONSTRAINT fk_cd_company
        FOREIGN KEY (company_id) REFERENCES companies (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Company-specific product discounts with optional validity window';

-- ----------------------------------------------------------------------------
-- Seed data for development / demo
-- ----------------------------------------------------------------------------

INSERT INTO company_discounts (product_id, company_id, discount_percent, valid_from, valid_to)
VALUES
    -- Acme Corp gets 15 % off Product A, permanently
    (1, 42, 15.00, NULL, NULL),

    -- Acme Corp gets an extra 20 % off Product A during a seasonal campaign
    (1, 42, 20.00, '2026-11-01', '2026-12-31'),

    -- Beta Ltd gets 10 % off Product A
    (1, 7,  10.00, NULL, NULL),

    -- Acme Corp gets 5 % off Product B
    (2, 42,  5.00, NULL, NULL);
