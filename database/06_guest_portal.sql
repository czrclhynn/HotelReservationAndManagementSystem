USE hotel_reservation;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('guest','admin') NOT NULL DEFAULT 'guest',
    guest_id INT UNSIGNED NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guest_id) REFERENCES guests(id),
    CHECK ((role = 'guest' AND guest_id IS NOT NULL) OR (role = 'admin' AND guest_id IS NULL))
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL DEFAULT '',
    capacity TINYINT UNSIGNED NOT NULL CHECK (capacity > 0),
    nightly_rate DECIMAL(10,2) NOT NULL CHECK (nightly_rate >= 0)
) ENGINE=InnoDB;

ALTER TABLE rooms
    ADD COLUMN IF NOT EXISTS room_type_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS floor SMALLINT NULL,
    ADD COLUMN IF NOT EXISTS service_status ENUM('available','maintenance') NOT NULL DEFAULT 'available';

DELIMITER $$
BEGIN NOT ATOMIC
    IF EXISTS (SELECT 1 FROM information_schema.COLUMNS
               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rooms' AND COLUMN_NAME = 'room_type') THEN
        -- Preserve existing per-room prices and capacities when a legacy type has multiple variants.
        INSERT INTO room_types (name, capacity, nightly_rate)
        SELECT IF(variant = 1, room_type, CONCAT(room_type, ' (', capacity, ' guests, PHP ', nightly_rate, ')')),
               capacity, nightly_rate
        FROM (
            SELECT room_type, capacity, nightly_rate,
                   ROW_NUMBER() OVER (PARTITION BY room_type ORDER BY capacity, nightly_rate) AS variant
            FROM (SELECT DISTINCT room_type, capacity, nightly_rate FROM rooms) AS legacy
        ) AS types
        ON DUPLICATE KEY UPDATE name = VALUES(name);

        UPDATE rooms AS r
        JOIN room_types AS t ON t.name IN (r.room_type, CONCAT(r.room_type, ' (', r.capacity, ' guests, PHP ', r.nightly_rate, ')'))
                              AND t.capacity = r.capacity AND t.nightly_rate = r.nightly_rate
        SET r.room_type_id = t.id
        WHERE r.room_type_id IS NULL;

        ALTER TABLE rooms MODIFY room_type_id INT UNSIGNED NOT NULL,
            ADD CONSTRAINT fk_room_type FOREIGN KEY (room_type_id) REFERENCES room_types(id),
            DROP CONSTRAINT chk_room_type, DROP CONSTRAINT chk_room_capacity, DROP CONSTRAINT chk_room_rate,
            DROP COLUMN room_type, DROP COLUMN capacity, DROP COLUMN nightly_rate;
    END IF;
END$$
DELIMITER ;

CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    recorded_by INT UNSIGNED NOT NULL,
    request_token CHAR(64) CHARACTER SET ascii NOT NULL UNIQUE,
    amount DECIMAL(16,2) NOT NULL CHECK (amount > 0),
    method ENUM('card','cash','bank_transfer') NOT NULL,
    status ENUM('success','failed') NOT NULL,
    paid_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id),
    FOREIGN KEY (recorded_by) REFERENCES users(id),
    INDEX idx_payments_reservation (reservation_id, status)
) ENGINE=InnoDB;

CREATE OR REPLACE VIEW v_room_catalogue AS
SELECT r.id, r.room_number, r.room_type_id, t.name AS room_type, t.description,
       t.capacity, t.nightly_rate, r.floor, r.service_status,
       CASE WHEN r.service_status = 'maintenance' THEN 'maintenance'
            WHEN EXISTS (SELECT 1 FROM reservations AS stay WHERE stay.room_id = r.id AND stay.status = 'checked_in')
            THEN 'occupied' ELSE 'available' END AS room_status
FROM rooms AS r JOIN room_types AS t ON t.id = r.room_type_id;

CREATE OR REPLACE VIEW v_reservation_report AS
SELECT r.id, r.guest_id, g.full_name AS guest_name, rm.room_number, r.arrival, r.departure,
       r.party_size, r.status, r.booked_nightly_rate,
       DATEDIFF(r.departure, r.arrival) * r.booked_nightly_rate AS estimated_stay_total
FROM reservations AS r
JOIN guests AS g ON g.id = r.guest_id
JOIN rooms AS rm ON rm.id = r.room_id;

