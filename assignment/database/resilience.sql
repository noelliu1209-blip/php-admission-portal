CREATE TABLE IF NOT EXISTS operations (
 id TINYINT PRIMARY KEY, mode ENUM('normal','peak','emergency','maintenance') NOT NULL,
 changed TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
INSERT IGNORE INTO operations VALUES (1,'normal',NOW());
CREATE TABLE IF NOT EXISTS reservations (
 token CHAR(64) CHARACTER SET ascii PRIMARY KEY,
 expires DATETIME NOT NULL, INDEX(expires)
);
CREATE TABLE IF NOT EXISTS receipts (
 token CHAR(64) CHARACTER SET ascii PRIMARY KEY,
 reference CHAR(32) CHARACTER SET ascii UNIQUE NOT NULL,
 FOREIGN KEY(reference) REFERENCES applications(reference) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS processing_jobs (
 reference CHAR(32) CHARACTER SET ascii PRIMARY KEY,
 status ENUM('pending','running','ready','failed') NOT NULL DEFAULT 'pending',
 scan_required BOOLEAN NOT NULL,
 attempts INT NOT NULL DEFAULT 0,
 available DATETIME DEFAULT CURRENT_TIMESTAMP,
 lease CHAR(32) DEFAULT NULL,
 digest CHAR(64) DEFAULT NULL,
 created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX(status,available), FOREIGN KEY(reference) REFERENCES applications(reference) ON DELETE CASCADE
);
