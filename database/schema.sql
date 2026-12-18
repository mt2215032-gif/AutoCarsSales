-- AutoCarsSales — MySQL schema
-- Usage: mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS autocarssales CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autocarssales;

DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS cars;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS offices;

CREATE TABLE offices (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(120) NOT NULL,
    city        VARCHAR(80)  NOT NULL,
    country     VARCHAR(80)  NOT NULL,
    address     VARCHAR(255) NOT NULL,
    phone       VARCHAR(40)  NULL,
    email       VARCHAR(120) NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_offices_country (country)
) ENGINE=InnoDB;

CREATE TABLE users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(160) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    phone          VARCHAR(40)  NULL,
    country        VARCHAR(80)  NULL,
    license_number VARCHAR(60)  NULL,
    role           ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE cars (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    office_id     INT UNSIGNED NOT NULL,
    make          VARCHAR(60)  NOT NULL,
    model         VARCHAR(60)  NOT NULL,
    year          SMALLINT UNSIGNED NOT NULL,
    category      ENUM('Economy','Compact','Sedan','SUV','Luxury','Sports','Van','Electric') NOT NULL,
    transmission  ENUM('Automatic','Manual') NOT NULL,
    fuel_type     ENUM('Petrol','Diesel','Hybrid','Electric') NOT NULL,
    seats         TINYINT UNSIGNED NOT NULL,
    doors         TINYINT UNSIGNED NOT NULL DEFAULT 4,
    color         VARCHAR(40)  NOT NULL,
    mileage       INT UNSIGNED NOT NULL DEFAULT 0,
    plate_number  VARCHAR(20)  NOT NULL UNIQUE,
    daily_rate    DECIMAL(10,2) NOT NULL,
    status        ENUM('available','maintenance','retired') NOT NULL DEFAULT 'available',
    features      VARCHAR(500) NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cars_office FOREIGN KEY (office_id) REFERENCES offices(id),
    INDEX idx_cars_search (category, transmission, fuel_type, seats),
    INDEX idx_cars_make (make, model)
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL,
    car_id            INT UNSIGNED NOT NULL,
    pickup_office_id  INT UNSIGNED NOT NULL,
    return_office_id  INT UNSIGNED NOT NULL,
    start_date        DATE NOT NULL,
    end_date          DATE NOT NULL,
    days              INT UNSIGNED NOT NULL,
    daily_rate        DECIMAL(10,2) NOT NULL,
    one_way_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
    total_amount      DECIMAL(10,2) NOT NULL,
    status            ENUM('pending','confirmed','active','completed','cancelled') NOT NULL DEFAULT 'pending',
    notes             VARCHAR(500) NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_user   FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_bookings_car    FOREIGN KEY (car_id)  REFERENCES cars(id),
    CONSTRAINT fk_bookings_pickup FOREIGN KEY (pickup_office_id) REFERENCES offices(id),
    CONSTRAINT fk_bookings_return FOREIGN KEY (return_office_id) REFERENCES offices(id),
    INDEX idx_bookings_car_dates (car_id, start_date, end_date),
    INDEX idx_bookings_status (status)
) ENGINE=InnoDB;

CREATE TABLE payments (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id   INT UNSIGNED NOT NULL,
    amount       DECIMAL(10,2) NOT NULL,
    method       ENUM('card','cash','bank_transfer') NOT NULL,
    reference    VARCHAR(80) NULL,
    paid_at      DATETIME NOT NULL,
    recorded_by  INT UNSIGNED NULL,
    CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_user    FOREIGN KEY (recorded_by) REFERENCES users(id),
    INDEX idx_payments_paid_at (paid_at)
) ENGINE=InnoDB;