DELIMITER $$
CREATE OR REPLACE PROCEDURE book_room(
    IN p_guest_id INT UNSIGNED, IN p_room_id INT UNSIGNED, IN p_arrival DATE,
    IN p_departure DATE, IN p_party_size TINYINT UNSIGNED, OUT p_reservation_id INT UNSIGNED
)
BEGIN
    DECLARE v_capacity TINYINT UNSIGNED DEFAULT NULL;
    DECLARE v_service VARCHAR(16);
    DECLARE v_rate DECIMAL(10,2);
    DECLARE v_conflict INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET p_reservation_id = NULL;
    START TRANSACTION;
    IF p_arrival IS NULL OR p_departure IS NULL OR p_arrival < CURRENT_DATE()
        OR p_departure <= p_arrival THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Choose an arrival today or later and a departure after arrival.';
    END IF;

    -- One booking at a time per room, even when it has zero reservations.
    BEGIN
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_capacity = NULL;
        SELECT t.capacity, t.nightly_rate, r.service_status INTO v_capacity, v_rate, v_service
        FROM rooms AS r JOIN room_types AS t ON t.id = r.room_type_id
        WHERE r.id = p_room_id FOR UPDATE;
    END;
    IF v_capacity IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected room does not exist.';
    END IF;
    IF v_service = 'maintenance' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This room is out of service.';
    END IF;
    IF p_party_size IS NULL OR p_party_size < 1 OR p_party_size > v_capacity THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Party size must be within room capacity.';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM guests WHERE id = p_guest_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected guest does not exist.';
    END IF;

    BEGIN
        DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_conflict = NULL;
        SELECT id INTO v_conflict FROM reservations
        WHERE room_id = p_room_id AND status IN ('pending', 'confirmed', 'checked_in')
          AND arrival < p_departure AND departure > p_arrival
        LIMIT 1 FOR UPDATE;
    END;
    IF v_conflict IS NOT NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This room is already reserved for those dates.';
    END IF;

    INSERT INTO reservations (guest_id, room_id, arrival, departure, party_size, booked_nightly_rate)
    VALUES (p_guest_id, p_room_id, p_arrival, p_departure, p_party_size, v_rate);
    SET p_reservation_id = LAST_INSERT_ID();
    COMMIT;
END$$

CREATE OR REPLACE PROCEDURE change_reservation_status(IN p_id INT UNSIGNED, IN p_status VARCHAR(16))
BEGIN
    DECLARE v_service VARCHAR(16);
    DECLARE v_room INT UNSIGNED;
    DECLARE v_status VARCHAR(16) DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_status = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    IF p_status = 'checked_in' THEN
        SELECT room_id INTO v_room FROM reservations WHERE id = p_id;
        SELECT service_status INTO v_service FROM rooms WHERE id = v_room FOR UPDATE;
        IF v_service = 'maintenance' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This room is out of service.';
        END IF;
    END IF;
    SELECT status INTO v_status FROM reservations WHERE id = p_id FOR UPDATE;
    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The reservation does not exist.';
    END IF;
    IF p_status IS NULL OR p_status NOT IN ('confirmed', 'cancelled', 'checked_in', 'checked_out')
       OR p_status = v_status THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Choose a new reservation status.';
    END IF;
    UPDATE reservations SET status = p_status WHERE id = p_id;
    COMMIT;
END$$

CREATE OR REPLACE PROCEDURE record_mock_payment(
    IN p_actor INT UNSIGNED, IN p_reservation INT UNSIGNED, IN p_token CHAR(64),
    IN p_amount DECIMAL(16,2), IN p_method VARCHAR(16), IN p_status VARCHAR(8)
)
proc: BEGIN
    DECLARE v_total DECIMAL(16,2) DEFAULT NULL;
    DECLARE v_paid DECIMAL(16,2);
    DECLARE v_status VARCHAR(16);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT DATEDIFF(r.departure, r.arrival) * r.booked_nightly_rate, r.status
    INTO v_total, v_status
    FROM reservations AS r JOIN users AS u ON u.id = p_actor
    WHERE r.id = p_reservation AND (u.role = 'admin' OR u.guest_id = r.guest_id)
    FOR UPDATE;

    IF v_total IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Reservation not found.';
    END IF;
    IF EXISTS (SELECT 1 FROM payments WHERE request_token = p_token AND reservation_id = p_reservation
               AND recorded_by = p_actor AND amount = p_amount AND method = p_method AND status = p_status) THEN
        COMMIT;
        LEAVE proc;
    END IF;
    SELECT COALESCE(SUM(amount), 0) INTO v_paid FROM payments
    WHERE reservation_id = p_reservation AND status = 'success' FOR UPDATE;
    IF v_status = 'cancelled' OR p_amount IS NULL OR p_amount <= 0 OR p_amount > v_total - v_paid THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment must be within the remaining balance on an active or completed reservation.';
    END IF;
    INSERT INTO payments (reservation_id, recorded_by, request_token, amount, method, status)
    VALUES (p_reservation, p_actor, p_token, p_amount, p_method, p_status);
    COMMIT;
END$$
DELIMITER ;
