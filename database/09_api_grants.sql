USE hotel_reservation;

-- Optional, for the JSON API: lets staff delete a guest who has no reservations and no account.
-- Run as the schema owner. If skipped, DELETE /api/guests/{id} answers 403 and everything else still works.
GRANT DELETE ON hotel_reservation.guests TO 'hotel_app'@'127.0.0.1';
