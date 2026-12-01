-- Tabla para los mensajes del formulario de contacto de la portada
USE gfi_db;

CREATE TABLE IF NOT EXISTS CONTACTO (
    id_contacto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL,
    telefono VARCHAR(10),
    mensaje VARCHAR(500) NOT NULL,
    fecha_envio DATE NOT NULL
);
