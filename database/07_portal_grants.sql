USE hotel_reservation;

-- Run as the schema owner after 06_guest_portal.sql.
GRANT SELECT, INSERT ON hotel_reservation.users TO 'hotel_app'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE ON hotel_reservation.room_types TO 'hotel_app'@'127.0.0.1';
GRANT SELECT ON hotel_reservation.v_room_catalogue TO 'hotel_app'@'127.0.0.1';
GRANT SELECT ON hotel_reservation.payments TO 'hotel_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE hotel_reservation.record_mock_payment TO 'hotel_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE hotel_reservation.book_room TO 'hotel_app'@'127.0.0.1';
GRANT EXECUTE ON PROCEDURE hotel_reservation.change_reservation_status TO 'hotel_app'@'127.0.0.1';
