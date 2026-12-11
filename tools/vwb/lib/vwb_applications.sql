-- Repdoc VWB rebuild — Phase 1 (plan §4), 2026-12-12.
--
-- Canonical source of truth is the migration in src/bootstrap.php
-- (repdoc_ensure_schema(), REPDOC_SCHEMA_VERSION '2026-12-12-2'), which
-- runs the same schema on MySQL (live host) and SQLite (local dev).
-- This file documents the MySQL DDL only — it is NOT executed by the app.
--
-- Dialect differences handled by the PHP migration:
--   * status: ENUM('pending','submitted','failed') on MySQL,
--     VARCHAR(16) on SQLite.
--   * payment_method: ENUM('mfs','bank') on MySQL, VARCHAR(8) on SQLite.
--   * id: AUTO_INCREMENT on MySQL, AUTOINCREMENT on SQLite.
--
-- Geography stores government option ids (not names): present_* /
-- permanent_* are division/district/upazila/union/ward ids; religion /
-- marital_status / earner_occupation / wall_material / land_ownership
-- store the government option ids as strings ('1' = ইসলাম etc.).
-- The API's meta action returns the id → Bangla-label maps.
--
-- payment_provider stores the NAME ('bKash' / 'Rocket' / 'Nagad'); the API
-- derives the government provider id (1 / 2 / 30) on read for the extension.
--
-- Extra columns beyond the rebuild plan's §4 table (gap-fix, 2026-12-12):
-- payment_bank, payment_account_name, guarantee, agreement — all four are
-- required by the government form and were missing from the plan's table.
--
-- Never stores: NID photo, OTP, passwords.

CREATE TABLE IF NOT EXISTS vwb_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('pending','submitted','failed') NOT NULL DEFAULT 'pending',
    govt_application_no VARCHAR(64) NULL,
    fee_deducted TINYINT(1) NOT NULL DEFAULT 0,
    fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    nid VARCHAR(17) NOT NULL,
    dob DATE NOT NULL,
    name_en VARCHAR(190) NOT NULL DEFAULT '',
    name_bn VARCHAR(190) NOT NULL DEFAULT '',
    father_name VARCHAR(190) NOT NULL DEFAULT '',
    mother_name VARCHAR(190) NOT NULL DEFAULT '',
    guardian_name VARCHAR(190) NOT NULL DEFAULT '',
    mobile VARCHAR(14) NOT NULL DEFAULT '',
    religion VARCHAR(8) NOT NULL DEFAULT '1',
    marital_status VARCHAR(8) NOT NULL DEFAULT '',
    guardian_type VARCHAR(16) NOT NULL DEFAULT 'husband',
    present_division INT NOT NULL DEFAULT 0,
    present_district INT NOT NULL DEFAULT 0,
    present_upazila INT NOT NULL DEFAULT 0,
    present_union INT NOT NULL DEFAULT 0,
    present_ward INT NOT NULL DEFAULT 0,
    present_village VARCHAR(190) NOT NULL DEFAULT '',
    present_post_code VARCHAR(16) NOT NULL DEFAULT '',
    present_house TEXT NOT NULL DEFAULT '',
    permanent_same TINYINT(1) NOT NULL DEFAULT 1,
    permanent_division INT NOT NULL DEFAULT 0,
    permanent_district INT NOT NULL DEFAULT 0,
    permanent_upazila INT NOT NULL DEFAULT 0,
    permanent_union INT NOT NULL DEFAULT 0,
    permanent_ward INT NOT NULL DEFAULT 0,
    permanent_village VARCHAR(190) NOT NULL DEFAULT '',
    permanent_post_code VARCHAR(16) NOT NULL DEFAULT '',
    permanent_house TEXT NOT NULL DEFAULT '',
    family_members INT NOT NULL DEFAULT 0,
    earner_occupation VARCHAR(8) NOT NULL DEFAULT '',
    wall_material VARCHAR(8) NOT NULL DEFAULT '',
    land_ownership VARCHAR(8) NOT NULL DEFAULT '',
    payment_method ENUM('mfs','bank') NOT NULL DEFAULT 'mfs',
    payment_provider VARCHAR(32) NOT NULL DEFAULT '',
    payment_bank VARCHAR(64) NOT NULL DEFAULT '',
    payment_branch VARCHAR(190) NOT NULL DEFAULT '',
    payment_account_no VARCHAR(64) NOT NULL DEFAULT '',
    payment_account_name VARCHAR(190) NOT NULL DEFAULT '',
    declaration TINYINT(1) NOT NULL DEFAULT 0,
    guarantee TINYINT(1) NOT NULL DEFAULT 0,
    agreement TINYINT(1) NOT NULL DEFAULT 0,
    q_other_benefit TINYINT(1) NULL,
    q_has_permanent_income TINYINT(1) NULL,
    q_has_toilet TINYINT(1) NULL,
    q_village_electricity TINYINT(1) NULL,
    q_home_electricity TINYINT(1) NULL,
    q_has_fan TINYINT(1) NULL,
    q_has_tubewell TINYINT(1) NULL,
    q_has_adolescent_girl TINYINT(1) NULL,
    q_has_unmarried_girl_15_18 TINYINT(1) NULL,
    q_has_disabled_member TINYINT(1) NULL,
    q_has_acid_survivor TINYINT(1) NULL,
    q_has_returnee_migrant TINYINT(1) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    submitted_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_vwb_applications_user   ON vwb_applications (user_id);
CREATE INDEX idx_vwb_applications_nid    ON vwb_applications (nid);
CREATE INDEX idx_vwb_applications_status ON vwb_applications (status);

-- Per-user grant for non-admin operators (plan §10).
-- 0 = no access (default), 1 = admin-granted access to the VWB tool.
ALTER TABLE users ADD COLUMN vwb_access INT NOT NULL DEFAULT 0;
