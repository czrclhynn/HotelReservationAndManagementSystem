-- Run once in a new database with a schema-owner account.
CREATE DATABASE IF NOT EXISTS hotel_reservation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_reservation;

CREATE TABLE guests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    CONSTRAINT chk_guest_name CHECK (CHAR_LENGTH(TRIM(full_name)) > 0)
) ENGINE=InnoDB;

CREATE TABLE rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(12) NOT NULL UNIQUE,
    room_type VARCHAR(40) NOT NULL,
    capacity TINYINT UNSIGNED NOT NULL,
    nightly_rate DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_room_number CHECK (CHAR_LENGTH(TRIM(room_number)) > 0),
    CONSTRAINT chk_room_type CHECK (CHAR_LENGTH(TRIM(room_type)) > 0),
    CONSTRAINT chk_room_capacity CHECK (capacity > 0),
    CONSTRAINT chk_room_rate CHECK (nightly_rate >= 0)
) ENGINE=InnoDB;

CREATE TABLE reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    guest_id INT UNSIGNED NOT NULL,
    room_id INT UNSIGNED NOT NULL,
    arrival DATE NOT NULL,
    departure DATE NOT NULL,
    party_size TINYINT UNSIGNED NOT NULL,
    booked_nightly_rate DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reservation_guest FOREIGN KEY (guest_id) REFERENCES guests (id),
    CONSTRAINT fk_reservation_room FOREIGN KEY (room_id) REFERENCES rooms (id),
    CONSTRAINT chk_reservation_dates CHECK (departure > arrival),
    CONSTRAINT chk_reservation_party CHECK (party_size > 0),
    CONSTRAINT chk_reservation_rate CHECK (booked_nightly_rate >= 0),
    INDEX idx_reservations_overlap (room_id, status, arrival, departure)
) ENGINE=InnoDB;

CREATE TABLE reservation_audit (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    previous_status VARCHAR(16) NULL,
    new_status VARCHAR(16) NOT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_reservation FOREIGN KEY (reservation_id) REFERENCES reservations (id)
) ENGINE=InnoDB;
