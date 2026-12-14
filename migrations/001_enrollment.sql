-- Run once after backing up the existing database. No legacy records are deleted.
ALTER TABLE usertbl ENGINE=InnoDB;
ALTER TABLE studenttbl ENGINE=InnoDB;
ALTER TABLE subjecttbl ENGINE=InnoDB;
ALTER TABLE student_subject ENGINE=InnoDB;
ALTER TABLE usertbl MODIFY fullname VARCHAR(100) NOT NULL;
ALTER TABLE studenttbl MODIFY emailaddress VARCHAR(254) NOT NULL, ADD classification ENUM('REGULAR','IRREGULAR','ALS') NULL;
CREATE TABLE enrollment_curriculum (
 id INT AUTO_INCREMENT PRIMARY KEY, subject_id INT NOT NULL, course VARCHAR(100) NOT NULL, year_level TINYINT NOT NULL, academic_year CHAR(9) NOT NULL, semester VARCHAR(20) NOT NULL, als_allowed BOOLEAN NOT NULL DEFAULT 0,
 UNIQUE(subject_id,course,year_level,academic_year,semester), FOREIGN KEY(subject_id) REFERENCES subjecttbl(ID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE enrollment_applications (
 id INT AUTO_INCREMENT PRIMARY KEY, student_id INT NOT NULL, student_number VARCHAR(11) NOT NULL, full_name VARCHAR(310) NOT NULL, course VARCHAR(100) NOT NULL, year_level TINYINT NOT NULL, classification ENUM('REGULAR','IRREGULAR','ALS') NOT NULL, academic_year CHAR(9) NOT NULL, semester VARCHAR(20) NOT NULL, total_units INT NOT NULL, status ENUM('Pending','Approved','Rejected','For Revision') NOT NULL DEFAULT 'Pending', remarks TEXT NULL, submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, processed_by INT NULL, processed_at DATETIME NULL, legacy_id INT NOT NULL,
 UNIQUE(student_id,academic_year,semester), UNIQUE(legacy_id), FOREIGN KEY(student_id) REFERENCES studenttbl(ID) ON DELETE RESTRICT, FOREIGN KEY(processed_by) REFERENCES usertbl(ID) ON DELETE RESTRICT, FOREIGN KEY(legacy_id) REFERENCES student_subject(ID) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE enrollment_items (application_id INT NOT NULL, subject_id INT NOT NULL, code VARCHAR(100) NOT NULL, title VARCHAR(100) NOT NULL, units INT NOT NULL, PRIMARY KEY(application_id,subject_id), FOREIGN KEY(application_id) REFERENCES enrollment_applications(id), FOREIGN KEY(subject_id) REFERENCES subjecttbl(ID)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE enrollment_history (id INT AUTO_INCREMENT PRIMARY KEY, application_id INT NOT NULL, actor_id INT NOT NULL, old_status VARCHAR(20) NULL, new_status VARCHAR(20) NOT NULL, remarks TEXT NULL, changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(application_id) REFERENCES enrollment_applications(id), FOREIGN KEY(actor_id) REFERENCES usertbl(ID)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
