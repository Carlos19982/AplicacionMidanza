DROP DATABASE IF EXISTS academia_baile;
CREATE DATABASE IF NOT EXISTS academia_baile;
USE academia_baile;

-- Clases table (Unchanged mostly, added timestamps)
CREATE TABLE IF NOT EXISTS clases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Students table (Removed parent columns)
CREATE TABLE IF NOT EXISTS alumnos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    foto VARCHAR(255),
    publicar_redes BOOLEAN DEFAULT FALSE,
    clase_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (clase_id) REFERENCES clases(id) ON DELETE SET NULL,
    INDEX idx_dni (dni),
    INDEX idx_email (email)
);

-- Tutors/Parents table (New)
CREATE TABLE IF NOT EXISTS tutores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni VARCHAR(20) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    telefono VARCHAR(20) DEFAULT NULL,
    fecha_nacimiento DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_dni (dni),
    INDEX idx_email (email)
);

-- Relation table between Students and Tutors
CREATE TABLE IF NOT EXISTS alumno_tutor (
    alumno_id INT NOT NULL,
    tutor_id INT NOT NULL,
    relacion ENUM('Madre', 'Padre', 'Tutor', 'Otro') NOT NULL DEFAULT 'Otro',
    
    PRIMARY KEY (alumno_id, tutor_id, relacion),
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE
);

-- Payments table (Unchanged)
CREATE TABLE IF NOT EXISTS pagos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    alumno_id INT NOT NULL,
    mes INT NOT NULL, -- 1 for January, 12 for December
    anio INT NOT NULL,
    pagado BOOLEAN DEFAULT FALSE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    UNIQUE KEY unique_pago (alumno_id, mes, anio)
);

-- Users table (Unchanged)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) DEFAULT 'Usuario',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin
INSERT INTO usuarios (username, password, nombre) VALUES 
('admin', '$2y$10$v8x0KNTsdGZfzsBYAaQVd.00pX5cNLHFdk8Fd1lEUenrGLRd.uiNq', 'Administrador')
ON DUPLICATE KEY UPDATE password = VALUES(password), nombre = VALUES(nombre);

-- Login attempts (Unchanged)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    attempts INT DEFAULT 0,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_ip (ip_address)
);
