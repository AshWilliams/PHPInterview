-- Se ejecuta solo en el primer arranque (volumen de datos vacio).
-- MariaDB lo corre contra la base definida en MARIADB_DATABASE.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tasks (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(255)    NOT NULL,
    description TEXT            NULL,
    completed   TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  TIMESTAMP       NULL DEFAULT NULL,
    updated_at  TIMESTAMP       NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tasks (title, description, completed, created_at, updated_at) VALUES
    ('Configurar Docker Compose', 'Levantar app y MariaDB con docker compose', 1, NOW(), NOW()),
    ('Desplegar en Kubernetes', 'Aplicar los manifiestos en un cluster local o AKS', 0, NOW(), NOW()),
    ('Revisar documentación Swagger', 'Probar los endpoints desde /api/documentation', 0, NOW(), NOW());
