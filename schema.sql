CREATE DATABASE IF NOT EXISTS `seproject` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `seproject`;

-- 1. جدول التصنيفات
CREATE TABLE IF NOT EXISTS `categories` (
  `CategoryID` int NOT NULL AUTO_INCREMENT,
  `CatagoryName` varchar(200) NOT NULL,
  PRIMARY KEY (`CategoryID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. جدول المستخدمين (مع عمود الصلاحية role)
CREATE TABLE IF NOT EXISTS `users` (
  `UserId` int NOT NULL AUTO_INCREMENT,
  `FullName` varchar(50) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `password_hash` varchar(200) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  PRIMARY KEY (`UserId`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. جدول البلاغات (مع عمودي التاريخ والحالة)
CREATE TABLE IF NOT EXISTS `reports` (
  `ReportID` int NOT NULL AUTO_INCREMENT,
  `userID` int DEFAULT NULL,
  `categoryID` int DEFAULT NULL,
  `ReportType` varchar(100) NOT NULL,
  `ItemName` varchar(200) NOT NULL,
  `Description` varchar(1000) NOT NULL,
  `Location` varchar(200) NOT NULL,
  `ReportDate` DATE NOT NULL,
  `Status` ENUM('Active', 'Resolved', 'Cancelled') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`ReportID`),
  FOREIGN KEY (`userID`) REFERENCES `users` (`UserId`) ON DELETE CASCADE,
  FOREIGN KEY (`categoryID`) REFERENCES `categories` (`CategoryID`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. إدخال التصنيفات المطابقة للفرونت إند
INSERT INTO `categories` (`CatagoryName`) VALUES 
('إلكترونيات'), 
('محافظ ومفاتيح'), 
('ملابس'), 
('كتب وأدوات'), 
('مستندات وبطاقات'), 
('أخرى');

-- 5. إدخال حسابات تجريبية (مسؤول وطالب)
INSERT INTO `users` (`FullName`, `Email`, `password_hash`, `role`) VALUES 
('مسؤول النظام', 'admin@aabu.edu.jo', 'admin123', 'admin'),
('أحمد علي', 'ahmad@aabu.edu.jo', 'user123', 'student');

-- 6. إدخال بلاغات تجريبية
INSERT INTO `reports` (`userID`, `categoryID`, `ReportType`, `ItemName`, `Description`, `Location`, `ReportDate`, `Status`) VALUES 
(2, 1, 'Found', 'شاحن لابتوب HP', 'شاحن أسود أصلي', 'مختبر 3 - كلية IT', '2026-12-10', 'Active'),
(2, 5, 'Lost', 'بطاقة جامعية', 'باسم أحمد علي', 'المكتبة الرئيسية', '2026-12-11', 'Active');