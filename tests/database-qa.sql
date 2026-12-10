-- Select the disposable QA database before running these read-only checks.
-- Run after the application tests to compare stored records with HTTP results.
SELECT 'schema' AS check_name,
       (SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE') AS tables_count,
       (SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()) AS views_count,
       (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()) AS routines_count,
       (SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()) AS triggers_count,
       (SELECT COUNT(*) FROM information_schema.REFERENTIAL_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()) AS foreign_keys_count;

SELECT 'overlaps' AS check_name, COUNT(*) AS violations
FROM reservations AS first_stay
JOIN reservations AS second_stay ON second_stay.room_id = first_stay.room_id
    AND second_stay.id > first_stay.id
    AND second_stay.arrival < first_stay.departure
    AND second_stay.departure > first_stay.arrival
WHERE first_stay.status IN ('pending', 'confirmed', 'checked_in')
  AND second_stay.status IN ('pending', 'confirmed', 'checked_in');

SELECT 'missing_initial_audit' AS check_name, COUNT(*) AS violations
FROM reservations AS r
WHERE NOT EXISTS (
    SELECT 1 FROM reservation_audit AS a
    WHERE a.reservation_id = r.id AND a.previous_status IS NULL AND a.new_status = 'pending'
);

SELECT 'payment_balance' AS check_name, COUNT(*) AS violations
FROM v_reservation_report AS r
JOIN (
    SELECT reservation_id, SUM(amount) AS paid
    FROM payments WHERE status = 'success' GROUP BY reservation_id
) AS p ON p.reservation_id = r.id AND p.paid > r.estimated_stay_total;

SELECT 'report' AS check_name, r.guest_name, r.room_number, r.status, r.estimated_stay_total,
       COALESCE(p.paid, 0) AS paid, COALESCE(p.failed, 0) AS failed,
       (SELECT GROUP_CONCAT(a.new_status ORDER BY a.id) FROM reservation_audit AS a
        WHERE a.reservation_id = r.id) AS audit_history
FROM v_reservation_report AS r
JOIN users AS u ON u.guest_id = r.guest_id
LEFT JOIN (
    SELECT reservation_id, SUM(IF(status = 'success', amount, 0)) AS paid,
           SUM(IF(status = 'failed', amount, 0)) AS failed
    FROM payments GROUP BY reservation_id
) AS p ON p.reservation_id = r.id
WHERE u.role = 'guest' AND u.email LIKE 'qa-%@example.test'
  AND r.guest_name IN ('QA Solo', 'QA Cancel', 'QA Adjacent', 'QA Family')
ORDER BY r.guest_name;
