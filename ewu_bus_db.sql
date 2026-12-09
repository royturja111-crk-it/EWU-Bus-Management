-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 12:05 PM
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
-- Database: `ewu_bus_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `create_booking_payment` (IN `p_user_id` INT, IN `p_schedule_id` INT, IN `p_seat_id` INT, IN `p_amount` DECIMAL(10,2), IN `p_payment_method` VARCHAR(30))   BEGIN
    DECLARE v_booking_id INT DEFAULT NULL;
    DECLARE v_bus_id INT DEFAULT NULL;
    DECLARE v_seat_bus_id INT DEFAULT NULL;
    DECLARE v_travel_date DATE DEFAULT NULL;
    DECLARE v_existing INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    IF p_amount IS NULL OR p_amount <= 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid payment amount!';
    END IF;

    IF p_payment_method NOT IN ('Cash', 'bKash', 'Nagad') THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid payment method!';
    END IF;

    SELECT bus_id, travel_date
    INTO v_bus_id, v_travel_date
    FROM schedule
    WHERE schedule_id = p_schedule_id
    FOR UPDATE;

    IF v_bus_id IS NULL OR v_travel_date < CURDATE() THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid or expired schedule!';
    END IF;

    SELECT bus_id
    INTO v_seat_bus_id
    FROM seat
    WHERE seat_id = p_seat_id
    FOR UPDATE;

    IF v_seat_bus_id IS NULL OR v_seat_bus_id <> v_bus_id THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Invalid seat for this bus!';
    END IF;

    SELECT COUNT(*)
    INTO v_existing
    FROM booking
    WHERE schedule_id = p_schedule_id
    AND seat_id = p_seat_id
    AND (
        booking_status IS NULL
        OR booking_status <> 'Cancelled'
    );

    IF v_existing > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Seat already booked!';
    END IF;

    INSERT INTO booking (
        user_id,
        schedule_id,
        seat_id,
        booking_date,
        booking_status
    )
    VALUES (
        p_user_id,
        p_schedule_id,
        p_seat_id,
        CURDATE(),
        'Booked'
    );

    SET v_booking_id = LAST_INSERT_ID();

    INSERT INTO payment (
        booking_id,
        amount,
        payment_date,
        payment_method,
        payment_status
    )
    VALUES (
        v_booking_id,
        p_amount,
        CURDATE(),
        p_payment_method,
        'Pending'
    );

    COMMIT;

    SELECT
        v_booking_id AS booking_id,
        'Booking and Payment Created Successfully' AS message;

END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `booking_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `schedule_id` int(11) DEFAULT NULL,
  `seat_id` int(11) DEFAULT NULL,
  `booking_date` date DEFAULT NULL,
  `booking_status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`booking_id`, `user_id`, `schedule_id`, `seat_id`, `booking_date`, `booking_status`) VALUES
(1, 2, 1, 1, '2026-12-05', 'Cancelled'),
(2, 2, 1, 2, '2026-12-05', 'Confirmed'),
(3, 2, 1, 4, '2026-12-05', 'Cancelled'),
(4, 4, 1, 3, '2026-12-05', 'Confirmed'),
(5, 10, 1, 10, '2026-12-07', 'Confirmed'),
(6, 11, 3, 5, '2026-12-08', 'Confirmed'),
(7, 2, 5, 5, '2026-12-08', 'Booked');

--
-- Triggers `booking`
--
DELIMITER $$
CREATE TRIGGER `prevent_duplicate_booking` BEFORE INSERT ON `booking` FOR EACH ROW BEGIN
    IF COALESCE(NEW.booking_status, 'Booked')
       NOT IN ('Cancelled', 'Rejected') THEN

        IF EXISTS (
            SELECT 1
            FROM booking
            WHERE schedule_id = NEW.schedule_id
              AND seat_id = NEW.seat_id
              AND COALESCE(booking_status, 'Booked')
                  NOT IN ('Cancelled', 'Rejected')
        ) THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This seat is already booked!';

        END IF;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_duplicate_booking_update` BEFORE UPDATE ON `booking` FOR EACH ROW BEGIN
    IF COALESCE(NEW.booking_status, 'Booked')
       NOT IN ('Cancelled', 'Rejected') THEN

        IF EXISTS (
            SELECT 1
            FROM booking
            WHERE schedule_id = NEW.schedule_id
              AND seat_id = NEW.seat_id
              AND booking_id <> OLD.booking_id
              AND COALESCE(booking_status, 'Booked')
                  NOT IN ('Cancelled', 'Rejected')
        ) THEN

            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'This seat is already booked!';

        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `bus`
