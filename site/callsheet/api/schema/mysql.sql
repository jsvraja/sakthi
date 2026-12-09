-- Call Sheet app schema (MySQL / MariaDB). Run once in phpMyAdmin or: mysql -u USER -p DBNAME < schema/mysql.sql
CREATE TABLE IF NOT EXISTS users (
  id CHAR(36) PRIMARY KEY,
  phone VARCHAR(15) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  pin_hash VARCHAR(255) NULL,
  failed_count INT NOT NULL DEFAULT 0,
  locked_until BIGINT NOT NULL DEFAULT 0,
  created_at BIGINT NOT NULL,
  updated_at BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  title VARCHAR(200) NOT NULL,
  production VARCHAR(200) NULL,
  director VARCHAR(120) NULL,
  producer VARCHAR(120) NULL,
  start_date VARCHAR(10) NULL,
  end_date VARCHAR(10) NULL,
  total_days INT NULL,
  created_by CHAR(36) NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_proj_upd (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS members (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  user_id CHAR(36) NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(15) NULL,
  department VARCHAR(60) NULL,
  designation VARCHAR(80) NULL,
  character_name VARCHAR(80) NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'crew',
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_mem_proj (project_id, updated_at),
  KEY idx_mem_user (user_id),
  KEY idx_mem_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS locations (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  name VARCHAR(200) NOT NULL,
  address TEXT NULL,
  landmark TEXT NULL,
  map_url TEXT NULL,
  contact_name VARCHAR(120) NULL,
  contact_phone VARCHAR(20) NULL,
  parking TEXT NULL,
  hospital TEXT NULL,
  permission TEXT NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_loc_proj (project_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS scenes (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  scene_no VARCHAR(20) NOT NULL,
  int_ext VARCHAR(10) NULL,
  day_night VARCHAR(10) NULL,
  description TEXT NULL,
  artist_ids TEXT NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_sc_proj (project_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shoot_days (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  day_no INT NULL,
  date VARCHAR(10) NULL,
  location_id CHAR(36) NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_day_proj (project_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS call_sheets (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  shoot_day_id CHAR(36) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft',
  version INT NULL,
  data MEDIUMTEXT NULL,
  change_note TEXT NULL,
  published_at BIGINT NULL,
  published_by CHAR(36) NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_cs_proj (project_id, updated_at),
  KEY idx_cs_day (shoot_day_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS responses (
  id CHAR(36) PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  call_sheet_id CHAR(36) NOT NULL,
  member_id CHAR(36) NOT NULL,
  status VARCHAR(12) NOT NULL,
  reason TEXT NULL,
  at BIGINT NOT NULL,
  by_user CHAR(36) NULL,
  updated_at BIGINT NOT NULL,
  deleted TINYINT NOT NULL DEFAULT 0,
  KEY idx_resp_proj (project_id, updated_at),
  KEY idx_resp_cs (call_sheet_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
