-- ============================================================
-- MIGRATION ISDB v2 : Correction structure BTS réelle
-- BTS dispensés : Transport Logistique, Marketing Communication
--                 Digitale, Informatique de Gestion
-- Nouveau       : CAP Hôtellerie Restauration (dept HOTEL)
-- Classes 2025-2026 créées pour les formations actives
-- ⚠ À exécuter dans phpMyAdmin → base school_db → onglet SQL
-- ============================================================

USE school_db;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. SUPPRIMER LES CLASSES DES BTS NON DISPENSÉS
-- ============================================================
DELETE FROM classes
WHERE filiere_id IN (
    SELECT id FROM filieres
    WHERE code IN ('BTS-CG','BTS-BFA','BTS-GE','BTS-CI','BTS-HT','BTS-GRH','BTS-GI')
);

-- ============================================================
-- 2. SUPPRIMER LES FILIÈRES BTS NON DISPENSÉES
-- ============================================================
DELETE FROM filieres
WHERE code IN ('BTS-CG','BTS-BFA','BTS-GE','BTS-CI','BTS-HT','BTS-GRH','BTS-GI');

-- ============================================================
-- 3. AJOUTER FILIÈRE CAP HÔTELLERIE RESTAURATION
-- ============================================================
INSERT INTO filieres (code, nom, departement_id, niveau, duree, description)
SELECT
    'CAP-HR',
    'CAP Hôtellerie Restauration',
    id,
    'CAP',
    2,
    'Service en salle, techniques culinaires, hygiène alimentaire et accueil. Diplôme : CAP'
FROM departements WHERE code = 'HOTEL';

-- ============================================================
-- 4. CLASSES 2025-2026 — BTS ACTIFS
-- ============================================================

-- ─── BTS Transport Logistique ────────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-TL-2526', 'BTS 1 Transport Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-TL'), '2025-2026', 1, 40),
('BTS2-TL-2526', 'BTS 2 Transport Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-TL'), '2025-2026', 2, 40);

-- ─── BTS Marketing et Communication Digitale ─────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-MCD-2526', 'BTS 1 Marketing et Communication Digitale 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-MCD'), '2025-2026', 1, 40),
('BTS2-MCD-2526', 'BTS 2 Marketing et Communication Digitale 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-MCD'), '2025-2026', 2, 40);

