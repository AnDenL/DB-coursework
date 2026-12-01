DROP DATABASE IF EXISTS expeditions_db;
CREATE DATABASE expeditions_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expeditions_db;

CREATE TABLE regions (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description MEDIUMTEXT,      -- can be without description
    photo_path VARCHAR(255),     -- photo is optional
    temperature_zone ENUM('Freezing', 'Cold', 'Temperate', 'Warm', 'Scorching') NOT NULL,
    humidity_level ENUM('Arid', 'Dry', 'Moderate', 'Humid', 'Swampy') NOT NULL,
    terrain_type ENUM('Forest', 'Mountains', 'Plains', 'Swamp', 'Coast', 'Underground', 'Desert') NOT NULL,
    population INT UNSIGNED NOT NULL
);

CREATE TABLE researchers (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    photo_path VARCHAR(255) NOT NULL,
    academic_degree VARCHAR(80) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE equipment (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    estimated_cost DECIMAL(10, 2) NOT NULL CHECK (estimated_cost >= 0)
);

CREATE TABLE expeditions (
    id SERIAL PRIMARY KEY,
    title VARCHAR(100) NOT NULL UNIQUE,
    region_id BIGINT UNSIGNED NOT NULL,
    budget DECIMAL(10, 2) NOT NULL CHECK (budget >= 0),
    start_date DATE NOT NULL,
    end_date DATE CHECK (end_date >= start_date), -- NULL = expedition haven't ended yet

    CONSTRAINT chk_expeditions_dates CHECK (end_date IS NULL OR end_date >= start_date),
    FOREIGN KEY (region_id) REFERENCES regions(id)
);

CREATE TABLE expedition_members (
    expedition_id BIGINT UNSIGNED NOT NULL,
    researcher_id BIGINT UNSIGNED NOT NULL,
    researcher_role ENUM('Leader', 'Folklorist', 'Collector', 'Restorer', 'Archivist', 'Bodyguard') NOT NULL,
    PRIMARY KEY (expedition_id, researcher_id),

    CONSTRAINT fk_members_expedition FOREIGN KEY (expedition_id) REFERENCES expeditions(id) ON DELETE CASCADE,
    CONSTRAINT fk_members_researcher FOREIGN KEY (researcher_id) REFERENCES researchers(id) ON DELETE RESTRICT
);

CREATE TABLE expedition_equipment (
    expedition_id BIGINT UNSIGNED NOT NULL,
    equipment_id BIGINT UNSIGNED NOT NULL,
    count INT UNSIGNED NOT NULL,
    PRIMARY KEY (expedition_id, equipment_id),

    CONSTRAINT fk_equip_expedition FOREIGN KEY (expedition_id) REFERENCES expeditions(id) ON DELETE CASCADE,
    CONSTRAINT fk_equip_item FOREIGN KEY (equipment_id) REFERENCES equipment(id) ON DELETE CASCADE
);

CREATE TABLE artifacts (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description MEDIUMTEXT,         -- artifact can be without description
    photo_path VARCHAR(255),        -- photo is optional
    expedition_id BIGINT UNSIGNED NOT NULL,
    item_condition ENUM('Good', 'Mediocre', 'Needs restoration') NOT NULL,
    estimated_century INT,          -- NULL = not measured
    estimated_value DECIMAL(10, 2), -- NULL = not measured

    FOREIGN KEY (expedition_id) REFERENCES expeditions(id)
);

CREATE OR REPLACE VIEW v_expeditions_summary AS
SELECT e.id AS expedition_id,
       e.title AS expedition,
       r.name AS region,
       e.budget,
       COUNT(DISTINCT a.id) AS artifacts_count,
       COALESCE(SUM(a.estimated_value), 0) AS total_artifacts_value
FROM expeditions e
LEFT JOIN regions r ON r.id = e.region_id
LEFT JOIN artifacts a ON a.expedition_id = e.id
GROUP BY e.id, e.title, r.name, e.budget
ORDER BY total_artifacts_value DESC;

CREATE OR REPLACE VIEW v_researchers_summary AS
SELECT res.id AS researcher_id,
       res.full_name,
       res.academic_degree,
       COUNT(em.expedition_id) AS expeditions_count
FROM researchers res
LEFT JOIN expedition_members em ON em.researcher_id = res.id
GROUP BY res.id, res.full_name, res.academic_degree
ORDER BY expeditions_count DESC;

CREATE OR REPLACE VIEW v_equipment_summary AS
SELECT eq.id AS equipment_id,
       eq.name,
       eq.estimated_cost,
       COALESCE(SUM(ee.count), 0) AS total_used,
       COALESCE(SUM(ee.count), 0) * eq.estimated_cost AS total_cost
FROM equipment eq
LEFT JOIN expedition_equipment ee ON ee.equipment_id = eq.id
GROUP BY eq.id, eq.name, eq.estimated_cost
ORDER BY total_cost DESC;
