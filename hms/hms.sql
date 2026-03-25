ALTER TABLE `appointment`
  ADD COLUMN `bookingPriority` ENUM('normal','priority','emergency') NOT NULL DEFAULT 'normal' AFTER `appointmentTime`,
  ADD COLUMN `tokenNumber` INT DEFAULT NULL AFTER `bookingPriority`,
  ADD COLUMN `appointmentNotes` TEXT DEFAULT NULL AFTER `tokenNumber`,
  ADD COLUMN `paymentStatus` ENUM('pending','paid','captured','failed') NOT NULL DEFAULT 'pending' AFTER `appointmentNotes`,
  ADD COLUMN `paymentMethod` VARCHAR(50) DEFAULT NULL AFTER `paymentStatus`,
  ADD COLUMN `invoiceNumber` VARCHAR(50) DEFAULT NULL AFTER `paymentMethod`;

CREATE TABLE IF NOT EXISTS `doctor_schedule_slots` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `doctorId` INT NOT NULL,
  `scheduleDate` DATE DEFAULT NULL,
  `slotTime` TIME NOT NULL,
  `slotLabel` VARCHAR(50) NOT NULL,
  `maxBookings` INT NOT NULL DEFAULT 1,
  `isAvailable` TINYINT(1) NOT NULL DEFAULT 1,
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doctor_schedule_slots_doctor_date` (`doctorId`, `scheduleDate`)
);

CREATE TABLE IF NOT EXISTS `billing` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `appointmentId` INT NOT NULL,
  `patientId` INT NOT NULL,
  `doctorId` INT NOT NULL,
  `billNumber` VARCHAR(50) NOT NULL,
  `consultationAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `treatmentAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `labAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discountAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `taxAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `totalAmount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft','issued','paid') NOT NULL DEFAULT 'draft',
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_billing_bill_number` (`billNumber`)
);

CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `billingId` INT NOT NULL,
  `appointmentId` INT DEFAULT NULL,
  `gateway` VARCHAR(50) NOT NULL,
  `gatewayReference` VARCHAR(100) DEFAULT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `status` ENUM('initiated','captured','failed','refunded') NOT NULL DEFAULT 'initiated',
  `paidAt` DATETIME DEFAULT NULL,
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `billingId` INT NOT NULL,
  `invoiceNumber` VARCHAR(50) NOT NULL,
  `pdfPath` VARCHAR(255) DEFAULT NULL,
  `issuedAt` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_invoice_number` (`invoiceNumber`)
);

ALTER TABLE `tblmedicalhistory`
  ADD COLUMN `Diagnosis` TEXT DEFAULT NULL AFTER `Temperature`,
  ADD COLUMN `LabReportFile` VARCHAR(255) DEFAULT NULL AFTER `MedicalPres`,
  ADD COLUMN `Notes` TEXT DEFAULT NULL AFTER `LabReportFile`;

CREATE TABLE IF NOT EXISTS `lab_tests` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `testName` VARCHAR(150) NOT NULL,
  `testCategory` VARCHAR(100) DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`)
);

CREATE TABLE IF NOT EXISTS `lab_bookings` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patientId` INT NOT NULL,
  `appointmentId` INT DEFAULT NULL,
  `testId` INT NOT NULL,
  `bookingDate` DATE NOT NULL,
  `status` ENUM('booked','sample_collected','processing','completed') NOT NULL DEFAULT 'booked',
  `reportFile` VARCHAR(255) DEFAULT NULL,
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `userType` ENUM('patient','doctor','admin') NOT NULL,
  `userId` INT NOT NULL,
  `channel` ENUM('email','sms','whatsapp','system') NOT NULL DEFAULT 'system',
  `title` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  `createdAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);

INSERT INTO `doctor_schedule_slots` (`doctorId`, `scheduleDate`, `slotTime`, `slotLabel`, `maxBookings`, `isAvailable`)
SELECT d.id, NULL, t.slotTime, t.slotLabel, 1, 1
FROM `doctors` d
CROSS JOIN (
  SELECT '09:00:00' AS slotTime, '9:00 AM' AS slotLabel
  UNION ALL SELECT '09:30:00', '9:30 AM'
  UNION ALL SELECT '10:00:00', '10:00 AM'
  UNION ALL SELECT '10:30:00', '10:30 AM'
  UNION ALL SELECT '11:00:00', '11:00 AM'
  UNION ALL SELECT '11:30:00', '11:30 AM'
  UNION ALL SELECT '12:00:00', '12:00 PM'
  UNION ALL SELECT '12:30:00', '12:30 PM'
  UNION ALL SELECT '14:00:00', '2:00 PM'
  UNION ALL SELECT '14:30:00', '2:30 PM'
  UNION ALL SELECT '15:00:00', '3:00 PM'
  UNION ALL SELECT '15:30:00', '3:30 PM'
  UNION ALL SELECT '16:00:00', '4:00 PM'
  UNION ALL SELECT '16:30:00', '4:30 PM'
) t
WHERE NOT EXISTS (
  SELECT 1
  FROM `doctor_schedule_slots` s
  WHERE s.doctorId = d.id
    AND s.scheduleDate IS NULL
    AND s.slotTime = t.slotTime
);
