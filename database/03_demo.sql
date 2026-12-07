USE hotel_reservation;

-- Fictional data. Run once, after installing the schema and stored logic.
SET time_zone = '+08:00';
INSERT INTO guests (full_name, email, phone) VALUES
    ('Alex Reyes', 'alex@example.test', '09170000101'),
    ('Sam Santos', 'sam@example.test', NULL);

INSERT INTO rooms (room_number, room_type, capacity, nightly_rate) VALUES
    ('101', 'Standard', 2, 1800.00),
    ('202', 'Deluxe', 3, 2600.00),
    ('301', 'Family', 5, 3900.00);

SET @demo_guest = (SELECT id FROM guests WHERE email = 'alex@example.test');
SET @demo_room = (SELECT id FROM rooms WHERE room_number = '101');
CALL book_room(@demo_guest, @demo_room, CURRENT_DATE(), CURRENT_DATE() + INTERVAL 2 DAY, 2, @demo_booking);
CALL change_reservation_status(@demo_booking, 'confirmed');
