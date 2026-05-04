-- migrations/002_create_companies_and_products.sql
-- Run with: mysql -u root -p demo_db < migrations/002_create_companies_and_products.sql
-- NOTE: run this BEFORE 001_create_company_discounts.sql (foreign keys depend on these tables)

CREATE TABLE IF NOT EXISTS companies
(
    id                  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name                VARCHAR(255)    NOT NULL,
    registration_number VARCHAR(50)     NOT NULL,
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                                 ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_companies
        PRIMARY KEY (id),

    CONSTRAINT uq_companies_registration
        UNIQUE (registration_number)

) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'B2B client companies';

CREATE TABLE IF NOT EXISTS products
(
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name       VARCHAR(255)    NOT NULL,
    base_price DECIMAL(10, 2)  NOT NULL COMMENT 'Price before any discount',
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT pk_products
        PRIMARY KEY (id),

    CONSTRAINT chk_product_price
        CHECK (base_price >= 0)

) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Product catalogue';

-- ----------------------------------------------------------------------------
-- Seed data for development / demo
-- ----------------------------------------------------------------------------

INSERT INTO companies (id, name, registration_number)
VALUES
    (42, 'Acme Corp',  'ACME-001'),
    (7,  'Beta Ltd',   'BETA-007');

INSERT INTO products (id, name, base_price)
VALUES
    (1, 'Product A', 100.00),
    (2, 'Product B', 200.00);
