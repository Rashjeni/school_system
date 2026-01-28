-- =========================
-- Database: school_system
-- =========================

-- Grades Table
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    grade_number INT NOT NULL
);

-- Populate grades 1–13
INSERT INTO grades (grade_number) VALUES 
(1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12),(13);

-- Students Table
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    admin_number VARCHAR(50) UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100),
    father_occupation VARCHAR(100),
    mother_name VARCHAR(100),
    mother_occupation VARCHAR(100),
    blood_group VARCHAR(10),
    sibling_name VARCHAR(100),
    sibling_grade VARCHAR(50),
    parent_name VARCHAR(100),
    contact_number VARCHAR(20),
    current_grade INT NOT NULL,
    joined_grade INT NOT NULL,
    class_id INT,
    stream VARCHAR(50),
    status ENUM('active','left') DEFAULT 'active',
    date_joined DATE DEFAULT CURRENT_DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (current_grade) REFERENCES grades(id),
    FOREIGN KEY (joined_grade) REFERENCES grades(id),
    FOREIGN KEY (class_id) REFERENCES classes(id)
);

-- Note: If the database is already created, run these ALTER TABLE commands:
-- ALTER TABLE students ADD COLUMN father_name VARCHAR(100) AFTER full_name;
-- ALTER TABLE students ADD COLUMN father_occupation VARCHAR(100) AFTER father_name;
-- ALTER TABLE students ADD COLUMN mother_name VARCHAR(100) AFTER father_occupation;
-- ALTER TABLE students ADD COLUMN mother_occupation VARCHAR(100) AFTER mother_name;
-- ALTER TABLE students ADD COLUMN blood_group VARCHAR(10) AFTER mother_occupation;
-- ALTER TABLE students ADD COLUMN sibling_name VARCHAR(100) AFTER blood_group;
-- ALTER TABLE students ADD COLUMN sibling_grade VARCHAR(50) AFTER sibling_name;
-- ALTER TABLE students ADD COLUMN class_id INT AFTER joined_grade;
-- ALTER TABLE students ADD COLUMN stream VARCHAR(50) AFTER class_id;
-- ALTER TABLE students ADD CONSTRAINT fk_student_class FOREIGN KEY (class_id) REFERENCES classes(id);

-- Teachers Table
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    teacher_id_code VARCHAR(50) UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    name_with_initials VARCHAR(100),
    position ENUM('Principal', 'Deputy Principal', 'Assistant Principal', 'Teacher', 'Section Head') DEFAULT 'Teacher',
    nic_number VARCHAR(20),
    date_of_birth DATE,
    mobile_number VARCHAR(20),
    whatsapp_number VARCHAR(20),
    email VARCHAR(100),
    permanent_address TEXT,
    date_of_first_appointment DATE,
    appointed_subject VARCHAR(100),
    teaching_subjects TEXT,
    present_grade VARCHAR(50),
    education_qualification TEXT,
    professional_qualifications TEXT,
    medium VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ALTER TABLE teachers ADD COLUMN teacher_id_code VARCHAR(50) AFTER user_id;
-- ALTER TABLE teachers ADD COLUMN name_with_initials VARCHAR(100) AFTER full_name;
-- ALTER TABLE teachers ADD COLUMN position ENUM('Principal', 'Deputy Principal', 'Assistant Principal', 'Teacher', 'Section Head') DEFAULT 'Teacher' AFTER name_with_initials;
-- ALTER TABLE teachers ADD COLUMN nic_number VARCHAR(20) AFTER position;
-- ALTER TABLE teachers ADD COLUMN whatsapp_number VARCHAR(20) AFTER mobile_number;
-- ALTER TABLE teachers ADD COLUMN email VARCHAR(100) AFTER whatsapp_number;
-- ALTER TABLE teachers ADD COLUMN teaching_subjects TEXT AFTER appointed_subject;
-- ALTER TABLE teachers ADD COLUMN present_grade VARCHAR(50) AFTER teaching_subjects;

-- Teacher-Grade Assignment Table
CREATE TABLE teacher_grade (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    grade_id INT NOT NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id),
    FOREIGN KEY (grade_id) REFERENCES grades(id)
);

-- Student History Table
CREATE TABLE student_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    grade INT NOT NULL,
    action ENUM('join','promote','leave') NOT NULL,
    action_date DATE DEFAULT CURRENT_DATE,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (grade) REFERENCES grades(id)
);

-- Grade Requests Table (Teacher requests for grade assignments)
CREATE TABLE grade_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    grade_id INT NOT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    request_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    response_date DATETIME NULL,
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (grade_id) REFERENCES grades(id) ON DELETE CASCADE,
    UNIQUE KEY unique_request (teacher_id, grade_id)
);

-- Principals Table
CREATE TABLE principals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Section Heads Table
CREATE TABLE section_heads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    section_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Users Table (Login: Admin / Teacher / Student / Principal / Section Head)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student','principal','section_head') NOT NULL
);

-- Sample Admin User
INSERT INTO users (username, password, role) VALUES 
('admin', 'admin123', 'admin'); 
-- Note: later use password_hash() in PHP for security
