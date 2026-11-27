-- =====================================================
-- GYM+ · Base de datos (MySQL / MariaDB)
-- Importar en phpMyAdmin: pestaña "Importar" > elegir este archivo > Continuar.
-- Crea la base de datos gym_plus y sus 4 tablas (no borra datos existentes).
-- Opcional: luego importar database/datos_ejemplo.sql para cargar datos de prueba.
-- =====================================================

CREATE DATABASE IF NOT EXISTS gym_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gym_plus;

CREATE TABLE IF NOT EXISTS rutinas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(70) NOT NULL,
    grupo_muscular VARCHAR(40) NOT NULL,
    nivel VARCHAR(20) NOT NULL,
    notas VARCHAR(300) NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ejercicios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rutina_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(80) NOT NULL,
    series TINYINT UNSIGNED NOT NULL,
    repeticiones VARCHAR(20) NOT NULL,
    CONSTRAINT fk_ejercicios_rutinas FOREIGN KEY (rutina_id) REFERENCES rutinas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS coaches (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    especialidad VARCHAR(60) NOT NULL,
    experiencia VARCHAR(40) NOT NULL,
    descripcion VARCHAR(400) NULL,
    certificado VARCHAR(120) NULL,
    fecha_solicitud TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS inscripciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(100) NOT NULL,
    plan VARCHAR(30) NOT NULL,
    horario VARCHAR(60) NOT NULL,
    objetivo VARCHAR(60) NOT NULL,
    comentarios VARCHAR(400) NULL,
    fecha_inscripcion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
