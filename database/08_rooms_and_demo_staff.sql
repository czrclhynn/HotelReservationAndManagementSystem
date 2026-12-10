USE hotel_reservation;
START TRANSACTION;

-- 48-room inventory across four floors and five room types. Preserve existing rates,
-- room assignments and service status on repeated imports.
INSERT IGNORE INTO room_types (name, description, capacity, nightly_rate) VALUES
    ('Standard', 'Queen bed, garden or courtyard view.', 2, 1800.00),
    ('Twin', 'Two single beds, courtyard view.', 2, 2000.00),
    ('Deluxe', 'King bed, sitting area and balcony.', 3, 2600.00),
    ('Family', 'Two double beds and a sofa bed.', 5, 3900.00),
    ('Suite', 'Separate living room and king bedroom.', 4, 5500.00);

INSERT IGNORE INTO rooms (room_number, room_type_id, floor, service_status) VALUES
    ('101', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('102', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('103', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('104', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('105', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('106', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('107', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('108', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'maintenance'),
    ('109', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('110', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('111', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('112', (SELECT id FROM room_types WHERE name = 'Standard'), 1, 'available'),
    ('113', (SELECT id FROM room_types WHERE name = 'Twin'), 1, 'available'),
    ('114', (SELECT id FROM room_types WHERE name = 'Twin'), 1, 'available'),
    ('115', (SELECT id FROM room_types WHERE name = 'Twin'), 1, 'available'),
    ('116', (SELECT id FROM room_types WHERE name = 'Twin'), 1, 'available'),
    ('201', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('202', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('203', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'maintenance'),
    ('204', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('205', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('206', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('207', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('208', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('209', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('210', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('211', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('212', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('213', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('214', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('215', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('216', (SELECT id FROM room_types WHERE name = 'Deluxe'), 2, 'available'),
    ('301', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('302', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('303', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('304', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('305', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('306', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('307', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('308', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('309', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('310', (SELECT id FROM room_types WHERE name = 'Family'), 3, 'available'),
    ('401', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available'),
    ('402', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available'),
    ('403', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available'),
    ('404', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available'),
    ('405', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available'),
    ('406', (SELECT id FROM room_types WHERE name = 'Suite'), 4, 'available');

-- The original demo rooms predate the floor column. Fill only missing demo floors.
UPDATE rooms SET floor = CASE room_number WHEN '101' THEN 1 WHEN '202' THEN 2 WHEN '301' THEN 3 END
WHERE floor IS NULL AND room_number IN ('101', '202', '301');

-- DEMO ONLY: front-desk account for local testing (sign in at staff-login.php).
-- Password: DeskDemo-2026!  Delete this account or change its password before any real use,
-- and create real staff with scripts/create-admin.php.
INSERT IGNORE INTO users (email, full_name, password_hash, role)
VALUES ('frontdesk@hotel.test', 'Front Desk Demo', '$2y$10$jeAMdHzHJt1E3nbA4TDa.eLbx4SClN0gZdUFzkgAMPsB7njkoHCCS', 'admin');
COMMIT;
