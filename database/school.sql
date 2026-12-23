-- База даних автоматизованої системи школи.
-- Імпортуйте файл через phpMyAdmin або командою: mysql -u root < school.sql
-- УВАГА: повторний імпорт видаляє наявні таблиці системи і створює їх заново.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS school_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_system;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS users, subjects, classes;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(10) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- class_id заповнюється лише для учнів
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    role ENUM('admin', 'teacher', 'student', 'parent') NOT NULL,
    class_id INT NULL,
    FOREIGN KEY (class_id) REFERENCES classes (id)
) ENGINE=InnoDB;

-- Демонстраційні дані. Усі імена вигадані, пароль для всіх: school2026
INSERT INTO classes (id, name) VALUES
(1, '7-А'),
(2, '8-Б'),
(3, '9-А'),
(4, '10-А');

INSERT INTO subjects (id, name) VALUES
(1, 'Українська мова'),
(2, 'Українська література'),
(3, 'Математика'),
(4, 'Англійська мова'),
(5, 'Історія'),
(6, 'Біологія'),
(7, 'Хімія'),
(8, 'Фізика'),
(9, 'Інформатика'),
(10, 'Географія'),
(11, 'Фізична культура');

INSERT INTO users (id, login, password_hash, full_name, role, class_id) VALUES
(1, 'admin', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Адміністратор школи', 'admin', NULL),
(2, 'teacher1', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Мельник Оксана', 'teacher', NULL),
(3, 'teacher2', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Шевчук Ірина', 'teacher', NULL),
(4, 'teacher3', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Бондаренко Андрій', 'teacher', NULL),
(5, 'teacher4', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Ткаченко Сергій', 'teacher', NULL),
(6, 'teacher5', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Кравець Наталія', 'teacher', NULL),
(7, 'teacher6', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Поліщук Віктор', 'teacher', NULL),
(8, 'teacher7', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Савчук Людмила', 'teacher', NULL),
(9, 'teacher8', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Романюк Олег', 'teacher', NULL),
(10, 'student1', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Стеценко Анна', 'student', 1),
(11, 'student2', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Яременко Назар', 'student', 1),
(12, 'student3', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Вакуленко Дарина', 'student', 1),
(13, 'student4', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Тарасюк Павло', 'student', 1),
(14, 'student5', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Іваненко Марія', 'student', 1),
(15, 'student6', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Семенюк Іван', 'student', 1),
(16, 'student7', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Коваль Катерина', 'student', 1),
(17, 'student8', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Марчук Артем', 'student', 1),
(18, 'student9', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Демчук Юлія', 'student', 2),
(19, 'student10', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Бойко Роман', 'student', 2),
(20, 'student11', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Яременко Софія', 'student', 2),
(21, 'student12', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Руденко Денис', 'student', 2),
(22, 'student13', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Назаренко Олена', 'student', 2),
(23, 'student14', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Гнатюк Максим', 'student', 2),
(24, 'student15', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Дяченко Вікторія', 'student', 2),
(25, 'student16', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Олійник Богдан', 'student', 2),
(26, 'student17', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Мороз Анна', 'student', 3),
(27, 'student18', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Захарчук Назар', 'student', 3),
(28, 'student19', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Гончар Дарина', 'student', 3),
(29, 'student20', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Харченко Павло', 'student', 3),
(30, 'student21', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Кушнір Марія', 'student', 3),
(31, 'student22', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Клименко Іван', 'student', 3),
(32, 'student23', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Лисенко Катерина', 'student', 3),
(33, 'student24', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Шаповал Артем', 'student', 3),
(34, 'student25', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Цимбалюк Юлія', 'student', 4),
(35, 'student26', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Остапчук Роман', 'student', 4),
(36, 'student27', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Федоренко Софія', 'student', 4),
(37, 'student28', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Литвиненко Денис', 'student', 4),
(38, 'student29', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Гуменюк Олена', 'student', 4),
(39, 'student30', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Чорний Максим', 'student', 4),
(40, 'student31', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Панченко Вікторія', 'student', 4),
(41, 'student32', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Рибак Богдан', 'student', 4),
(42, 'parent1', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Стеценко Олександр', 'parent', NULL),
(43, 'parent2', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Яременко Тетяна', 'parent', NULL),
(44, 'parent3', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Демчук Галина', 'parent', NULL),
(45, 'parent4', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Захарчук Микола', 'parent', NULL),
(46, 'parent5', '$2y$10$0jbn9F.M1Oe5m6ABEH/cbOPILGMrhBDxB/fARgEuJRhuZtfN3AEF2', 'Цимбалюк Світлана', 'parent', NULL);

