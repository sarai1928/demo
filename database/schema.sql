-- ============================================================================
-- NATIONAL SECURITY INTELLIGENCE CENTER - MÉXICO (DEMO)
-- Esquema Relacional MySQL 8.0+
-- Nota: Todos los datos almacenados en esta demostración son FICTICIOS (DEMO).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `nsic_mexico_demo`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `nsic_mexico_demo`;

-- 1. Catálogo de Entidades Federativas (32 estados)
CREATE TABLE IF NOT EXISTS `states` (
  `state_code` CHAR(3) NOT NULL PRIMARY KEY,
  `inegi_code` TINYINT UNSIGNED NOT NULL UNIQUE,
  `state_name` VARCHAR(80) NOT NULL,
  `base_operations` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_detentions` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_firearms_seized` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_vehicles_seized` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_narcotics_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `base_fuel_liters_seized` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `base_property_seizures` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_rescued_people` INT UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Catálogo de Instituciones
CREATE TABLE IF NOT EXISTS `institutions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(120) NOT NULL UNIQUE,
  `short_code` VARCHAR(16) NOT NULL,
  `level` ENUM('federal','estatal','municipal') NOT NULL DEFAULT 'federal',
  `base_operations` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_detentions` INT UNSIGNED NOT NULL DEFAULT 0,
  `base_seizure_events` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 3. Catálogo de Tipos de Operativo
CREATE TABLE IF NOT EXISTS `operation_types` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 4. Catálogo de Categorías de Aseguramiento
CREATE TABLE IF NOT EXISTS `seizure_categories` (
  `id` VARCHAR(32) NOT NULL PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL,
  `default_unit` VARCHAR(24) NOT NULL
) ENGINE=InnoDB;

-- 5. Tendencias Mensuales Base
CREATE TABLE IF NOT EXISTS `monthly_trends` (
  `month_key` CHAR(7) NOT NULL PRIMARY KEY, -- YYYY-MM
  `operations` INT UNSIGNED NOT NULL DEFAULT 0,
  `detentions` INT UNSIGNED NOT NULL DEFAULT 0,
  `seizure_events` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- 6. Eventos / Operativos Registrados
CREATE TABLE IF NOT EXISTS `events` (
  `event_id` VARCHAR(40) NOT NULL PRIMARY KEY,
  `event_date` DATE NOT NULL,
  `state_code` CHAR(3) NOT NULL,
  `municipality` VARCHAR(120) NOT NULL,
  `institution_name` VARCHAR(120) NOT NULL,
  `operation_type` VARCHAR(80) NOT NULL,
  `status` ENUM('borrador','pendiente_revision','validado','rechazado','publicado','rectificado') NOT NULL DEFAULT 'borrador',
  `detentions_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `priority_targets_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `rescued_people_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `source` VARCHAR(255) NOT NULL DEFAULT 'Registro DEMO',
  `sensitivity` VARCHAR(40) NOT NULL DEFAULT 'agregado_demo',
  `notes` TEXT NULL,
  `is_user_created` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_events_date` (`event_date`),
  INDEX `idx_events_state` (`state_code`),
  INDEX `idx_events_status` (`status`),
  INDEX `idx_events_institution` (`institution_name`),
  CONSTRAINT `fk_events_state` FOREIGN KEY (`state_code`) REFERENCES `states`(`state_code`) ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. Instituciones Participantes en Operativos Interinstitucionales (evita doble conteo)
CREATE TABLE IF NOT EXISTS `event_participants` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` VARCHAR(40) NOT NULL,
  `institution_name` VARCHAR(120) NOT NULL,
  `role` ENUM('responsable','participante') NOT NULL DEFAULT 'participante',
  UNIQUE KEY `uk_event_inst` (`event_id`, `institution_name`),
  CONSTRAINT `fk_ep_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Detalle Individual de Personas Detenidas (sin confundir con sentencias)
CREATE TABLE IF NOT EXISTS `event_detentions` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` VARCHAR(40) NOT NULL,
  `alias_or_code` VARCHAR(80) NOT NULL,
  `is_priority_target` TINYINT(1) NOT NULL DEFAULT 0,
  `procedural_note` VARCHAR(120) NOT NULL DEFAULT 'Persona detenida (sin vinculación registrada)',
  CONSTRAINT `fk_ed_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. Detalle de Aseguramientos y Decomisos (unidades estrictamente tipificadas)
CREATE TABLE IF NOT EXISTS `event_seizures` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` VARCHAR(40) NOT NULL,
  `category` VARCHAR(32) NOT NULL,
  `subcategory` VARCHAR(80) NULL,
  `label` VARCHAR(120) NOT NULL,
  `quantity` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `unit` VARCHAR(24) NOT NULL,
  INDEX `idx_seizures_cat` (`category`),
  CONSTRAINT `fk_es_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. Bitácora de Auditoría y Validación
CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `event_id` VARCHAR(40) NULL,
  `action` VARCHAR(60) NOT NULL,
  `actor` VARCHAR(80) NOT NULL DEFAULT 'Analista DEMO',
  `details` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Vista Ejecutiva: Solo eventos validados/publicados (regla de calidad de datos)
CREATE OR REPLACE VIEW `v_executive_events` AS
SELECT *
FROM `events`
WHERE `status` IN ('validado', 'publicado', 'rectificado');
