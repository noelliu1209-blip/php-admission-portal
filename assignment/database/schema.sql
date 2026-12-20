CREATE TABLE applications (
 reference CHAR(32) CHARACTER SET ascii PRIMARY KEY,
 full_name VARCHAR(100) NOT NULL,
 email VARCHAR(254) NOT NULL,
 phone VARCHAR(24) NOT NULL,
 programme ENUM('Computing','Design','Business') NOT NULL,
 statement_text VARCHAR(1500) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE application_files (
 reference CHAR(32) CHARACTER SET ascii NOT NULL,
 kind ENUM('pdf','video') NOT NULL,
 storage_key CHAR(32) CHARACTER SET ascii NOT NULL UNIQUE,
 mime ENUM('application/pdf','video/mp4','video/webm') NOT NULL,
 bytes INT UNSIGNED NOT NULL,
 PRIMARY KEY(reference,kind),
 FOREIGN KEY(reference) REFERENCES applications(reference) ON DELETE CASCADE
) ENGINE=InnoDB;
