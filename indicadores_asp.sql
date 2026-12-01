-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         8.4.3 - MySQL Community Server - GPL
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para indicadores_asp
CREATE DATABASE IF NOT EXISTS `indicadores_asp` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `indicadores_asp`;

-- Volcando estructura para tabla indicadores_asp.alertas
CREATE TABLE IF NOT EXISTS `alertas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `alerta_regla_id` bigint unsigned NOT NULL,
  `indicadores_id` bigint unsigned DEFAULT NULL,
  `establecimientos_id` bigint unsigned NOT NULL,
  `ano` int NOT NULL,
  `mes` tinyint NOT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `brecha_detectada` decimal(8,2) DEFAULT NULL,
  `estado` enum('Pendiente','Revisada','Resuelta') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pendiente',
  `observacion_gestion` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alertas_indicadores_id_foreign` (`indicadores_id`),
  KEY `alertas_ano_mes_estado_index` (`ano`,`mes`,`estado`),
  KEY `alertas_establecimientos_id_index` (`establecimientos_id`),
  KEY `alertas_alerta_regla_id_ano_mes_index` (`alerta_regla_id`,`ano`,`mes`),
  CONSTRAINT `alertas_alerta_regla_id_foreign` FOREIGN KEY (`alerta_regla_id`) REFERENCES `alerta_reglas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alertas_establecimientos_id_foreign` FOREIGN KEY (`establecimientos_id`) REFERENCES `establecimientos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alertas_indicadores_id_foreign` FOREIGN KEY (`indicadores_id`) REFERENCES `indicadores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.alertas: ~6 rows (aproximadamente)
INSERT INTO `alertas` (`id`, `alerta_regla_id`, `indicadores_id`, `establecimientos_id`, `ano`, `mes`, `mensaje`, `brecha_detectada`, `estado`, `observacion_gestion`, `created_at`, `updated_at`) VALUES
	(1, 4, NULL, 5, 2026, 11, 'CECOSF 8 de Mayo: no registra ninguna medición para el período.', NULL, 'Revisada', NULL, '2026-11-18 01:47:44', '2026-11-18 01:49:26'),
	(2, 4, NULL, 6, 2026, 11, 'CECOSF Los Lobos - La Gloria: no registra ninguna medición para el período.', NULL, 'Pendiente', NULL, '2026-11-18 01:47:44', '2026-11-18 01:47:44'),
	(3, 4, NULL, 2, 2026, 11, 'CESFAM Alcalde Leocán Portus Govinden: no registra ninguna medición para el período.', NULL, 'Pendiente', NULL, '2026-11-18 01:47:44', '2026-11-18 01:47:44'),
	(4, 4, NULL, 4, 2026, 11, 'CESFAM Los Cerros: no registra ninguna medición para el período.', NULL, 'Revisada', NULL, '2026-11-18 01:47:44', '2026-11-18 01:49:05'),
	(5, 4, NULL, 3, 2026, 11, 'CESFAM Paulina Avendaño Pereda: no registra ninguna medición para el período.', NULL, 'Pendiente', NULL, '2026-11-18 01:47:44', '2026-11-18 01:47:44'),
	(6, 4, NULL, 1, 2026, 11, 'CESFAM San Vicente: no registra ninguna medición para el período.', NULL, 'Pendiente', NULL, '2026-11-18 01:47:44', '2026-11-18 01:47:44');

-- Volcando estructura para tabla indicadores_asp.alerta_reglas
CREATE TABLE IF NOT EXISTS `alerta_reglas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `severidad` enum('Crítica','Advertencia','Informativa') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `alerta_reglas_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.alerta_reglas: ~10 rows (aproximadamente)
INSERT INTO `alerta_reglas` (`id`, `codigo`, `nombre`, `descripcion`, `severidad`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'REG-01', 'Incumplimiento crítico de meta', 'La medición del mes queda en estado Crítico: el avance es inferior al 85 % de la meta del indicador.', 'Crítica', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(2, 'REG-02', 'Meta en riesgo', 'La medición del mes está En Riesgo con un avance entre 85 % y 94 % de la meta.', 'Advertencia', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(3, 'REG-03', 'Tendencia descendente sostenida', 'El avance respecto de la meta baja durante 3 meses consecutivos y el indicador aún no cumple.', 'Advertencia', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(4, 'REG-04', 'Sin registro de mediciones', 'El establecimiento no cargó ninguna medición del mes, o un indicador que se reportaba el mes anterior dejó de reportarse.', 'Crítica', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(5, 'REG-05', 'Proyección anual en riesgo crítico', 'La proyección estadística a diciembre queda bajo el 85 % de la meta (requiere al menos 3 meses de datos).', 'Crítica', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(6, 'REG-06', 'Caída abrupta mensual', 'El avance respecto de la meta cae 20 puntos o más frente al mes anterior.', 'Advertencia', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(7, 'REG-07', 'Cercano a la meta', 'El indicador está En Riesgo con un avance de 95 % o más de la meta: un refuerzo puntual permite cerrar la brecha.', 'Informativa', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(8, 'REG-08', 'Denominador en cero', 'La medición tiene denominador 0 o sin dato: no es posible calcular cumplimiento, por lo que el resultado no es confiable.', 'Advertencia', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(9, 'REG-09', 'Dato inconsistente', 'El numerador es mayor que el denominador en un indicador porcentual, o existen valores negativos.', 'Advertencia', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(10, 'REG-10', 'Acumulación de indicadores críticos', 'El establecimiento tiene 3 o más indicadores en estado Crítico en el mismo período.', 'Crítica', 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00');

-- Volcando estructura para tabla indicadores_asp.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.cache: ~2 rows (aproximadamente)
INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
	('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1794954623),
	('laravel-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1794954623;', 1794954623);

-- Volcando estructura para tabla indicadores_asp.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.cache_locks: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.compromisos
CREATE TABLE IF NOT EXISTS `compromisos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('Local','Externo (SST)') COLLATE utf8mb4_unicode_ci NOT NULL,
  `responsable` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_anual` decimal(10,2) NOT NULL,
  `target_unit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `compromisos_codigo_unique` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.compromisos: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.deis_atenciones_urgencia
