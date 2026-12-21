-- Pechpunt – databaseschema
-- Importeer dit eerst (phpMyAdmin → Importeren), daarna seed.sql.

CREATE DATABASE IF NOT EXISTS pechpunt CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pechpunt;

DROP TABLE IF EXISTS invoices, calls, tow_trucks, vehicles, subscriptions, users;

CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(255) NOT NULL UNIQUE,
    password      VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'pechverhelper', 'klant') NOT NULL,
    firstname     VARCHAR(100) NOT NULL,
    lastname      VARCHAR(100) NOT NULL,
    phone         VARCHAR(30)  NULL,
    street        VARCHAR(150) NULL,
    number        VARCHAR(10)  NULL,
    zip           VARCHAR(10)  NULL,
    city          VARCHAR(100) NULL,
    is_available  TINYINT(1)   NOT NULL DEFAULT 0, -- enkel voor pechverhelpers
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE subscriptions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    start_date  DATE NULL,
    end_date    DATE NULL,
    status      ENUM('niet_actief', 'actief', 'opgezegd', 'verlopen') NOT NULL DEFAULT 'niet_actief',
    price_excl  DECIMAL(8,2) NOT NULL DEFAULT 200.00,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE vehicles (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    user_id  INT NOT NULL,
    plate    VARCHAR(20)  NOT NULL,
    brand    VARCHAR(50)  NOT NULL,
    model    VARCHAR(50)  NOT NULL,
    year     SMALLINT     NULL,
    fuel     ENUM('benzine', 'diesel', 'elektrisch', 'hybride') NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE tow_trucks (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    plate        VARCHAR(20) NOT NULL,
    brand        VARCHAR(50) NOT NULL,
    model        VARCHAR(50) NOT NULL,
    max_load_kg  INT NULL,
    type         ENUM('dieplader', 'wiellift', 'sleephaak', 'bergingskraan') NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE calls (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    customer_id   INT NOT NULL,
    vehicle_id    INT NOT NULL,
    driver_id     INT NULL,
    problem_type  VARCHAR(50)  NOT NULL,
    description   TEXT         NULL,
    photo         VARCHAR(255) NULL, -- bestandsnaam in uploads/ (optioneel)
    location      VARCHAR(255) NOT NULL,
    status        ENUM('nieuw', 'toegewezen', 'onderweg', 'ter_plaatse', 'afgesloten', 'geannuleerd') NOT NULL DEFAULT 'nieuw',
    resolution    ENUM('hersteld', 'getakeld', 'niet_opgelost') NULL,
    notes         TEXT NULL,
    is_extra      TINYINT(1) NOT NULL DEFAULT 0, -- 4e oproep of later = €80
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_at   DATETIME NULL,
    arrived_at    DATETIME NULL,
    closed_at     DATETIME NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (vehicle_id)  REFERENCES vehicles(id),
    FOREIGN KEY (driver_id)   REFERENCES users(id)
);

CREATE TABLE invoices (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    call_id       INT NULL,
    type          ENUM('abonnement', 'extra_oproep') NOT NULL,
    amount_excl   DECIMAL(8,2) NOT NULL,
    vat           DECIMAL(8,2) NOT NULL,
    status        ENUM('open', 'betaald') NOT NULL DEFAULT 'open',
    invoice_date  DATE NOT NULL,
    due_date      DATE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (call_id) REFERENCES calls(id)
);
