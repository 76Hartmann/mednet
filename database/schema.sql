-- ============================================
-- CREACION DE BASE DE DATOS
-- ============================================
CREATE DATABASE IF NOT EXISTS lms_salud;
USE lms_salud;

-- ============================================
-- TABLA: roles
-- ============================================
CREATE TABLE IF NOT EXISTS roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

-- ============================================
-- TABLA: usuarios
-- ============================================
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    estado ENUM('activo','inactivo') DEFAULT 'activo',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLA: usuario_rol
-- ============================================
CREATE TABLE IF NOT EXISTS usuario_rol (
    id_usuario INT,
    id_rol INT,
    PRIMARY KEY (id_usuario, id_rol),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE CASCADE
);

-- ============================================
-- TABLA: asignaturas
-- ============================================
CREATE TABLE IF NOT EXISTS asignaturas (
    id_asignatura INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    estado ENUM('activa','inactiva') DEFAULT 'activa'
);

-- ============================================
-- TABLA: asignatura_usuario
-- ============================================
CREATE TABLE IF NOT EXISTS asignatura_usuario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT,
    id_asignatura INT,
    rol_en_asignatura ENUM('DOCENTE','ESTUDIANTE'),
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_asignatura) REFERENCES asignaturas(id_asignatura) ON DELETE CASCADE
);

-- ============================================
-- TABLA: tipos_contenido
-- ============================================
CREATE TABLE IF NOT EXISTS tipos_contenido (
    id_tipo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

-- ============================================
-- TABLA: contenidos
-- ============================================
CREATE TABLE IF NOT EXISTS contenidos (
    id_contenido INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    id_tipo INT,
    id_asignatura INT,
    id_docente INT,
    fecha_publicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    estado ENUM('borrador','publicado') DEFAULT 'borrador',
    FOREIGN KEY (id_tipo) REFERENCES tipos_contenido(id_tipo),
    FOREIGN KEY (id_asignatura) REFERENCES asignaturas(id_asignatura) ON DELETE CASCADE,
    FOREIGN KEY (id_docente) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
);

-- ============================================
-- TABLA: casos_clinicos
-- ============================================
CREATE TABLE IF NOT EXISTS casos_clinicos (
    id_caso INT AUTO_INCREMENT PRIMARY KEY,
    id_contenido INT UNIQUE,
    contexto_paciente TEXT NOT NULL,
    diagnostico_referencia TEXT,
    FOREIGN KEY (id_contenido) REFERENCES contenidos(id_contenido) ON DELETE CASCADE
);

-- ============================================
-- TABLA: preguntas_caso
-- ============================================
CREATE TABLE IF NOT EXISTS preguntas_caso (
    id_pregunta INT AUTO_INCREMENT PRIMARY KEY,
    id_caso INT,
    enunciado TEXT NOT NULL,
    tipo ENUM('abierta','opcion_multiple') NOT NULL,
    orden INT,
    FOREIGN KEY (id_caso) REFERENCES casos_clinicos(id_caso) ON DELETE CASCADE
);

-- ============================================
-- TABLA: opciones_pregunta
-- ============================================
CREATE TABLE IF NOT EXISTS opciones_pregunta (
    id_opcion INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT,
    texto TEXT NOT NULL,
    es_correcta BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas_caso(id_pregunta) ON DELETE CASCADE
);

-- ============================================
-- TABLA: actividades
-- ============================================
CREATE TABLE IF NOT EXISTS actividades (
    id_actividad INT AUTO_INCREMENT PRIMARY KEY,
    id_contenido INT,
    fecha_limite DATETIME,
    tipo_entrega ENUM('archivo','texto','mixto') NOT NULL,
    FOREIGN KEY (id_contenido) REFERENCES contenidos(id_contenido) ON DELETE CASCADE
);

-- ============================================
-- TABLA: entregas
-- ============================================
CREATE TABLE IF NOT EXISTS entregas (
    id_entrega INT AUTO_INCREMENT PRIMARY KEY,
    id_actividad INT,
    id_estudiante INT,
    fecha_entrega TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    contenido_texto TEXT,
    archivo_url VARCHAR(255),
    estado ENUM('enviado','tarde','pendiente') DEFAULT 'enviado',
    FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE CASCADE,
    FOREIGN KEY (id_estudiante) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
);

-- ============================================
-- TABLA: respuestas_caso
-- ============================================
CREATE TABLE IF NOT EXISTS respuestas_caso (
    id_respuesta INT AUTO_INCREMENT PRIMARY KEY,
    id_pregunta INT,
    id_estudiante INT,
    respuesta_texto TEXT,
    id_opcion INT,
    fecha_respuesta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pregunta) REFERENCES preguntas_caso(id_pregunta) ON DELETE CASCADE,
    FOREIGN KEY (id_estudiante) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_opcion) REFERENCES opciones_pregunta(id_opcion) ON DELETE SET NULL
);

-- ============================================
-- TABLA: calificaciones
-- ============================================
CREATE TABLE IF NOT EXISTS calificaciones (
    id_calificacion INT AUTO_INCREMENT PRIMARY KEY,
    id_estudiante INT,
    id_actividad INT,
    id_caso INT,
    nota DECIMAL(5,2),
    retroalimentacion TEXT,
    fecha_calificacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_estudiante) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE SET NULL,
    FOREIGN KEY (id_caso) REFERENCES casos_clinicos(id_caso) ON DELETE SET NULL
);

-- ============================================
-- TABLA: comentarios
-- ============================================
CREATE TABLE IF NOT EXISTS comentarios (
    id_comentario INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT,
    id_contenido INT,
    comentario TEXT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_contenido) REFERENCES contenidos(id_contenido) ON DELETE CASCADE
);

-- ============================================
-- TABLA: progreso_estudiante
-- ============================================
CREATE TABLE IF NOT EXISTS progreso_estudiante (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_estudiante INT,
    id_asignatura INT,
    porcentaje_avance DECIMAL(5,2) DEFAULT 0,
    ultima_actividad DATETIME,
    FOREIGN KEY (id_estudiante) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_asignatura) REFERENCES asignaturas(id_asignatura) ON DELETE CASCADE
);

-- ============================================
-- DATOS INICIALES
-- ============================================

INSERT IGNORE INTO roles (nombre) VALUES
('ADMIN'),
('DOCENTE'),
('ESTUDIANTE');

INSERT IGNORE INTO tipos_contenido (nombre) VALUES
('LECTURA'),
('CASO_CLINICO'),
('TALLER'),
('ENSAYO');
