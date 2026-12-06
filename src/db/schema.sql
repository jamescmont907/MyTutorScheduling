-- ======================================================================
-- Simple Finance - finance tables
--
-- Run AFTER php/start.php (it creates login_db and the Users table these
-- tables reference). Note: start.php drops every table in login_db, so
-- re-run this file and seeds.sql after running start.php again.
--
--   mysql -u root login_db < src/db/schema.sql
-- updated by James Montgomery
-- ======================================================================

USE login_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS Tutor_Application; /*done*/
DROP TABLE IF EXISTS Courses; /*done*/
DROP TABLE IF EXISTS Tutor_Courses; /*done*/
DROP TABLE IF EXISTS Tutor_Availability; /*done*/
DROP TABLE IF EXISTS Appointments; /*done*/
SET FOREIGN_KEY_CHECKS = 1;


-- New tables
CREATE TABLE IF NOT EXISTS Tutor_Application(
    application_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    original_filename varchar(255) NOT NULL,
    stored_filename char(36) NOT NULL,
    mime_type varchar(100) NOT NULL,
    file_size int unsigned NOT NULL,
    potential_courses varchar(255) NOT NULL,
    uploaded_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved boolean NOT NULL DEFAULT FALSE,
    PRIMARY KEY (application_id),
    UNIQUE KEY uq_tutor_application_stored_filename (stored_filename),
    KEY idx_tutor_application_user_uploaded (user_id, uploaded_at),
    CONSTRAINT fk_tutor_application_user
        FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS Courses(
    course_id int NOT NULL AUTO_INCREMENT,
    course_code varchar(10) NOT NULL,
    course_name varchar(255) NOT NULL,
    PRIMARY KEY (course_id),
    UNIQUE (course_code, course_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS Tutor_Courses(
    tutor_course_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    course_id int NOT NULL,
    PRIMARY KEY (tutor_course_id),
    CONSTRAINT fk_tutor_courses_user
        FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_tutor_courses_course
        FOREIGN KEY (course_id) REFERENCES Courses(course_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS Tutor_Availability(
    availability_id int NOT NULL AUTO_INCREMENT,
    user_id int NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    PRIMARY KEY (availability_id),
    CONSTRAINT fk_tutor_availability_user
        FOREIGN KEY (user_id) REFERENCES Users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS Appointments(
    appointment_id int NOT NULL AUTO_INCREMENT,
    tutor_id int NOT NULL,
    student_id int NOT NULL,
    course_id int NOT NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('scheduled', 'completed', 'canceled') NOT NULL DEFAULT 'scheduled',
    PRIMARY KEY (appointment_id),
    CONSTRAINT fk_appointments_tutor
        FOREIGN KEY (tutor_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_student
        FOREIGN KEY (student_id) REFERENCES Users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_course
        FOREIGN KEY (course_id) REFERENCES Courses(course_id) ON DELETE CASCADE
)