--

CREATE TABLE `bus` (
  `bus_id` int(11) NOT NULL,
  `bus_number` varchar(20) NOT NULL,
  `bus_name` varchar(100) DEFAULT NULL,
  `bus_type` varchar(50) DEFAULT NULL,
  `capacity` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bus`
--

INSERT INTO `bus` (`bus_id`, `bus_number`, `bus_name`, `bus_type`, `capacity`, `driver_id`) VALUES
(1, 'EWU-101', 'EWU CSE BUS 3', 'AC', 40, 3),
(2, 'EWU-105', 'EWU CSE BUS 2', 'AC', 40, 1),
(3, 'EWU-106', 'EWU  BUS 6', 'Non-AC', 20, 1),
(4, 'EWU-107', 'EWU  BUS 7', 'Mini Bus', 20, 4),
(5, 'EWU-109', 'CSE_BUS 4', 'Mini Bus', 25, 5);

-- --------------------------------------------------------

--
-- Table structure for table `bus_stop`
--

CREATE TABLE `bus_stop` (
  `stop_id` int(11) NOT NULL,
  `route_id` int(11) DEFAULT NULL,
  `stop_name` varchar(100) DEFAULT NULL,
  `stop_order` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bus_stop`
--

INSERT INTO `bus_stop` (`stop_id`, `route_id`, `stop_name`, `stop_order`) VALUES
(1, 1, 'Aftabnagar Gate', 1),
(2, 1, 'Merul badda', 2),
(3, 1, 'Notunbazar', 3),
(4, 1, 'Mirpur 11', 4),
(5, 1, 'Mirpur 10', 5),
(6, 2, 'karwan Bazar', 2),
(7, 2, 'Farmgate', 3),
(8, 4, 'Rail gate', 1),
(9, 4, 'signboard', 2),
(10, 4, 'Gulisthan', 3),
(11, 4, 'Malibag', 4),
(12, 4, 'Rampura', 5),
(13, 4, 'Aftabnagar', 6),
(14, 5, 'Aftab', 1),
(15, 5, 'Malibag', 2),
(16, 5, 'Basaboo', 3);

-- --------------------------------------------------------

--
-- Table structure for table `driver`
--

CREATE TABLE `driver` (
  `driver_id` int(11) NOT NULL,
  `driver_name` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `driver`
--

INSERT INTO `driver` (`driver_id`, `driver_name`, `phone`, `license_number`, `address`, `status`) VALUES
(1, 'Md. Salim', '01345678902', 'DL-105', 'Aftabnagar Block-B', 'Active'),
(2, 'Md. Rakib', '01345678345', 'DL-109', 'Banasree Block c', 'Active'),
(3, 'Shafiq Mia', '01834567894', 'DlL-196', 'Uttara Sector-1', 'Active'),
(4, 'shamsuddin', '01723456326', 'DL-1234', 'Middle badda', 'Active'),
(5, 'Shafiq', '01882942223', 'DL-345', 'bansree', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT NULL,
  `payment_status` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `booking_id`, `amount`, `payment_date`, `payment_method`, `payment_status`) VALUES
(1, 1, 32.00, '2026-12-05', 'bKash', 'Rejected'),
(2, 2, 32.00, '2026-12-05', 'bKash', 'Paid'),
(3, 3, 32.00, '2026-12-05', 'Nagad', 'Paid'),
(4, 4, 32.00, '2026-12-05', 'bKash', 'Paid'),
(5, 5, 32.00, '2026-12-07', 'Cash', 'Paid'),
(6, 6, 16.00, '2026-12-08', 'Cash', 'Paid'),
(7, 7, 16.00, '2026-12-08', 'bKash', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `route`
--

CREATE TABLE `route` (
  `route_id` int(11) NOT NULL,
  `route_name` varchar(100) DEFAULT NULL,
  `starting_point` varchar(100) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `distance` decimal(6,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `route`
--

INSERT INTO `route` (`route_id`, `route_name`, `starting_point`, `destination`, `distance`) VALUES
(1, 'Aftab-Mirpur', 'Aftabnagar', 'Mirpur', 16.00),
(2, 'Aftabnagar to Farmgate', 'Aftabnagar', 'Farmgate', 8.00),
(3, 'Aftab to Azimpur', 'Aftabnagar', 'Azimpur', 10.00),
(4, 'Narayanganj to  aftab', 'Narayanganj', 'Aftab', 28.00),
(5, 'Aftabnagar to Basaboo', 'Aftabnagar', 'Basaboo', 10.00);

-- --------------------------------------------------------

--
-- Table structure for table `schedule`
--

CREATE TABLE `schedule` (
  `schedule_id` int(11) NOT NULL,
  `bus_id` int(11) DEFAULT NULL,
  `route_id` int(11) DEFAULT NULL,
  `travel_date` date DEFAULT NULL,
  `departure_time` time DEFAULT NULL,
  `arrival_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `schedule`
--

INSERT INTO `schedule` (`schedule_id`, `bus_id`, `route_id`, `travel_date`, `departure_time`, `arrival_time`) VALUES
(1, 1, 1, '2026-12-08', '09:00:00', '09:40:00'),
(2, 2, 1, '2026-12-09', '19:30:00', '20:10:00'),
(3, 2, 2, '2026-12-10', '19:45:00', '20:45:00'),
(4, 3, 4, '2026-12-13', '08:00:00', '09:30:00'),
(5, 2, 2, '2026-12-25', '10:00:00', '10:30:00'),
(6, 4, 5, '2026-12-08', '08:30:00', '09:20:00');

-- --------------------------------------------------------

--
-- Table structure for table `seat`
--

CREATE TABLE `seat` (
  `seat_id` int(11) NOT NULL,
  `bus_id` int(11) DEFAULT NULL,
  `seat_number` varchar(10) DEFAULT NULL,
  `seat_type` varchar(30) DEFAULT NULL,
  `seat_status` varchar(20) DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seat`
--

INSERT INTO `seat` (`seat_id`, `bus_id`, `seat_number`, `seat_type`, `seat_status`) VALUES
(1, 1, 'A1', 'Window', 'Available'),
(2, 1, 'A2', 'Regular', 'Available'),
(3, 1, 'B2', 'Window', 'Available'),
(4, 1, 'B4', 'Regular', 'Available'),
(5, 2, 'A3', 'Regular', 'Available'),
(7, 1, 'A3', 'Regular', 'Available'),
(8, 1, 'A4', 'Regular', 'Available'),
(9, 1, 'A5', 'Regular', 'Available'),
(10, 1, 'A6', 'Regular', 'Available'),
(11, 1, 'B3', 'Regular', 'Available'),
(12, 1, 'B5', 'Regular', 'Available'),
(13, 1, 'B6', 'Window', 'Available'),
(14, 3, 'A3', 'Regular', 'Available'),
(15, 3, 'A1', 'Regular', 'Available'),
(16, 3, 'A2', 'Regular', 'Available'),
(17, 3, 'A4', 'Regular', 'Available'),
(18, 3, 'B2', 'Regular', 'Available'),
(19, 2, 'B3', 'Aisle', 'Available'),
(20, 4, 'B7', 'Regular', 'Available'),
(21, 4, 'A3', 'Regular', 'Available'),
(22, 3, 'A5', 'Regular', 'Available');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `department` varchar(50) DEFAULT NULL,
  `role` enum('Student','Admin') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `name`, `email`, `password`, `phone`, `department`, `role`) VALUES
(1, 'Md. Farhad Hossain', '2024-3-60-364@std.ewubd.edu', '$2y$10$r5JTYVbukad7ploF6fvJ9eVi6J8K8qeJWn6ndHa5808STG6BahJCS', '01345678906', 'CSE', 'Student'),
(2, 'Abu Naim', '2024-3-60-052@std.ewubd.edu', '$2y$10$rMEoCJwiZqU5p3bXqMyToueMS2f/ffX7FK2man0Bjf6Zuv865axay', '01345678428', 'CSE', 'Student'),
(3, 'Rakib', '2024-3-60-053@std.ewubd.edu', '$2y$10$6EI8Pfq6Ky3LP9QwHTujquHuLIjRXyDIpIORbdfQKb963it9ySRFe', '01723456798', 'CSE', 'Student'),
(4, 'MD. JOY', '2024-3-60-050@std.ewubd.edu', '$2y$10$X6nh01IWDNSm0JzdN73LgurXaokROBtaGcSayWPfNbcVVbbN1Vhte', '01345678564', 'EEE', 'Student'),
(5, 'Shakib', '2024-3-60-054@std.ewubd.edu', '$2y$10$vK7CoRfTlx/Y32NdEiyyM.iTMOOYBb4ZN9xC6SEP.4wT85AL.mKxu', '01743679765', 'BBA', 'Student'),
(6, 'Fardin', '2024-3-60-055@std.ewubd.edu', '$2y$10$f.pn6FsplIDUHRNEvBUlyuzVF.pr6SjFHMU8zh.o49FOf0RI.Z3ru', '01723456784', 'CSE', 'Student'),
(7, 'Rayhan', '2024-3-60-056@std.ewubd.edu', '$2y$10$NnmWAD7efhpCpkmXR2vWBuRGqTsrta8T/9LmpZ6E1dFF141C7QOne', '01723456754', 'EEE', 'Student'),
(8, 'Fardin', '2024-3-60-057@std.ewubd.edu', '$2y$10$lSpptu7LowDz3UfpwcDQX.Is.Q2MgSzPFzmWd4grFjUl3k3tEk7X.', '01743679200', 'CIVIL', 'Student'),
(9, 'EWU Admin', 'admin', '$2y$10$f6x795z1f1hPW0tt1vDQZOaB2xO9d0XMJrL7uxaMULNI1kR7lsRuy', '01700000000', NULL, 'Admin'),
(10, 'Rabby', '2024-3-60-060@std.ewubd.edu', '$2y$10$xuAy9mIxUlsLTQ4taVAGeuEhCsr51gjLsw4239Z0oor1cEI5hXXbG', '01834563894', 'EEE', 'Student'),
(11, 'rafi', '2024-3-60-422@std.ewubd.edu', '$2y$10$eelQwKPQM9QCvbVr27tOqOUhI//JZATfeEC8AHE2nken5xouOsvmy', '01882942255', 'CSE', 'Student');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `seat_id` (`seat_id`),
  ADD KEY `idx_booking_schedule_seat` (`schedule_id`,`seat_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bus`
--
ALTER TABLE `bus`
  ADD PRIMARY KEY (`bus_id`),
  ADD UNIQUE KEY `bus_number` (`bus_number`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Indexes for table `bus_stop`
--
ALTER TABLE `bus_stop`
  ADD PRIMARY KEY (`stop_id`),
  ADD KEY `route_id` (`route_id`);

--
-- Indexes for table `driver`
--
ALTER TABLE `driver`
  ADD PRIMARY KEY (`driver_id`),
  ADD UNIQUE KEY `license_number` (`license_number`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`);

--
-- Indexes for table `route`
--
ALTER TABLE `route`
  ADD PRIMARY KEY (`route_id`);

--
-- Indexes for table `schedule`
--
ALTER TABLE `schedule`
  ADD PRIMARY KEY (`schedule_id`),
  ADD KEY `bus_id` (`bus_id`),
  ADD KEY `route_id` (`route_id`);

--
-- Indexes for table `seat`
--
ALTER TABLE `seat`
  ADD PRIMARY KEY (`seat_id`),
  ADD UNIQUE KEY `bus_id` (`bus_id`,`seat_number`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `bus`
--
ALTER TABLE `bus`
  MODIFY `bus_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `bus_stop`
--
ALTER TABLE `bus_stop`
  MODIFY `stop_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `driver`
--
ALTER TABLE `driver`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `route`
--
ALTER TABLE `route`
  MODIFY `route_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `schedule`
--
ALTER TABLE `schedule`
  MODIFY `schedule_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `seat`
--
ALTER TABLE `seat`
  MODIFY `seat_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`schedule_id`) REFERENCES `schedule` (`schedule_id`),
  ADD CONSTRAINT `booking_ibfk_3` FOREIGN KEY (`seat_id`) REFERENCES `seat` (`seat_id`),
  ADD CONSTRAINT `booking_user_fk` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `bus`
--
ALTER TABLE `bus`
  ADD CONSTRAINT `bus_ibfk_1` FOREIGN KEY (`driver_id`) REFERENCES `driver` (`driver_id`);

--
-- Constraints for table `bus_stop`
--
ALTER TABLE `bus_stop`
  ADD CONSTRAINT `bus_stop_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `route` (`route_id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`booking_id`);

--
-- Constraints for table `schedule`
--
ALTER TABLE `schedule`
  ADD CONSTRAINT `schedule_ibfk_1` FOREIGN KEY (`bus_id`) REFERENCES `bus` (`bus_id`),
  ADD CONSTRAINT `schedule_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `route` (`route_id`);

--
-- Constraints for table `seat`
--
ALTER TABLE `seat`
  ADD CONSTRAINT `seat_ibfk_1` FOREIGN KEY (`bus_id`) REFERENCES `bus` (`bus_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
