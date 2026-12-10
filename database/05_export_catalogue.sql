USE hotel_reservation;

-- Run as an administrator with FILE privilege. The destination is on the server.
-- Use SHOW VARIABLES LIKE 'secure_file_priv'; and adjust the destination if set.
-- The named file must not already exist.
SELECT room_number, room_type, capacity, nightly_rate
INTO OUTFILE 'hotel_reservation/room_catalogue.csv'
CHARACTER SET utf8mb4
FIELDS TERMINATED BY ',' OPTIONALLY ENCLOSED BY '"' ESCAPED BY '"'
LINES TERMINATED BY '\r\n'
FROM v_room_catalogue
ORDER BY room_number;
