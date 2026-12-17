-- Migracion economia Camino al Reino

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS sabiduria INT NOT NULL DEFAULT 0 AFTER xp;

CREATE TABLE IF NOT EXISTS recompensas_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tipo VARCHAR(60) NOT NULL,
    valor INT NOT NULL DEFAULT 0,
    detalle VARCHAR(255) DEFAULT '',
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_recompensas_log_user (user_id),
    INDEX idx_recompensas_log_tipo (tipo),
    CONSTRAINT fk_recompensas_log_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS config_economia (
    clave VARCHAR(80) PRIMARY KEY,
    valor INT NOT NULL DEFAULT 0
);

INSERT INTO config_economia (clave, valor) VALUES
('sabiduria_respuesta_correcta', 2),
('sabiduria_nivel_completado', 10),
('sabiduria_bonus_racha', 5),
('xp_por_nivel_base', 15),
('bonus_racha_activo', 1),
('bonus_logros_activo', 1)
ON DUPLICATE KEY UPDATE valor = VALUES(valor);
