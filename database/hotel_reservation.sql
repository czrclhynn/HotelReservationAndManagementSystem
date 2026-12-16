-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 15, 2026 at 01:18 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `hotel_reservation`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `book_room` (IN `p_guest_id` INT UNSIGNED, IN `p_room_id` INT UNSIGNED, IN `p_arrival` DATE, IN `p_departure` DATE, IN `p_party_size` TINYINT UNSIGNED, OUT `p_reservation_id` INT UNSIGNED)   BEGIN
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

CREATE DEFINER=`root`@`localhost` PROCEDURE `change_reservation_status` (IN `p_id` INT UNSIGNED, IN `p_status` VARCHAR(16))   BEGIN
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

CREATE DEFINER=`root`@`localhost` PROCEDURE `record_mock_payment` (IN `p_actor` INT UNSIGNED, IN `p_reservation` INT UNSIGNED, IN `p_token` CHAR(64), IN `p_amount` DECIMAL(16,2), IN `p_method` VARCHAR(16), IN `p_status` VARCHAR(8))   proc: BEGIN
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

-- --------------------------------------------------------

--
-- Table structure for table `guests`
--

CREATE TABLE `guests` (
  `id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(30) DEFAULT NULL
) ;

--
-- Dumping data for table `guests`
--

INSERT INTO `guests` (`id`, `full_name`, `email`, `phone`) VALUES
(1, 'Jeron Alon', 'jeron.alon@gmail.com', '09170000101'),
(2, 'Sam Santos', 'sam@gmail.com', NULL),
(3, 'Nadia Luntian', 'nadia.luntian@gmail.com', '09170000102'),
(4, 'Pao Amihan', 'pao.amihan@gmail.com', '09170000103');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `reservation_id` int(10) UNSIGNED NOT NULL,
  `recorded_by` int(10) UNSIGNED NOT NULL,
  `request_token` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `amount` decimal(16,2) NOT NULL CHECK (`amount` > 0),
  `method` enum('card','cash','bank_transfer') NOT NULL,
  `status` enum('success','failed') NOT NULL,
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `reservation_id`, `recorded_by`, `request_token`, `amount`, `method`, `status`, `paid_at`) VALUES
(1, 3, 5, 'a980feb454294f668c6ef951e8117bc4211d2bc82c984395b7d469414297f2f1', 500.00, 'cash', 'success', '2026-12-15 11:49:55'),
(2, 4, 6, '8795e63b29bc47bb9d3a967452b18c6a85609418626341218731e1a79d0a2945', 500.00, 'bank_transfer', 'failed', '2026-12-15 11:49:55'),
(3, 4, 6, '12accb1a12364495906e0b16c9090e03479a646cd4f24f80912f952c67966981', 500.00, 'cash', 'success', '2026-12-15 11:49:55');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(10) UNSIGNED NOT NULL,
  `guest_id` int(10) UNSIGNED NOT NULL,
  `room_id` int(10) UNSIGNED NOT NULL,
  `arrival` date NOT NULL,
  `departure` date NOT NULL,
  `party_size` tinyint(3) UNSIGNED NOT NULL,
  `booked_nightly_rate` decimal(10,2) NOT NULL,
  `status` enum('pending','confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `guest_id`, `room_id`, `arrival`, `departure`, `party_size`, `booked_nightly_rate`, `status`, `created_at`) VALUES
(1, 1, 1, '2026-12-07', '2026-12-09', 2, 1800.00, 'confirmed', '2026-12-07 09:17:38'),
(2, 1, 6, '2026-12-15', '2026-12-17', 1, 1800.00, 'pending', '2026-12-15 11:49:55'),
(3, 3, 7, '2026-12-15', '2026-12-17', 2, 1800.00, 'confirmed', '2026-12-15 11:49:55'),
(4, 4, 34, '2026-12-15', '2026-12-17', 5, 3900.00, 'pending', '2026-12-15 11:49:55');

--
-- Triggers `reservations`
--
DELIMITER $$
CREATE TRIGGER `reservations_audit_insert` AFTER INSERT ON `reservations` FOR EACH ROW BEGIN
    INSERT INTO reservation_audit (reservation_id, previous_status, new_status)
    VALUES (NEW.id, NULL, NEW.status);
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `reservations_audit_update` AFTER UPDATE ON `reservations` FOR EACH ROW BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO reservation_audit (reservation_id, previous_status, new_status)
        VALUES (NEW.id, OLD.status, NEW.status);
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `reservations_guard_status` BEFORE UPDATE ON `reservations` FOR EACH ROW BEGIN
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
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `reservation_audit`
--

CREATE TABLE `reservation_audit` (
  `id` int(10) UNSIGNED NOT NULL,
  `reservation_id` int(10) UNSIGNED NOT NULL,
  `previous_status` varchar(16) DEFAULT NULL,
  `new_status` varchar(16) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservation_audit`
--

INSERT INTO `reservation_audit` (`id`, `reservation_id`, `previous_status`, `new_status`, `changed_at`) VALUES
(1, 1, NULL, 'pending', '2026-12-07 09:17:38'),
(2, 1, 'pending', 'confirmed', '2026-12-07 09:17:38'),
(3, 2, NULL, 'pending', '2026-12-15 11:49:55'),
(4, 3, NULL, 'pending', '2026-12-15 11:49:55'),
(5, 3, 'pending', 'confirmed', '2026-12-15 11:49:55'),
(6, 4, NULL, 'pending', '2026-12-15 11:49:55');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(10) UNSIGNED NOT NULL,
  `room_number` varchar(12) NOT NULL,
  `room_type_id` int(10) UNSIGNED NOT NULL,
  `floor` smallint(6) DEFAULT NULL,
  `service_status` enum('available','maintenance') NOT NULL DEFAULT 'available'
) ;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `room_number`, `room_type_id`, `floor`, `service_status`) VALUES
(1, '101', 3, 1, 'available'),
(2, '202', 1, 2, 'available'),
(3, '301', 2, 3, 'available'),
(4, '102', 3, 1, 'available'),
(5, '103', 3, 1, 'available'),
(6, '104', 3, 1, 'available'),
(7, '105', 3, 1, 'available'),
(8, '106', 3, 1, 'available'),
(9, '107', 3, 1, 'available'),
(10, '108', 3, 1, 'maintenance'),
(11, '109', 3, 1, 'available'),
(12, '110', 3, 1, 'available'),
(13, '111', 3, 1, 'available'),
(14, '112', 3, 1, 'available'),
(15, '113', 4, 1, 'available'),
(16, '114', 4, 1, 'available'),
(17, '115', 4, 1, 'available'),
(18, '116', 4, 1, 'available'),
(19, '201', 1, 2, 'available'),
(20, '203', 1, 2, 'maintenance'),
(21, '204', 1, 2, 'available'),
(22, '205', 1, 2, 'available'),
(23, '206', 1, 2, 'available'),
(24, '207', 1, 2, 'available'),
(25, '208', 1, 2, 'available'),
(26, '209', 1, 2, 'available'),
(27, '210', 1, 2, 'available'),
(28, '211', 1, 2, 'available'),
(29, '212', 1, 2, 'available'),
(30, '213', 1, 2, 'available'),
(31, '214', 1, 2, 'available'),
(32, '215', 1, 2, 'available'),
(33, '216', 1, 2, 'available'),
(34, '302', 2, 3, 'available'),
(35, '303', 2, 3, 'available'),
(36, '304', 2, 3, 'available'),
(37, '305', 2, 3, 'available'),
(38, '306', 2, 3, 'available'),
(39, '307', 2, 3, 'available'),
(40, '308', 2, 3, 'available'),
(41, '309', 2, 3, 'available'),
(42, '310', 2, 3, 'available'),
(43, '401', 5, 4, 'available'),
(44, '402', 5, 4, 'available'),
(45, '403', 5, 4, 'available'),
(46, '404', 5, 4, 'available'),
(47, '405', 5, 4, 'available'),
(48, '406', 5, 4, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `room_types`
--

CREATE TABLE `room_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(500) NOT NULL DEFAULT '',
  `capacity` tinyint(3) UNSIGNED NOT NULL CHECK (`capacity` > 0),
  `nightly_rate` decimal(10,2) NOT NULL CHECK (`nightly_rate` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `room_types`
--

INSERT INTO `room_types` (`id`, `name`, `description`, `capacity`, `nightly_rate`) VALUES
(1, 'Deluxe', '', 3, 2600.00),
(2, 'Family', '', 5, 3900.00),
(3, 'Standard', '', 2, 1800.00),
(4, 'Twin', 'Two single beds, courtyard view.', 2, 2000.00),
(5, 'Suite', 'Separate living room and king bedroom.', 4, 5500.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(254) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('guest','admin') NOT NULL DEFAULT 'guest',
  `guest_id` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `full_name`, `password_hash`, `role`, `guest_id`, `created_at`) VALUES
(1, 'admin@garden-stay.test', 'Garden Stay Front Desk', '$2y$10$PqJIinKEnNMYjKRVF8K0jOhX9EAJAwx/fhZbWB0jLQI8jaCcctbAS', 'admin', NULL, '2026-12-10 05:03:36'),
(2, 'frontdesk@hotel.test', 'Front Desk Demo', '$2y$10$jeAMdHzHJt1E3nbA4TDa.eLbx4SClN0gZdUFzkgAMPsB7njkoHCCS', 'admin', NULL, '2026-12-10 06:02:43'),
(4, 'jeron.alon@example.test', 'Jeron Alon', '$2y$10$8DanM.LJn8JPIzjVthr4uO/f7TwwChC2oGcBTTpu7rZDXLjiYQiRa', 'guest', 1, '2026-12-15 11:49:55'),
(5, 'nadia.luntian@example.test', 'Nadia Luntian', '$2y$10$uFH03KFmvCoCCEvI6Fq/P.n5yUZFhXBKTRFBl5aDxBGE8WwE1fRie', 'guest', 3, '2026-12-15 11:49:55'),
(6, 'pao.amihan@example.test', 'Pao Amihan', '$2y$10$6/aOU7ypK.mVu4mkuxRzVe3OQXDHIwpGrRWjjHJOwSPjRvTEHVvTu', 'guest', 4, '2026-12-15 11:49:55');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_reservation_report`
-- (See below for the actual view)
--
CREATE TABLE `v_reservation_report` (
`id` int(10) unsigned
,`guest_id` int(10) unsigned
,`guest_name` varchar(120)
,`room_number` varchar(12)
,`arrival` date
,`departure` date
,`party_size` tinyint(3) unsigned
,`status` enum('pending','confirmed','checked_in','checked_out','cancelled')
,`booked_nightly_rate` decimal(10,2)
,`estimated_stay_total` decimal(16,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_room_catalogue`
-- (See below for the actual view)
--
CREATE TABLE `v_room_catalogue` (
`id` int(10) unsigned
,`room_number` varchar(12)
,`room_type_id` int(10) unsigned
,`room_type` varchar(100)
,`description` varchar(500)
,`capacity` tinyint(3) unsigned
,`nightly_rate` decimal(10,2)
,`floor` smallint(6)
,`service_status` enum('available','maintenance')
,`room_status` varchar(11)
);

-- --------------------------------------------------------

--
-- Structure for view `v_reservation_report`
--
DROP TABLE IF EXISTS `v_reservation_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_reservation_report`  AS SELECT `r`.`id` AS `id`, `r`.`guest_id` AS `guest_id`, `g`.`full_name` AS `guest_name`, `rm`.`room_number` AS `room_number`, `r`.`arrival` AS `arrival`, `r`.`departure` AS `departure`, `r`.`party_size` AS `party_size`, `r`.`status` AS `status`, `r`.`booked_nightly_rate` AS `booked_nightly_rate`, (to_days(`r`.`departure`) - to_days(`r`.`arrival`)) * `r`.`booked_nightly_rate` AS `estimated_stay_total` FROM ((`reservations` `r` join `guests` `g` on(`g`.`id` = `r`.`guest_id`)) join `rooms` `rm` on(`rm`.`id` = `r`.`room_id`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_room_catalogue`
--
DROP TABLE IF EXISTS `v_room_catalogue`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_room_catalogue`  AS SELECT `r`.`id` AS `id`, `r`.`room_number` AS `room_number`, `r`.`room_type_id` AS `room_type_id`, `t`.`name` AS `room_type`, `t`.`description` AS `description`, `t`.`capacity` AS `capacity`, `t`.`nightly_rate` AS `nightly_rate`, `r`.`floor` AS `floor`, `r`.`service_status` AS `service_status`, CASE WHEN `r`.`service_status` = 'maintenance' THEN 'maintenance' WHEN exists(select 1 from `reservations` `stay` where `stay`.`room_id` = `r`.`id` AND `stay`.`status` = 'checked_in' limit 1) THEN 'occupied' ELSE 'available' END AS `room_status` FROM (`rooms` `r` join `room_types` `t` on(`t`.`id` = `r`.`room_type_id`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `guests`
--
ALTER TABLE `guests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_token` (`request_token`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_payments_reservation` (`reservation_id`,`status`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reservation_guest` (`guest_id`),
  ADD KEY `idx_reservations_overlap` (`room_id`,`status`,`arrival`,`departure`);

--
-- Indexes for table `reservation_audit`
--
ALTER TABLE `reservation_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_reservation` (`reservation_id`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `room_number` (`room_number`),
  ADD KEY `fk_room_type` (`room_type_id`);

--
-- Indexes for table `room_types`
--
ALTER TABLE `room_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `guest_id` (`guest_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `guests`
--
ALTER TABLE `guests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reservation_audit`
--
ALTER TABLE `reservation_audit`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `room_types`
--
ALTER TABLE `room_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `fk_reservation_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`),
  ADD CONSTRAINT `fk_reservation_room` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `reservation_audit`
--
ALTER TABLE `reservation_audit`
  ADD CONSTRAINT `fk_audit_reservation` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `fk_room_type` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