CREATE TABLE IF NOT EXISTS `deis_atenciones_urgencia` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo_establecimiento` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_establecimiento` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_establecimiento` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_causa` smallint unsigned NOT NULL,
  `glosa_causa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `anio` smallint unsigned NOT NULL,
  `semana` tinyint unsigned NOT NULL,
  `total` int unsigned NOT NULL DEFAULT '0',
  `menores_1` int unsigned NOT NULL DEFAULT '0',
  `de_1_a_4` int unsigned NOT NULL DEFAULT '0',
  `de_5_a_14` int unsigned NOT NULL DEFAULT '0',
  `de_15_a_64` int unsigned NOT NULL DEFAULT '0',
  `de_65_y_mas` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deis_urgencia_unica` (`codigo_establecimiento`,`id_causa`,`anio`,`semana`),
  KEY `deis_urgencia_anio_causa` (`anio`,`id_causa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.deis_atenciones_urgencia: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.deis_defunciones
CREATE TABLE IF NOT EXISTS `deis_defunciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `anio` smallint unsigned NOT NULL,
  `mes` tinyint unsigned NOT NULL,
  `sexo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo_edad` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capitulo_codigo` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capitulo_glosa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deis_defuncion_unica` (`anio`,`mes`,`sexo`,`grupo_edad`,`capitulo_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.deis_defunciones: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.deis_egresos
CREATE TABLE IF NOT EXISTS `deis_egresos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `anio` smallint unsigned NOT NULL,
  `pertenencia` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sexo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grupo_edad` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capitulo_codigo` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capitulo_glosa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `condicion` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `egresos` int unsigned NOT NULL DEFAULT '0',
  `dias_estada` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `deis_egreso_unico` (`anio`,`pertenencia`,`sexo`,`grupo_edad`,`capitulo_codigo`,`condicion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.deis_egresos: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.deis_importaciones
CREATE TABLE IF NOT EXISTS `deis_importaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dataset` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `origen` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estado` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filas_leidas` bigint unsigned NOT NULL DEFAULT '0',
  `filas_comuna` int unsigned NOT NULL DEFAULT '0',
  `registros_guardados` int unsigned NOT NULL DEFAULT '0',
  `mensaje` text COLLATE utf8mb4_unicode_ci,
  `user_id` bigint unsigned DEFAULT NULL,
  `iniciado_en` timestamp NULL DEFAULT NULL,
  `finalizado_en` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `deis_importaciones_user_id_foreign` (`user_id`),
  KEY `deis_importaciones_dataset_index` (`dataset`),
  CONSTRAINT `deis_importaciones_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.deis_importaciones: ~2 rows (aproximadamente)
INSERT INTO `deis_importaciones` (`id`, `dataset`, `origen`, `estado`, `filas_leidas`, `filas_comuna`, `registros_guardados`, `mensaje`, `user_id`, `iniciado_en`, `finalizado_en`, `created_at`, `updated_at`) VALUES
	(1, 'urgencias', 'https://repositoriodeis.minsal.cl/SistemaAtencionesUrgencia/AtencionesUrgencia{anio}.zip', 'pendiente', 0, 0, 0, NULL, NULL, NULL, NULL, '2026-11-18 01:29:55', '2026-11-18 01:29:55'),
	(2, 'defunciones', 'https://repositoriodeis.minsal.cl/DatosAbiertos/VITALES/DEFUNCIONES_FUENTE_DEIS_{desde}_{hasta}_{fecha}.zip', 'pendiente', 0, 0, 0, NULL, NULL, NULL, NULL, '2026-11-18 01:29:56', '2026-11-18 01:29:56'),
	(3, 'egresos', 'https://repositoriodeis.minsal.cl/DatosAbiertos/EGRESOS/EGRESOS_{anio}.zip', 'pendiente', 0, 0, 0, NULL, NULL, NULL, NULL, '2026-11-18 01:29:56', '2026-11-18 01:29:56');

-- Volcando estructura para tabla indicadores_asp.establecimientos
CREATE TABLE IF NOT EXISTS `establecimientos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_deis` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo` enum('CESFAM','CECOSF','SAR','SAPU','DAS') COLLATE utf8mb4_unicode_ci NOT NULL,
  `poblacion_inscrita` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `establecimientos_codigo_deis_index` (`codigo_deis`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.establecimientos: ~6 rows (aproximadamente)
INSERT INTO `establecimientos` (`id`, `nombre`, `codigo_deis`, `tipo`, `poblacion_inscrita`, `is_active`, `created_at`, `updated_at`) VALUES
	(1, 'CESFAM San Vicente', '119302', 'CESFAM', 28500, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(2, 'CESFAM Alcalde Leocán Portus Govinden', '119303', 'CESFAM', 26000, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(3, 'CESFAM Paulina Avendaño Pereda', '119307', 'CESFAM', 45600, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(4, 'CESFAM Los Cerros', '119308', 'CESFAM', 28000, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(5, 'CECOSF 8 de Mayo', '119702', 'CECOSF', 5000, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(6, 'CECOSF Los Lobos - La Gloria', '119711', 'CECOSF', 3500, 1, '2026-11-18 01:26:00', '2026-11-18 01:26:00');

-- Volcando estructura para tabla indicadores_asp.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.failed_jobs: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.indicadores
CREATE TABLE IF NOT EXISTS `indicadores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('Meta Sanitaria','IAAPS','Ministerial') COLLATE utf8mb4_unicode_ci NOT NULL,
  `numerador_description` text COLLATE utf8mb4_unicode_ci,
  `denominador_description` text COLLATE utf8mb4_unicode_ci,
  `target_value` decimal(5,2) NOT NULL,
  `periodicidad` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fu` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `indicadores_codigo_unique` (`codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.indicadores: ~32 rows (aproximadamente)
INSERT INTO `indicadores` (`id`, `codigo`, `nombre`, `tipo`, `numerador_description`, `denominador_description`, `target_value`, `periodicidad`, `fu`, `is_active`) VALUES
	(1, 'MS-01', 'Recuperación del desarrollo psicomotor en niños y niñas de 12 a 23 meses', 'Meta Sanitaria', 'Nº de niñas y niños de 12 a 23 meses diagnosticados con riesgo del desarrollo psicomotor (DSM) recuperados en el periodo de enero a diciembre de 2026', 'Nº de niñas y niños de 12 a 23 meses diagnosticados en su primera evaluación con riesgo del desarrollo psicomotor de octubre 2025 a septiembre de 2026', 90.00, 'Mensual', 'REM-A', 1),
	(2, 'MS-02', 'Detección precoz del cáncer de cuello uterino', 'Meta Sanitaria', 'N° logrado de personas de 25 a 64 años inscritas validadas por FONASA, con PAP o Test de VPH vigente a diciembre 2026', 'N° de personas de 25 a 64 años inscritas validadas por FONASA para el año 2026', 80.00, 'Semestral', 'REM-P', 1),
	(3, 'MS-03.A', 'Control con enfoque de riesgo odontológico en población de 0 a 9 años', 'Meta Sanitaria', 'Nº de niños y niñas de 0 a 9 años en control con enfoque de riesgo odontológico y pauta CERO aplicada en el periodo enero a diciembre 2026', 'N° total de niños y niñas inscritos validados de 0 a 9 años, año 2026', 60.00, 'Mensual', 'REM-A', 1),
	(4, 'MS-03.B', 'Niños y niñas de 6 años libres de caries', 'Meta Sanitaria', 'Nº de niños y niñas de 6 años con CEOD igual a 0 en el periodo enero a diciembre 2026', 'Nº total de niños y niñas inscritos validados de 6 años, año 2026', 50.00, 'Mensual', 'REM-A', 1),
	(5, 'MS-04', 'Cobertura efectiva de diabetes mellitus tipo 2 (DM2) en personas de 15 años y más', 'Meta Sanitaria', 'N° de personas con DM2 de 15 a 79 años con HbA1c < 7% más N° de personas con DM2 de 80 y más años con HbA1c < 8% según último control vigente en los últimos 12 meses', 'N° Total de personas de 15 años y más con DM2 estimadas según prevalencia (ENS 2016-17)', 29.00, 'Semestral', 'REM-P', 1),
	(6, 'MS-04.B', 'Evaluación anual de los pies en personas con diabetes mellitus 2 bajo control de 15 y más años', 'Meta Sanitaria', 'N° de personas de 15 años y más con DM2 bajo control, con evaluación de pie diabético vigente, en los últimos 12 meses', 'N° de personas de 15 años y más con DM2 bajo control en los últimos 12 meses', 90.00, 'Semestral', 'REM-P', 1),
	(7, 'MS-05', 'Cobertura efectiva de tratamiento en personas de 15 años y más con Hipertensión Arterial (HTA)', 'Meta Sanitaria', 'Nº personas con hipertensión arterial de 15 a 79 años con PA <140/90 mmHg más N° personas de 80 y más años con PA <150/90 mmHg según último control vigente en los últimos 12 meses', 'Total de personas de 15 y más años con hipertensión arterial estimadas según prevalencia (ENS 2016-17)', 54.00, 'Semestral', 'REM-P', 1),
	(8, 'MS-06', 'Lactancia materna exclusiva (LME) en niños y niñas al sexto mes de vida', 'Meta Sanitaria', 'N° de niños y niñas controlados que al control de salud del sexto mes recibieron LME', 'N° de niños y niñas con control de salud del sexto mes realizado en el periodo de enero a diciembre de 2026', 60.00, 'Mensual', 'REM-A', 1),
	(9, 'MS-07', 'Cobertura efectiva de tratamiento en personas con asma y EPOC (5 años y más)', 'Meta Sanitaria', 'N° de personas con EPOC de 40 años y más que logran nivel de control adecuado más N° de personas con asma de 5 años y más que logran nivel de control controlado durante el año 2026', 'N° Total de personas con EPOC de 40 años y más más N° de personas con asma de 5 años y más esperadas según prevalencia nacional para año 2026', 65.00, 'Mensual', 'REM-P', 1),
	(10, 'MS-08', 'Plan de trabajo en salud comunitaria', 'Meta Sanitaria', 'Plan de Salud Comunitaria elaborado, ejecutado y evaluado participativamente en el 100% de las comunas o establecimientos comprometidos', 'Total de comunas o establecimientos comprometidos', 100.00, 'Mensual', 'REM-A', 1),
	(11, 'IAAPS-01', 'Porcentaje de Centros de Salud autoevaluados mediante instrumento MAIS', 'IAAPS', 'N° de centros de salud de la comuna autoevaluados en MAIS', 'N° de establecimientos de salud de la comuna año 2025', 100.00, 'Anual', 'DEIS', 1),
	(12, 'IAAPS-02.1', 'Acceso a la atención de salud en horario extendido', 'IAAPS', 'N° establecimientos funcionando de 8:00 a 20:00 lun-vie y sáb 9:00 a 13:00', 'N° total de establecimientos visitados', 100.00, 'Semestral', 'DEIS', 1),
	(13, 'IAAPS-02.2', 'Disponibilidad de fármacos trazadores', 'IAAPS', 'N° de fármacos trazadores disponibles', 'N° total de fármacos trazadores', 100.00, 'Mensual', 'DEIS', 1),
	(14, 'IAAPS-03', 'Tasa de consultas médicas de morbilidad', 'IAAPS', 'N° de consultas de morbilidad realizadas por profesional médico', 'Población inscrita validada', 1.25, 'Mensual', 'REM-A', 1),
	(15, 'IAAPS-04', 'Porcentaje de derivación al nivel secundario', 'IAAPS', 'N° SIC de controles y consultas médicas generadas en APS', 'N° total de controles y consultas médicas realizadas en APS', 10.00, 'Mensual', 'REM-A', 1),
	(16, 'IAAPS-05', 'Tasa de Visita Domiciliaria Integral', 'IAAPS', 'N° visitas domiciliarias integrales realizadas', 'N° de familias (población inscrita validada / 3,3)', 0.15, 'Mensual', 'REM-A', 1),
	(17, 'IAAPS-06.1A', 'Cobertura examen de medicina preventiva en mujeres de 20 a 64 años', 'IAAPS', 'N° de EMP realizado en población de mujeres de 20 a 64 años', 'Población de mujeres de 20 a 64 años inscrita validada - Población embarazada de 20 a 54 años', 30.00, 'Mensual', 'REM-A', 1),
	(18, 'IAAPS-06.1B', 'Cobertura examen de medicina preventiva en hombres de 20 a 64 años', 'IAAPS', 'N° de EMP realizado en población de hombres de 20 a 64 años', 'Población de hombres de 20 a 64 años inscrita validada', 25.00, 'Mensual', 'REM-A', 1),
	(19, 'IAAPS-06.2', 'Cobertura de examen de medicina preventiva del adulto de 65 años y más', 'IAAPS', 'N° de adultos de 65 y más años con examen de medicina preventiva', 'Población inscrita validada de 65 años y más', 50.00, 'Mensual', 'REM-A', 1),
	(20, 'IAAPS-07', 'Cobertura de Evaluación del Desarrollo Psicomotor en niños(as) de 12 a 23 meses bajo control', 'IAAPS', 'N° de niños y niñas de 12 a 23 meses con evaluación de desarrollo psicomotor', 'N° de niños y niñas 12 a 23 meses bajo control', 94.00, 'Mensual', 'REM-A', 1),
	(21, 'IAAPS-08', 'Cobertura de control de salud integral a adolescentes de 10 a 19 años', 'IAAPS', 'N° de controles de salud integral realizados a adolescentes de 10 a 19 años', 'Población total de adolescente de 10 a 19 años inscrita validada', 22.00, 'Trimestral', 'REM-A', 1),
	(22, 'IAAPS-09.1', 'Cobertura atención integral a personas con factores de riesgo y trastornos mentales', 'IAAPS', 'N° de personas con factores de riesgo/trastornos mentales bajo control de 0 y más años', 'N° de personas esperadas según prevalencia', 23.00, 'Semestral', 'REM-P', 1),
	(23, 'IAAPS-09.2', 'Tasa de controles de atención Integral en salud mental', 'IAAPS', 'N° de controles de salud mental totales realizados a personas de 0 y más años', 'N° de personas bajo control en el programa de salud mental de 0 y más años', 3.50, 'Semestral', 'REM-P', 1),
	(24, 'IAAPS-09.3', 'Personas egresadas por alta clínica en salud mental de 0 y más años', 'IAAPS', 'N° de personas egresadas por alta clínica de 0 y más año', 'N° de personas bajo control en el programa de salud mental de 0 y más años', 15.00, 'Semestral', 'REM-P', 1),
	(25, 'IAAPS-10', 'Cumplimiento de garantías explícitas en salud (GES) en Atención Primaria', 'IAAPS', 'N° garantías cumplidas + exceptuadas + incumplidas atendidas', 'Total garantías exigibles y retrasadas acumuladas', 95.00, 'Mensual', 'SIGGES', 1),
	(26, 'IAAPS-11', 'Cobertura de vacunación anti-influenza en población objetivo', 'IAAPS', 'Número de personas pertenecientes a grupos objetivos vacunados con anti-influenza', 'Total de población inscrita validada de los grupos objetivos', 85.00, 'Anual', 'DEIS', 1),
	(27, 'IAAPS-12', 'Ingreso precoz de mujeres a control de embarazo antes de las 14 semanas', 'IAAPS', 'N° de mujeres embarazadas ingresadas antes de las 14 semanas a control', 'Total de mujeres embarazadas ingresadas a control', 85.00, 'Mensual', 'REM-A', 1),
	(28, 'IAAPS-13', 'Cobertura adolescentes 15 a 19 años con método de regulación de la fertilidad', 'IAAPS', 'N° de adolescentes de 15 a 19 años inscritos que usan método de regulación de la fertilidad', 'Total adolescentes de 15 a 19 años inscritos', 35.00, 'Mensual', 'REM-A', 1),
	(29, 'IAAPS-14', 'Cobertura de diabetes mellitus 2 en personas de 15 y más años', 'IAAPS', 'N° de personas de 15 años y más con diabetes mellitus 2 bajo control', 'Total de personas con DM2 de 15 y más años esperados según prevalencia etaria', 55.00, 'Semestral', 'REM-P', 1),
	(30, 'IAAPS-15', 'Cobertura de hipertensión arterial en personas de 15 y más años', 'IAAPS', 'N° de personas de 15 años y más con hipertensión arterial bajo control', 'Total de personas con HTA de 15 y más años esperados según prevalencia etaria', 65.00, 'Semestral', 'REM-P', 1),
	(31, 'IAAPS-16', 'Proporción de niñas y niños menores de 3 años libre de caries (CEOD = 0)', 'IAAPS', 'N° de niños y niñas menores de 3 años con registro CEOD = 0', 'N° de niñas y niños menores de 3 años inscritos', 75.00, 'Mensual', 'REM-A', 1),
	(32, 'IAAPS-17', 'Prevalencia de normalidad nutricional en menores de 2 años bajo control', 'IAAPS', 'N° de niños y niñas menores de 2 años con estado nutricional normal', 'N° de niñas y niños menores de 2 bajo control', 65.00, 'Mensual', 'REM-P', 1);

-- Volcando estructura para tabla indicadores_asp.indicador_medidas
CREATE TABLE IF NOT EXISTS `indicador_medidas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `indicadores_id` bigint unsigned NOT NULL,
  `establecimientos_id` bigint unsigned NOT NULL,
  `ano` int NOT NULL,
  `mes` tinyint NOT NULL,
  `numerador_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `denominador_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `porcentaje_cumplimiento` decimal(5,2) NOT NULL DEFAULT '0.00',
  `status` enum('Cumpliendo','En Riesgo','Crítico') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Cumpliendo',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `measurement_unique` (`indicadores_id`,`establecimientos_id`,`ano`,`mes`),
  KEY `indicador_medidas_establecimientos_id_foreign` (`establecimientos_id`),
  CONSTRAINT `indicador_medidas_establecimientos_id_foreign` FOREIGN KEY (`establecimientos_id`) REFERENCES `establecimientos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `indicador_medidas_indicadores_id_foreign` FOREIGN KEY (`indicadores_id`) REFERENCES `indicadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.indicador_medidas: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.jobs: ~3 rows (aproximadamente)
INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
	(1, 'default', '{"uuid":"7561e274-d647-411b-9548-2e14283fde27","displayName":"App\\\\Jobs\\\\ImportarDatasetDeis","job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":1,"maxExceptions":null,"failOnTimeout":false,"backoff":null,"timeout":1800,"retryUntil":null,"deleteWhenMissingModels":false,"data":{"commandName":"App\\\\Jobs\\\\ImportarDatasetDeis","command":"O:28:\\"App\\\\Jobs\\\\ImportarDatasetDeis\\":2:{s:7:\\"dataset\\";s:9:\\"urgencias\\";s:13:\\"importacionId\\";i:1;}","batchId":null},"createdAt":1794954596,"delay":null}', 0, NULL, 1794954596, 1794954596),
	(2, 'default', '{"uuid":"ea00f215-cf03-4673-a746-aef042fc4bff","displayName":"App\\\\Jobs\\\\ImportarDatasetDeis","job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":1,"maxExceptions":null,"failOnTimeout":false,"backoff":null,"timeout":1800,"retryUntil":null,"deleteWhenMissingModels":false,"data":{"commandName":"App\\\\Jobs\\\\ImportarDatasetDeis","command":"O:28:\\"App\\\\Jobs\\\\ImportarDatasetDeis\\":2:{s:7:\\"dataset\\";s:11:\\"defunciones\\";s:13:\\"importacionId\\";i:2;}","batchId":null},"createdAt":1794954596,"delay":null}', 0, NULL, 1794954596, 1794954596),
	(3, 'default', '{"uuid":"2e62e042-c3c6-4af3-bc83-b5c41c648eb4","displayName":"App\\\\Jobs\\\\ImportarDatasetDeis","job":"Illuminate\\\\Queue\\\\CallQueuedHandler@call","maxTries":1,"maxExceptions":null,"failOnTimeout":false,"backoff":null,"timeout":1800,"retryUntil":null,"deleteWhenMissingModels":false,"data":{"commandName":"App\\\\Jobs\\\\ImportarDatasetDeis","command":"O:28:\\"App\\\\Jobs\\\\ImportarDatasetDeis\\":2:{s:7:\\"dataset\\";s:7:\\"egresos\\";s:13:\\"importacionId\\";i:3;}","batchId":null},"createdAt":1794954596,"delay":null}', 0, NULL, 1794954596, 1794954596);

-- Volcando estructura para tabla indicadores_asp.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.job_batches: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.migrations: ~0 rows (aproximadamente)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2026_09_08_113249_create_establecimientos_table', 1),
	(5, '2026_09_08_113315_create_indicadores_table', 1),
	(6, '2026_09_08_113327_create_compromisos_table', 1),
	(7, '2026_09_08_113342_create_indicador_medidas_table', 1),
	(8, '2026_09_29_041842_create_permission_tables', 1),
	(9, '2026_10_13_152825_add_codigo_deis_to_establecimientos_table', 1),
	(10, '2026_10_19_024612_create_rem_mappings_table', 1),
	(11, '2026_10_27_231740_create_deis_atenciones_urgencia_table', 1),
	(12, '2026_10_27_231741_create_deis_defunciones_table', 1),
	(13, '2026_10_27_231742_create_deis_egresos_table', 1),
	(14, '2026_10_27_231743_create_deis_importaciones_table', 1),
	(15, '2026_11_01_100000_create_alerta_reglas_table', 1),
	(16, '2026_11_01_100001_create_alertas_table', 1),
	(17, '2026_11_05_173412_create_notificaciones_table', 1);

-- Volcando estructura para tabla indicadores_asp.model_has_permissions
CREATE TABLE IF NOT EXISTS `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.model_has_permissions: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.model_has_roles
CREATE TABLE IF NOT EXISTS `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.model_has_roles: ~15 rows (aproximadamente)
INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`) VALUES
	(1, 'App\\Models\\User', 1),
	(2, 'App\\Models\\User', 2),
	(2, 'App\\Models\\User', 3),
	(2, 'App\\Models\\User', 4),
	(2, 'App\\Models\\User', 5),
	(2, 'App\\Models\\User', 6),
	(2, 'App\\Models\\User', 7),
	(2, 'App\\Models\\User', 8),
	(2, 'App\\Models\\User', 9),
	(2, 'App\\Models\\User', 10),
	(2, 'App\\Models\\User', 11),
	(2, 'App\\Models\\User', 12),
	(2, 'App\\Models\\User', 13),
	(2, 'App\\Models\\User', 14),
	(2, 'App\\Models\\User', 15);

-- Volcando estructura para tabla indicadores_asp.notificaciones
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `tipo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `leida_en` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notificaciones_user_id_leida_en_index` (`user_id`,`leida_en`),
  CONSTRAINT `notificaciones_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.notificaciones: ~16 rows (aproximadamente)
INSERT INTO `notificaciones` (`id`, `user_id`, `tipo`, `mensaje`, `leida_en`, `created_at`, `updated_at`) VALUES
	(1, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:47:45', '2026-11-18 01:53:21'),
	(2, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:32', '2026-11-18 01:53:21'),
	(3, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:33', '2026-11-18 01:53:21'),
	(4, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:37', '2026-11-18 01:53:21'),
	(5, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:39', '2026-11-18 01:53:21'),
	(6, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:53', '2026-11-18 01:53:21'),
	(7, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:48:54', '2026-11-18 01:53:21'),
	(8, 1, 'success', 'Alerta actualizada: Revisada.', '2026-11-18 01:53:21', '2026-11-18 01:49:05', '2026-11-18 01:53:21'),
	(9, 1, 'success', 'Alerta actualizada: Revisada.', '2026-11-18 01:53:21', '2026-11-18 01:49:06', '2026-11-18 01:53:21'),
	(10, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:14', '2026-11-18 01:53:21'),
	(11, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:16', '2026-11-18 01:53:21'),
	(12, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:17', '2026-11-18 01:53:21'),
	(13, 1, 'success', 'Alerta actualizada: Revisada.', '2026-11-18 01:53:21', '2026-11-18 01:49:26', '2026-11-18 01:53:21'),
	(14, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:33', '2026-11-18 01:53:21'),
	(15, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:57', '2026-11-18 01:53:21'),
	(16, 1, 'success', 'Evaluación completada: 6 alerta(s) detectada(s).', '2026-11-18 01:53:21', '2026-11-18 01:49:59', '2026-11-18 01:53:21');

-- Volcando estructura para tabla indicadores_asp.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.password_reset_tokens: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.permissions
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.permissions: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.rem_mappings
CREATE TABLE IF NOT EXISTS `rem_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `indicadores_id` bigint unsigned NOT NULL,
  `hoja` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `celda_numerador` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `celda_denominador` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seccion` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rem_mappings_indicadores_id_foreign` (`indicadores_id`),
  CONSTRAINT `rem_mappings_indicadores_id_foreign` FOREIGN KEY (`indicadores_id`) REFERENCES `indicadores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.rem_mappings: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.roles: ~2 rows (aproximadamente)
INSERT INTO `roles` (`id`, `name`, `guard_name`, `created_at`, `updated_at`) VALUES
	(1, 'Admin', 'web', '2026-11-18 01:26:00', '2026-11-18 01:26:00'),
	(2, 'Usuario', 'web', '2026-11-18 01:26:00', '2026-11-18 01:26:00');

-- Volcando estructura para tabla indicadores_asp.role_has_permissions
CREATE TABLE IF NOT EXISTS `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.role_has_permissions: ~0 rows (aproximadamente)

-- Volcando estructura para tabla indicadores_asp.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.sessions: ~3 rows (aproximadamente)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('36nB37WECJ4UfpZBSNK5UhBi0Sw8p9sYiMdbrcF0', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.145.2 Chrome/150.0.7871.250 Electron/43.8.3 Safari/537.36', 'eyJfdG9rZW4iOiJ3aFVzRGt4WW54MW9KTE1lU25jVHdUZlRHck1yS1d2aGhRUVV0NkJVIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19', 1794955969),
	('a04uwDryhGdWLZh4MB7BAfIklzKX6OwSS4K6oZ3l', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJpWXNKNzI2NHVuMlgxZ1dEVzJ2bjJ2NUtubmRWZTAxWmF5a2RMU1ZSIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDAiLCJyb3V0ZSI6ImxvZ2luIn19', 1794956015),
	('AiHLAxXg1Wy7m62cip9Fguo1Khs2k4ZsLJfDlwaM', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiJpSWFBVVRJOEtHQzV3STFEU2dwTXA4b21yNTRJcnk4VDZSNnMzWnVoIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==', 1794956012);

-- Volcando estructura para tabla indicadores_asp.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `apellido` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla indicadores_asp.users: ~15 rows (aproximadamente)
INSERT INTO `users` (`id`, `name`, `apellido`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
	(1, 'Admin', 'DAS', 'admin@das.cl', '2026-11-18 01:26:01', '$2y$12$UOsb8OFTyuGQAcw/tWnrE.32Z9MAzkYwGlduqgd6WswJDFU36sVB2', 'tS6AjO3baaJMFE3O5AmYfSDalW43nigdgirnBoPfZqNzgPU64OTSNU5q8CQT', '2026-11-18 01:26:01', '2026-11-18 01:26:01'),
	(2, 'Usuario', 'Prueba', 'usuario@das.cl', '2026-11-18 01:26:02', '$2y$12$SygJs6wp.K61SMfyPRHpwuti5KeG548h0t2yqV9Vb8vHvC911wUPK', 'MsknQnc1Nn', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(3, 'Christelle', 'Bernier', 'scottie.mueller@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', '2tOn4KYOWT', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(4, 'Dayana', 'Waters', 'gust.cummings@example.com', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'ATVWslqGgr', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(5, 'Raegan', 'Johnston', 'gus.runte@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'du4LXDqG1N', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(6, 'Yolanda', 'Emard', 'duncan.lynch@example.net', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'yxmp7aRQCB', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(7, 'Fidel', 'Keeling', 'schiller.piper@example.net', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'VztS5s2qjZ', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(8, 'Corbin', 'West', 'grady.tanya@example.net', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', '843q952dRH', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(9, 'Cecelia', 'Batz', 'scot64@example.com', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'FYHPCeXCxr', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(10, 'Jazmyne', 'Bednar', 'cruickshank.blanca@example.net', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'NsZHV44L5N', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(11, 'Chloe', 'Schmeler', 'mohr.daphnee@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'JQi34WeBeQ', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(12, 'Julien', 'Breitenberg', 'lwilkinson@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'vizwHgAXWG', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(13, 'Wilhelmine', 'Bergstrom', 'sandrine02@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'a8AFiIq27r', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(14, 'Myriam', 'Bernier', 'mosciski.margarita@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', 'IUbjsswemp', '2026-11-18 01:26:02', '2026-11-18 01:26:02'),
	(15, 'Damon', 'Batz', 'oryan@example.org', '2026-11-18 01:26:02', '$2y$12$9pTZe.4qegePLlq1wuJ6uuHPzThsNZiJfuXaqxRdX7VEed8BoO5iC', '8GeC6ic9ha', '2026-11-18 01:26:02', '2026-11-18 01:26:02');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
