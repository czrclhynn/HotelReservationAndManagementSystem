USE hotel_reservation;

CREATE VIEW v_reservation_report AS
SELECT r.id, g.full_name AS guest_name, rm.room_number, r.arrival, r.departure,
       r.party_size, r.status, r.booked_nightly_rate,
       DATEDIFF(r.departure, r.arrival) * r.booked_nightly_rate AS estimated_stay_total
FROM reservations AS r
INNER JOIN guests AS g ON g.id = r.guest_id
INNER JOIN rooms AS rm ON rm.id = r.room_id;

DELIMITER $$

CREATE PROCEDURE book_room(
    IN p_guest_id INT UNSIGNED, IN p_room_id INT UNSIGNED, IN p_arrival DATE,
    IN p_departure DATE, IN p_party_size TINYINT UNSIGNED, OUT p_reservation_id INT UNSIGNED
)
BEGIN
    DECLARE v_capacity TINYINT UNSIGNED DEFAULT NULL;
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
        SELECT capacity, nightly_rate INTO v_capacity, v_rate
        FROM rooms WHERE id = p_room_id FOR UPDATE;
    END;
    IF v_capacity IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'The selected room does not exist.';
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

CREATE PROCEDURE change_reservation_status(IN p_id INT UNSIGNED, IN p_status VARCHAR(16))
BEGIN
    DECLARE v_status VARCHAR(16) DEFAULT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_status = NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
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

CREATE TRIGGER reservations_guard_status BEFORE UPDATE ON reservations
FOR EACH ROW
BEGIN
    IF NEW.guest_id <> OLD.guest_id OR NEW.room_id <> OLD.room_id
        OR NEW.arrival <> OLD.arrival OR NEW.departure <> OLD.departure
        OR NEW.party_size <> OLD.party_size OR NEW.booked_nightly_rate <> OLD.booked_nightly_rate THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cancel and rebook to change stay details.';
    END IF;
    IF NEW.status <> OLD.status THEN
        IF NOT ((OLD.status = 'pending' AND NEW.status IN ('confirmed','cancelled'))
            OR (OLD.status = 'confirmed' AND NEW.status IN ('cancelled','checked_in'))
            OR (OLD.status = 'checked_in' AND NEW.status = 'checked_out')) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'That reservation status change is invalid.';
        END IF;
        IF NEW.status = 'confirmed' AND CURRENT_DATE() >= OLD.departure THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This reservation is already past its stay dates.';
        END IF;
        IF NEW.status = 'checked_in' AND (CURRENT_DATE() < OLD.arrival OR CURRENT_DATE() >= OLD.departure) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Check-in is allowed during the reserved dates.';
        END IF;
    END IF;
END$$

CREATE TRIGGER reservations_audit_insert AFTER INSERT ON reservations
FOR EACH ROW
BEGIN
    INSERT INTO reservation_audit (reservation_id, previous_status, new_status)
    VALUES (NEW.id, NULL, NEW.status);
END$$

CREATE TRIGGER reservations_audit_update AFTER UPDATE ON reservations
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO reservation_audit (reservation_id, previous_status, new_status)
        VALUES (NEW.id, OLD.status, NEW.status);
    END IF;
END$$

DELIMITER ;
