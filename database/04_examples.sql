USE hotel_reservation;
SET time_zone = '+08:00';

-- INNER JOIN: distinguish each active booking by guest and room.
SELECT r.id, g.full_name, rm.room_number, r.arrival, r.departure, r.status
FROM reservations AS r
INNER JOIN guests AS g ON g.id = r.guest_id
INNER JOIN rooms AS rm ON rm.id = r.room_id
WHERE r.status IN ('pending', 'confirmed', 'checked_in')
ORDER BY r.arrival, rm.room_number;

-- LEFT JOIN: count active bookings for every room, including empty rooms.
SELECT rm.room_number, COUNT(r.id) AS active_bookings
FROM rooms AS rm
LEFT JOIN reservations AS r ON r.room_id = rm.id
    AND r.status IN ('pending', 'confirmed', 'checked_in')
GROUP BY rm.id, rm.room_number
ORDER BY rm.room_number;

-- Correlated subquery: find rooms free for tonight.
SELECT rm.room_number, rm.room_type, rm.capacity, rm.nightly_rate
FROM v_room_catalogue AS rm
WHERE rm.service_status = 'available' AND NOT EXISTS (
    SELECT 1 FROM reservations AS r
    WHERE r.room_id = rm.id AND r.status IN ('pending', 'confirmed', 'checked_in')
      AND r.arrival < CURRENT_DATE() + INTERVAL 1 DAY AND r.departure > CURRENT_DATE()
)
ORDER BY rm.room_number;

-- Report using the same view as the web dashboard.
SELECT * FROM v_reservation_report ORDER BY arrival, id;
