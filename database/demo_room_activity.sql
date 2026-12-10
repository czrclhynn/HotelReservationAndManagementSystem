-- Documentation demo: room inventory and active reservations by room type.
SELECT
    rt.name AS room_type,
    COUNT(DISTINCT rm.id) AS total_rooms,
    COUNT(DISTINCT stay.room_id) AS rooms_with_active_reservations,
    COUNT(stay.id) AS active_reservations
FROM hotel_reservation.rooms AS rm
INNER JOIN hotel_reservation.room_types AS rt ON rt.id = rm.room_type_id
LEFT JOIN hotel_reservation.reservations AS stay
    ON stay.room_id = rm.id
    AND stay.status IN ('pending', 'confirmed', 'checked_in')
GROUP BY rt.id, rt.name
ORDER BY rt.name;
