-- Script de inicialización de la base de datos
-- Se ejecuta automáticamente cuando se crea el contenedor de MySQL

CREATE DATABASE IF NOT EXISTS marketing_automatizado;
USE marketing_automatizado;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de campañas
CREATE TABLE IF NOT EXISTS campanias (
    id_campania INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    nombre_campania VARCHAR(200) NOT NULL,
    objetivo TEXT,
    producto_servicio VARCHAR(200),
    publico_geografico VARCHAR(200),
    publico_demografico VARCHAR(200),
    presupuesto DECIMAL(10, 2),
    canales_marketing JSON,
    problemas_resuelve TEXT,
    mensaje_clave TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_usuario (id_usuario),
    INDEX idx_fecha (fecha_creacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de entregables
CREATE TABLE IF NOT EXISTS entregables (
    id_entregable INT AUTO_INCREMENT PRIMARY KEY,
    id_campania INT NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    tipo_entregable ENUM('pdf', 'imagen', 'video', 'zip') NOT NULL,
    ruta_archivo VARCHAR(500) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_campania) REFERENCES campanias(id_campania) ON DELETE CASCADE,
    INDEX idx_campania (id_campania),
    INDEX idx_tipo (tipo_entregable)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de agentes IA
CREATE TABLE IF NOT EXISTS agentes (
    id_agente INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    categoria VARCHAR(50),
    es_activo INT DEFAULT 1,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_codigo (codigo),
    INDEX idx_categoria (categoria),
    INDEX idx_activo (es_activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de relación campaña-agente
CREATE TABLE IF NOT EXISTS campania_agente (
    id_campania_agente INT AUTO_INCREMENT PRIMARY KEY,
    id_campania INT NOT NULL,
    id_agente INT NOT NULL,
    orden_ejecucion INT DEFAULT 1,
    habilitado TINYINT DEFAULT 1,
    configuracion TEXT,
    creado_en DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_campania) REFERENCES campanias(id_campania) ON DELETE CASCADE,
    FOREIGN KEY (id_agente) REFERENCES agentes(id_agente) ON DELETE CASCADE,
    INDEX idx_campania (id_campania),
    INDEX idx_agente (id_agente),
    INDEX idx_orden (orden_ejecucion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla de ejecuciones de agentes
CREATE TABLE IF NOT EXISTS ejecuciones_agente (
    id_ejecucion INT AUTO_INCREMENT PRIMARY KEY,
    id_campania_agente INT NOT NULL,
    mensaje_en TEXT,
    finalizado_en DATETIME,
    estado VARCHAR(50) DEFAULT 'pendiente',
    salida TEXT,
    mensaje_error TEXT,
    FOREIGN KEY (id_campania_agente) REFERENCES campania_agente(id_campania_agente) ON DELETE CASCADE,
    INDEX idx_campania_agente (id_campania_agente),
    INDEX idx_estado (estado),
    INDEX idx_finalizado (finalizado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar usuario de prueba (password: admin123)
-- Hash generado con password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO usuarios (nombre, email, password) VALUES
('Administrador', 'admin@marketing.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Insertar agentes IA (datos reales del proyecto)
INSERT INTO agentes (codigo, nombre, descripcion, categoria, es_activo) VALUES
('LEV_REQ', 'Agente de levantamiento de requerimientos', 'Recopila objetivos, público y datos base.', 'requerimientos', 1),
('TENDENCIAS', 'Agente de análisis de tendencias', 'Analiza categoría, hashtags y competidores.', 'analisis', 1),
('BUYER_PERSONA', 'Agente generador de buyer persona', 'Define perfiles de clientes objetivo.', 'segmentacion', 1),
('ESTRATEGIA', 'Agente de estrategia de campaña', 'Define objetivos y lineamientos estratégicos.', 'estrategia', 1),
('COPY', 'Agente de copywriting publicitario', 'Genera copys y textos publicitarios.', 'contenido', 1),
('CALENDAR', 'Agente de calendarización', 'Crea calendario de publicaciones.', 'planificacion', 1),
('PLAN_MEDIOS', 'Agente de plan de medios', 'Distribuye contenido por canales.', 'planificacion', 1),
('PUBLICIDAD_SEG', 'Agente de publicidad segmentada', 'Propone segmentaciones.', 'segmentacion', 1),
('VISUAL_BRIEF', 'Agente de visual briefing', 'Define lineamientos visuales.', 'diseno', 1),
('EVAL_CAMP', 'Agente de evaluación', 'Sugiere métricas y evaluación.', 'analisis', 1),
('ADAPT_MULTI', 'Agente de adaptación multiplataforma', 'Adapta contenido a redes.', 'contenido', 1),
('NAMING_BRAND', 'Agente de naming y branding', 'Genera nombres y branding.', 'branding', 1),
('AUTOM_FLOW', 'Agente de automatización de flujos', 'Propone flujos automáticos.', 'automatizacion', 1),
('CONT_VALOR', 'Agente de contenido de valor', 'Crea contenido educativo.', 'contenido', 1),
('FEEDBACK_MEJORA', 'Agente de mejora continua', 'Optimiza campañas.', 'analisis', 1)
ON DUPLICATE KEY UPDATE nombre=nombre;

-- Crear vistas útiles
CREATE OR REPLACE VIEW vista_campanias_completas AS
SELECT 
    c.id_campania,
    c.nombre_campania,
    c.objetivo,
    c.fecha_creacion,
    u.nombre AS nombre_usuario,
    u.email AS email_usuario,
    COUNT(DISTINCT e.id_entregable) AS total_entregables,
    COUNT(DISTINCT ca.id_agente) AS total_agentes
FROM campanias c
LEFT JOIN usuarios u ON c.id_usuario = u.id_usuario
LEFT JOIN entregables e ON c.id_campania = e.id_campania
LEFT JOIN campania_agente ca ON c.id_campania = ca.id_campania
GROUP BY c.id_campania, c.nombre_campania, c.objetivo, c.fecha_creacion, u.nombre, u.email;

-- Vista de agentes activos por categoría
CREATE OR REPLACE VIEW vista_agentes_activos AS
SELECT 
    categoria,
    COUNT(*) AS total_agentes,
    GROUP_CONCAT(nombre SEPARATOR ', ') AS agentes
FROM agentes
WHERE es_activo = 1
GROUP BY categoria;

-- Vista de ejecuciones de agentes por campaña
CREATE OR REPLACE VIEW vista_ejecuciones_campania AS
SELECT 
    c.id_campania,
    c.nombre_campania,
    a.codigo AS codigo_agente,
    a.nombre AS nombre_agente,
    ea.estado,
    ea.finalizado_en,
    ca.orden_ejecucion
FROM ejecuciones_agente ea
JOIN campania_agente ca ON ea.id_campania_agente = ca.id_campania_agente
JOIN campanias c ON ca.id_campania = c.id_campania
JOIN agentes a ON ca.id_agente = a.id_agente
ORDER BY c.id_campania, ca.orden_ejecucion;

-- Vista de agentes por campaña
CREATE OR REPLACE VIEW vista_agentes_por_campania AS
SELECT 
    c.id_campania,
    c.nombre_campania,
    a.codigo AS codigo_agente,
    a.nombre AS nombre_agente,
    a.categoria,
    ca.orden_ejecucion,
    ca.habilitado
FROM campania_agente ca
JOIN campanias c ON ca.id_campania = c.id_campania
JOIN agentes a ON ca.id_agente = a.id_agente
ORDER BY c.id_campania, ca.orden_ejecucion;

-- Procedimiento almacenado para limpiar campañas antiguas
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS limpiar_campanias_antiguas(dias INT)
BEGIN
    DELETE FROM campanias 
    WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL dias DAY);
END //
DELIMITER ;

-- Procedimiento para obtener agentes por categoría
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS obtener_agentes_por_categoria(cat VARCHAR(50))
BEGIN
    SELECT * FROM agentes 
    WHERE categoria = cat AND es_activo = 1
    ORDER BY nombre;
END //
DELIMITER ;

-- Procedimiento para obtener el flujo de agentes de una campaña
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS obtener_flujo_campania(camp_id INT)
BEGIN
    SELECT 
        ca.orden_ejecucion,
        a.codigo,
        a.nombre,
        a.categoria,
        ca.habilitado,
        COALESCE(ea.estado, 'no_ejecutado') AS estado,
        ea.finalizado_en
    FROM campania_agente ca
    JOIN agentes a ON ca.id_agente = a.id_agente
    LEFT JOIN ejecuciones_agente ea ON ca.id_campania_agente = ea.id_campania_agente
    WHERE ca.id_campania = camp_id
    ORDER BY ca.orden_ejecucion;
END //
DELIMITER ;

-- Procedimiento para registrar ejecución de agente
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS registrar_ejecucion_agente(
    camp_agente_id INT,
    msg_entrada TEXT,
    est VARCHAR(50)
)
BEGIN
    INSERT INTO ejecuciones_agente (id_campania_agente, mensaje_en, estado)
    VALUES (camp_agente_id, msg_entrada, est);
    
    SELECT LAST_INSERT_ID() AS id_ejecucion;
END //
DELIMITER ;

-- Procedimiento para finalizar ejecución de agente
DELIMITER //
CREATE PROCEDURE IF NOT EXISTS finalizar_ejecucion_agente(
    ejec_id INT,
    sal TEXT,
    err TEXT
)
BEGIN
    UPDATE ejecuciones_agente 
    SET 
        finalizado_en = NOW(),
        estado = IF(err IS NULL, 'completado', 'error'),
        salida = sal,
        mensaje_error = err
    WHERE id_ejecucion = ejec_id;
END //
DELIMITER ;

-- Trigger para actualizar fecha de modificación de campaña
DELIMITER //
CREATE TRIGGER IF NOT EXISTS before_campania_update
BEFORE UPDATE ON campanias
FOR EACH ROW
BEGIN
    SET NEW.fecha_actualizacion = CURRENT_TIMESTAMP;
END //
DELIMITER ;

-- Trigger para validar orden de ejecución
DELIMITER //
CREATE TRIGGER IF NOT EXISTS before_campania_agente_insert
BEFORE INSERT ON campania_agente
FOR EACH ROW
BEGIN
    IF NEW.orden_ejecucion IS NULL OR NEW.orden_ejecucion < 1 THEN
        SET NEW.orden_ejecucion = (
            SELECT COALESCE(MAX(orden_ejecucion), 0) + 1
            FROM campania_agente
            WHERE id_campania = NEW.id_campania
        );
    END IF;
END //
DELIMITER ;

-- Mensajes de confirmación
SELECT 'Base de datos inicializada correctamente' AS mensaje;
SELECT COUNT(*) AS total_agentes FROM agentes;
SELECT COUNT(*) AS total_usuarios FROM usuarios;
SELECT 'Tablas creadas: usuarios, campanias, entregables, agentes, campania_agente, ejecuciones_agente' AS tablas;
