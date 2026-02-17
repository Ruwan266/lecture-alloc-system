
CREATE DATABASE IF NOT EXISTS lecture_alloc CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lecture_alloc;


CREATE TABLE admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  pass_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE lecturers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE,         
  pass_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(150) NOT NULL UNIQUE,     
  pass_hash VARCHAR(255) NOT NULL,
  created_by_lecturer_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by_lecturer_id) REFERENCES lecturers(id) ON DELETE CASCADE
);


CREATE TABLE lecture_halls (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL UNIQUE,
  capacity INT NULL,
  hall_type VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE lecture_groups (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  lecturer_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_group_per_lecturer (name, lecturer_id),
  FOREIGN KEY (lecturer_id) REFERENCES lecturers(id) ON DELETE CASCADE
);


CREATE TABLE group_members (
  group_id INT NOT NULL,
  student_id INT NOT NULL,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (group_id, student_id),
  FOREIGN KEY (group_id) REFERENCES lecture_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);


CREATE TABLE lectures (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lecturer_id INT NOT NULL,
  lecturer_name VARCHAR(150) NOT NULL,        
  group_id INT NOT NULL,
  module_name VARCHAR(200) NOT NULL,
  hall_id INT NOT NULL,
  start_datetime DATETIME NOT NULL,
  end_datetime DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lecturer_id) REFERENCES lecturers(id) ON DELETE CASCADE,
  FOREIGN KEY (group_id) REFERENCES lecture_groups(id) ON DELETE CASCADE,
  FOREIGN KEY (hall_id) REFERENCES lecture_halls(id) ON DELETE RESTRICT,
  INDEX idx_hall_time (hall_id, start_datetime, end_datetime),
  INDEX idx_group_time (group_id, start_datetime, end_datetime),
  INDEX idx_lect_time (lecturer_id, start_datetime, end_datetime),
  CHECK (end_datetime > start_datetime)
);