-- ─── BTS Informatique de Gestion ─────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-IG-2526', 'BTS 1 Informatique de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-IG'), '2025-2026', 1, 35),
('BTS2-IG-2526', 'BTS 2 Informatique de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='BTS-IG'), '2025-2026', 2, 35);

-- ============================================================
-- 5. CLASSES 2025-2026 — CAP HÔTELLERIE RESTAURATION
-- ============================================================
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('CAP1-HR-2526', 'CAP 1 Hôtellerie Restauration 2025-2026',
    (SELECT id FROM filieres WHERE code='CAP-HR'), '2025-2026', 1, 30),
('CAP2-HR-2526', 'CAP 2 Hôtellerie Restauration 2025-2026',
    (SELECT id FROM filieres WHERE code='CAP-HR'), '2025-2026', 2, 30);

-- ============================================================
-- 6. CLASSES 2025-2026 — LICENCES (toutes filières)
-- ============================================================

INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-TL-2526',  'Licence 1 Transport Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2025-2026', 1, 45),
('L2-TL-2526',  'Licence 2 Transport Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2025-2026', 2, 40),
('L3-TL-2526',  'Licence 3 Transport Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2025-2026', 3, 35),

('L1-CG-2526',  'Licence 1 Comptabilité Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2025-2026', 1, 50),
('L2-CG-2526',  'Licence 2 Comptabilité Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2025-2026', 2, 45),
('L3-CG-2526',  'Licence 3 Comptabilité Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2025-2026', 3, 40),

('L1-BFA-2526', 'Licence 1 Banque Finance Assurance 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2025-2026', 1, 45),
('L2-BFA-2526', 'Licence 2 Banque Finance Assurance 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2025-2026', 2, 40),
('L3-BFA-2526', 'Licence 3 Banque Finance Assurance 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2025-2026', 3, 35),

('L1-GE-2526',  'Licence 1 Gestion des Entreprises 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2025-2026', 1, 45),
('L2-GE-2526',  'Licence 2 Gestion des Entreprises 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2025-2026', 2, 40),
('L3-GE-2526',  'Licence 3 Gestion des Entreprises 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2025-2026', 3, 35),

('L1-MCD-2526', 'Licence 1 Marketing et Communication Digitale 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2025-2026', 1, 45),
('L2-MCD-2526', 'Licence 2 Marketing et Communication Digitale 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2025-2026', 2, 40),
('L3-MCD-2526', 'Licence 3 Marketing et Communication Digitale 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2025-2026', 3, 35),

('L1-CI-2526',  'Licence 1 Commerce International 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2025-2026', 1, 40),
('L2-CI-2526',  'Licence 2 Commerce International 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2025-2026', 2, 35),
('L3-CI-2526',  'Licence 3 Commerce International 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2025-2026', 3, 30),

('L1-HT-2526',  'Licence 1 Hôtellerie Tourisme 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2025-2026', 1, 35),
('L2-HT-2526',  'Licence 2 Hôtellerie Tourisme 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2025-2026', 2, 30),
('L3-HT-2526',  'Licence 3 Hôtellerie Tourisme 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2025-2026', 3, 25),

('L1-GRH-2526', 'Licence 1 Gestion des Ressources Humaines 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2025-2026', 1, 40),
('L2-GRH-2526', 'Licence 2 Gestion des Ressources Humaines 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2025-2026', 2, 35),
('L3-GRH-2526', 'Licence 3 Gestion des Ressources Humaines 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2025-2026', 3, 30),

('L1-GI-2526',  'Licence 1 Génie Informatique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2025-2026', 1, 35),
('L2-GI-2526',  'Licence 2 Génie Informatique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2025-2026', 2, 30),
('L3-GI-2526',  'Licence 3 Génie Informatique 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2025-2026', 3, 25),

('L1-IG-2526',  'Licence 1 Informatique de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2025-2026', 1, 35),
('L2-IG-2526',  'Licence 2 Informatique de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2025-2026', 2, 30),
('L3-IG-2526',  'Licence 3 Informatique de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2025-2026', 3, 25);

-- ============================================================
-- 7. CLASSES 2025-2026 — MASTERS
-- ============================================================
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('M1-CF-2526',  'Master 1 Comptabilité et Finance 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-CF'),  '2025-2026', 1, 30),
('M2-CF-2526',  'Master 2 Comptabilité et Finance 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-CF'),  '2025-2026', 2, 25),

('M1-ACG-2526', 'Master 1 Audit et Contrôle de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-ACG'), '2025-2026', 1, 30),
('M2-ACG-2526', 'Master 2 Audit et Contrôle de Gestion 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-ACG'), '2025-2026', 2, 25),

('M1-LOG-2526', 'Master 1 Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-LOG'), '2025-2026', 1, 30),
('M2-LOG-2526', 'Master 2 Logistique 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-LOG'), '2025-2026', 2, 25),

('M1-GRH-2526', 'Master 1 Gestion des Ressources Humaines 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-GRH'), '2025-2026', 1, 30),
('M2-GRH-2526', 'Master 2 Gestion des Ressources Humaines 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-GRH'), '2025-2026', 2, 25),

('M1-GP-2526',  'Master 1 Gestion de Projet 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-GP'),  '2025-2026', 1, 30),
('M2-GP-2526',  'Master 2 Gestion de Projet 2025-2026',
    (SELECT id FROM filieres WHERE code='MST-GP'),  '2025-2026', 2, 25);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- VÉRIFICATION
-- ============================================================
SELECT 'FILIÈRES BTS'      AS section, COUNT(*) AS total FROM filieres WHERE niveau = 'BTS'
UNION ALL
SELECT 'FILIÈRES CAP',              COUNT(*) FROM filieres WHERE niveau = 'CAP'
UNION ALL
SELECT 'FILIÈRES LICENCE',          COUNT(*) FROM filieres WHERE niveau = 'Licence'
UNION ALL
SELECT 'FILIÈRES MASTER',           COUNT(*) FROM filieres WHERE niveau = 'Master'
UNION ALL
SELECT 'CLASSES 2025-2026',         COUNT(*) FROM classes  WHERE annee_scolaire = '2025-2026'
UNION ALL
SELECT 'CLASSES 2024-2025 (reste)', COUNT(*) FROM classes  WHERE annee_scolaire = '2024-2025';
