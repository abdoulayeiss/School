-- ============================================================
-- MIGRATION : Ajout colonnes manquantes table students
-- Compatible MySQL 5.7+ et MariaDB 10+
-- À exécuter dans phpMyAdmin sur la base school_db
-- ============================================================

USE school_db;

-- ──────────────────────────────────────────────────────────────
-- Ajout des 3 colonnes via procédure conditionnelle
-- (évite l'erreur "Duplicate column name" si déjà existantes)
-- ──────────────────────────────────────────────────────────────

DROP PROCEDURE IF EXISTS add_student_columns;

DELIMITER //
CREATE PROCEDURE add_student_columns()
BEGIN

    -- cni
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = 'students'
          AND COLUMN_NAME  = 'cni'
    ) THEN
        ALTER TABLE students ADD COLUMN cni VARCHAR(50) NULL AFTER telephone;
    END IF;

    -- telephone_tuteur
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = 'students'
          AND COLUMN_NAME  = 'telephone_tuteur'
    ) THEN
        ALTER TABLE students ADD COLUMN telephone_tuteur VARCHAR(20) NULL AFTER cni;
    END IF;

    -- type_cours
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME   = 'students'
          AND COLUMN_NAME  = 'type_cours'
    ) THEN
        ALTER TABLE students ADD COLUMN type_cours ENUM('jour', 'soir') NOT NULL DEFAULT 'jour' AFTER telephone_tuteur;
    END IF;

END //
DELIMITER ;

CALL add_student_columns();
DROP PROCEDURE IF EXISTS add_student_columns;

-- Vérification finale
DESCRIBE students;
