USE lms_salud;

-- Usuarios demo. Clave para ambos: 123456
INSERT INTO usuarios (nombre, email, password, estado) VALUES
('Docente Demo', 'docente@demo.com', '$2y$12$OsQWLKzqqQ7ggZsCoNESQOt/PFb7dpwvxENIPpdRck19UJgV0cWWW', 'activo')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), estado = 'activo';

INSERT INTO usuarios (nombre, email, password, estado) VALUES
('Estudiante Demo', 'estudiante@demo.com', '$2y$12$N/uObiepwUqfzOGepBc1Je6KaY7437mzHA60rdzp1CzApTGetOixq', 'activo')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), estado = 'activo';

INSERT IGNORE INTO usuario_rol (id_usuario, id_rol)
SELECT u.id_usuario, r.id_rol FROM usuarios u JOIN roles r ON r.nombre = 'DOCENTE'
WHERE u.email = 'docente@demo.com';

INSERT IGNORE INTO usuario_rol (id_usuario, id_rol)
SELECT u.id_usuario, r.id_rol FROM usuarios u JOIN roles r ON r.nombre = 'ESTUDIANTE'
WHERE u.email = 'estudiante@demo.com';

INSERT INTO asignaturas (nombre, descripcion, estado)
SELECT 'Semiologia Clinica', 'Asignatura demo para crear y resolver casos clinicos.', 'activa'
WHERE NOT EXISTS (SELECT 1 FROM asignaturas WHERE nombre = 'Semiologia Clinica');

INSERT INTO asignatura_usuario (id_usuario, id_asignatura, rol_en_asignatura)
SELECT u.id_usuario, a.id_asignatura, 'DOCENTE'
FROM usuarios u JOIN asignaturas a ON a.nombre = 'Semiologia Clinica'
WHERE u.email = 'docente@demo.com'
AND NOT EXISTS (
    SELECT 1 FROM asignatura_usuario au
    WHERE au.id_usuario = u.id_usuario AND au.id_asignatura = a.id_asignatura AND au.rol_en_asignatura = 'DOCENTE'
);

INSERT INTO asignatura_usuario (id_usuario, id_asignatura, rol_en_asignatura)
SELECT u.id_usuario, a.id_asignatura, 'ESTUDIANTE'
FROM usuarios u JOIN asignaturas a ON a.nombre = 'Semiologia Clinica'
WHERE u.email = 'estudiante@demo.com'
AND NOT EXISTS (
    SELECT 1 FROM asignatura_usuario au
    WHERE au.id_usuario = u.id_usuario AND au.id_asignatura = a.id_asignatura AND au.rol_en_asignatura = 'ESTUDIANTE'
);
