-- {PK} se nadomesti glede na gonilnik (SQLite / MySQL)
CREATE TABLE IF NOT EXISTS users (
    id {PK},
    role VARCHAR(20) NOT NULL DEFAULT 'client',
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    company VARCHAR(190) NULL,
    phone VARCHAR(40) NULL,
    address VARCHAR(255) NULL,
    city VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    zip VARCHAR(20) NULL,
    country CHAR(2) NULL,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS registrars (
    id {PK},
    driver VARCHAR(40) NOT NULL,
    label VARCHAR(100) NOT NULL,
    credentials TEXT NULL,
    sandbox TINYINT NOT NULL DEFAULT 1,
    enabled TINYINT NOT NULL DEFAULT 0,
    is_default TINYINT NOT NULL DEFAULT 0,
    last_test_ok TINYINT NULL,
    last_test_at DATETIME NULL,
    last_test_message VARCHAR(500) NULL,
    created_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS tlds (
    id {PK},
    tld VARCHAR(40) NOT NULL UNIQUE,
    registrar_id INTEGER NULL REFERENCES registrars(id) ON DELETE SET NULL,
    register_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    renew_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    transfer_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    enabled TINYINT NOT NULL DEFAULT 1,
    featured TINYINT NOT NULL DEFAULT 0
);

CREATE TABLE IF NOT EXISTS domains (
    id {PK},
    user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
    registrar_id INTEGER NULL REFERENCES registrars(id) ON DELETE SET NULL,
    name VARCHAR(253) NOT NULL UNIQUE,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    registered_at DATE NULL,
    expires_at DATE NULL,
    auto_renew TINYINT NOT NULL DEFAULT 0,
    locked TINYINT NOT NULL DEFAULT 1,
    nameservers TEXT NULL,
    order_id VARCHAR(100) NULL,
    notes TEXT NULL,
    last_synced_at DATETIME NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_domains_user ON domains(user_id);
CREATE INDEX IF NOT EXISTS idx_domains_expires ON domains(expires_at);

CREATE TABLE IF NOT EXISTS transactions (
    id {PK},
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    domain_id INTEGER NULL REFERENCES domains(id) ON DELETE SET NULL,
    type VARCHAR(20) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    balance_after DECIMAL(12,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_tx_user ON transactions(user_id);

CREATE TABLE IF NOT EXISTS activity_log (
    id {PK},
    user_id INTEGER NULL,
    domain_id INTEGER NULL,
    action VARCHAR(60) NOT NULL,
    description VARCHAR(500) NOT NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_log_created ON activity_log(created_at);

CREATE TABLE IF NOT EXISTS settings (
    name VARCHAR(100) PRIMARY KEY,
    value TEXT NULL
);

CREATE TABLE IF NOT EXISTS payments (
    id {PK},
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    provider VARCHAR(20) NOT NULL,
    provider_ref VARCHAR(190) NOT NULL UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL,
    paid_at DATETIME NULL
);
CREATE INDEX IF NOT EXISTS idx_payments_user ON payments(user_id);

CREATE TABLE IF NOT EXISTS notifications (
    id {PK},
    user_id INTEGER NULL,
    domain_id INTEGER NULL,
    kind VARCHAR(40) NOT NULL,
    ref VARCHAR(190) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    status VARCHAR(20) NOT NULL,
    error VARCHAR(500) NULL,
    created_at DATETIME NOT NULL
);
