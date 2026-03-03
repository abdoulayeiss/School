-- ============================================================
-- MIGRATION ISDB : Structure académique réelle
-- Rentrée 2024-2025 | I.S.D.B University
-- Remplace les données de démo par les vraies filières ISDB
-- ⚠ À exécuter dans phpMyAdmin → base school_db → onglet SQL
-- ============================================================

USE school_db;

SET FOREIGN_KEY_CHECKS = 0;

-- Vider les tables structurelles (démo)
DELETE FROM tarifs;
DELETE FROM classes;
DELETE FROM unites_enseignement;
DELETE FROM filieres;
DELETE FROM departements;
DELETE FROM formations_accelerees;

ALTER TABLE departements        AUTO_INCREMENT = 1;
ALTER TABLE filieres            AUTO_INCREMENT = 1;
ALTER TABLE classes             AUTO_INCREMENT = 1;
ALTER TABLE formations_accelerees AUTO_INCREMENT = 1;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DÉPARTEMENTS
-- ============================================================
INSERT INTO departements (code, nom, description) VALUES
('GEST',  'Sciences de Gestion et Commerce',       'Gestion, Commerce, Finance, Logistique, RH'),
('INFO',  'Informatique et Numérique',              'Informatique de Gestion, Génie Informatique'),
('HOTEL', 'Hôtellerie, Tourisme et Restauration',  'Hôtellerie, Tourisme, Restauration'),
('FA',    'Formations Accélérées',                 'Formations courtes DQP - DT - CAP - BEP');

-- ============================================================
-- FILIÈRES BTS (2 ans)
-- ============================================================
INSERT INTO filieres (code, nom, departement_id, niveau, duree, description) VALUES
('BTS-TL',  'BTS Transport Logistique',                 1, 'BTS', 2, 'Formation en transport, supply chain et logistique'),
('BTS-CG',  'BTS Comptabilité Gestion',                 1, 'BTS', 2, 'Formation en comptabilité, contrôle de gestion'),
('BTS-BFA', 'BTS Banque Finance Assurance',             1, 'BTS', 2, 'Formation en banque, finance et assurance'),
('BTS-GE',  'BTS Gestion des Entreprises',              1, 'BTS', 2, 'Management et gestion d\'entreprise'),
('BTS-MCD', 'BTS Marketing et Communication Digitale',  1, 'BTS', 2, 'Marketing digital, communication, publicité'),
('BTS-CI',  'BTS Commerce International',               1, 'BTS', 2, 'Commerce extérieur, import-export'),
('BTS-HT',  'BTS Hôtellerie Tourisme',                  3, 'BTS', 2, 'Hôtellerie, accueil, gestion touristique'),
('BTS-GRH', 'BTS Gestion des Ressources Humaines',      1, 'BTS', 2, 'Gestion du personnel, droit du travail'),
('BTS-GI',  'BTS Génie Informatique',                   2, 'BTS', 2, 'Développement logiciel, réseaux'),
('BTS-IG',  'BTS Informatique de Gestion',              2, 'BTS', 2, 'Systèmes d\'information, ERP, comptabilité informatisée');

-- ============================================================
-- FILIÈRES LICENCE (3 ans)
-- ============================================================
INSERT INTO filieres (code, nom, departement_id, niveau, duree, description) VALUES
('LIC-TL',  'Licence Transport Logistique',                 1, 'Licence', 3, 'Formation approfondie en transport et supply chain'),
('LIC-CG',  'Licence Comptabilité Gestion',                 1, 'Licence', 3, 'Comptabilité, audit, contrôle de gestion'),
('LIC-BFA', 'Licence Banque Finance Assurance',             1, 'Licence', 3, 'Marchés financiers, banque, assurance'),
('LIC-GE',  'Licence Gestion des Entreprises',              1, 'Licence', 3, 'Management, stratégie, entrepreneuriat'),
('LIC-MCD', 'Licence Marketing et Communication Digitale',  1, 'Licence', 3, 'Marketing stratégique, digital, communication'),
('LIC-CI',  'Licence Commerce International',               1, 'Licence', 3, 'Commerce international, douane, export'),
('LIC-HT',  'Licence Hôtellerie Tourisme',                  3, 'Licence', 3, 'Management hôtelier, tourisme durable'),
('LIC-GRH', 'Licence Gestion des Ressources Humaines',      1, 'Licence', 3, 'Stratégie RH, formation, recrutement'),
('LIC-GI',  'Licence Génie Informatique',                   2, 'Licence', 3, 'Ingénierie logicielle, IA, réseaux'),
('LIC-IG',  'Licence Informatique de Gestion',              2, 'Licence', 3, 'Systèmes d\'information, développement, ERP');

-- ============================================================
-- FILIÈRES MASTER (2 ans)
-- ============================================================
INSERT INTO filieres (code, nom, departement_id, niveau, duree, description) VALUES
('MST-CF',  'Master Comptabilité et Finance',          1, 'Master', 2, 'Finance d\'entreprise, audit, expertise comptable'),
('MST-ACG', 'Master Audit et Contrôle de Gestion',     1, 'Master', 2, 'Audit interne/externe, contrôle de gestion avancé'),
('MST-LOG', 'Master Logistique',                       1, 'Master', 2, 'Supply chain management, logistique internationale'),
('MST-GRH', 'Master Gestion des Ressources Humaines',  1, 'Master', 2, 'Management stratégique RH, GPEC, relations sociales'),
('MST-GP',  'Master Gestion de Projet',                1, 'Master', 2, 'Management de projet, PMP, méthodes agiles');

-- ============================================================
-- CLASSES 2024-2025
-- Générées pour toutes les filières (BTS, Licence, Master)
-- ============================================================

-- ─── BTS Transport Logistique ───────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-TL-2425', 'BTS 1 Transport Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-TL'), '2024-2025', 1, 40),
('BTS2-TL-2425', 'BTS 2 Transport Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-TL'), '2024-2025', 2, 40);

-- ─── BTS Comptabilité Gestion ────────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-CG-2425', 'BTS 1 Comptabilité Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-CG'), '2024-2025', 1, 45),
('BTS2-CG-2425', 'BTS 2 Comptabilité Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-CG'), '2024-2025', 2, 45);

-- ─── BTS Banque Finance Assurance ────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-BFA-2425', 'BTS 1 Banque Finance Assurance 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-BFA'), '2024-2025', 1, 40),
('BTS2-BFA-2425', 'BTS 2 Banque Finance Assurance 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-BFA'), '2024-2025', 2, 40);

-- ─── BTS Gestion des Entreprises ─────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-GE-2425', 'BTS 1 Gestion des Entreprises 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GE'), '2024-2025', 1, 40),
('BTS2-GE-2425', 'BTS 2 Gestion des Entreprises 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GE'), '2024-2025', 2, 40);

-- ─── BTS Marketing et Communication Digitale ─────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-MCD-2425', 'BTS 1 Marketing et Communication Digitale 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-MCD'), '2024-2025', 1, 40),
('BTS2-MCD-2425', 'BTS 2 Marketing et Communication Digitale 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-MCD'), '2024-2025', 2, 40);

-- ─── BTS Commerce International ──────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-CI-2425', 'BTS 1 Commerce International 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-CI'), '2024-2025', 1, 40),
('BTS2-CI-2425', 'BTS 2 Commerce International 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-CI'), '2024-2025', 2, 40);

-- ─── BTS Hôtellerie Tourisme ─────────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-HT-2425', 'BTS 1 Hôtellerie Tourisme 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-HT'), '2024-2025', 1, 35),
('BTS2-HT-2425', 'BTS 2 Hôtellerie Tourisme 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-HT'), '2024-2025', 2, 35);

-- ─── BTS Gestion des Ressources Humaines ─────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-GRH-2425', 'BTS 1 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GRH'), '2024-2025', 1, 40),
('BTS2-GRH-2425', 'BTS 2 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GRH'), '2024-2025', 2, 40);

-- ─── BTS Génie Informatique ──────────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-GI-2425', 'BTS 1 Génie Informatique 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GI'), '2024-2025', 1, 35),
('BTS2-GI-2425', 'BTS 2 Génie Informatique 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-GI'), '2024-2025', 2, 35);

-- ─── BTS Informatique de Gestion ─────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('BTS1-IG-2425', 'BTS 1 Informatique de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-IG'), '2024-2025', 1, 35),
('BTS2-IG-2425', 'BTS 2 Informatique de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='BTS-IG'), '2024-2025', 2, 35);

-- ─── Licence Transport Logistique ────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-TL-2425', 'Licence 1 Transport Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2024-2025', 1, 45),
('L2-TL-2425', 'Licence 2 Transport Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2024-2025', 2, 40),
('L3-TL-2425', 'Licence 3 Transport Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-TL'), '2024-2025', 3, 35);

-- ─── Licence Comptabilité Gestion ────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-CG-2425', 'Licence 1 Comptabilité Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2024-2025', 1, 50),
('L2-CG-2425', 'Licence 2 Comptabilité Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2024-2025', 2, 45),
('L3-CG-2425', 'Licence 3 Comptabilité Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CG'), '2024-2025', 3, 40);

-- ─── Licence Banque Finance Assurance ────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-BFA-2425', 'Licence 1 Banque Finance Assurance 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2024-2025', 1, 45),
('L2-BFA-2425', 'Licence 2 Banque Finance Assurance 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2024-2025', 2, 40),
('L3-BFA-2425', 'Licence 3 Banque Finance Assurance 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-BFA'), '2024-2025', 3, 35);

-- ─── Licence Gestion des Entreprises ─────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-GE-2425', 'Licence 1 Gestion des Entreprises 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2024-2025', 1, 45),
('L2-GE-2425', 'Licence 2 Gestion des Entreprises 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2024-2025', 2, 40),
('L3-GE-2425', 'Licence 3 Gestion des Entreprises 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GE'), '2024-2025', 3, 35);

-- ─── Licence Marketing et Communication Digitale ─────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-MCD-2425', 'Licence 1 Marketing et Communication Digitale 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2024-2025', 1, 45),
('L2-MCD-2425', 'Licence 2 Marketing et Communication Digitale 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2024-2025', 2, 40),
('L3-MCD-2425', 'Licence 3 Marketing et Communication Digitale 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-MCD'), '2024-2025', 3, 35);

-- ─── Licence Commerce International ──────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-CI-2425', 'Licence 1 Commerce International 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2024-2025', 1, 40),
('L2-CI-2425', 'Licence 2 Commerce International 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2024-2025', 2, 35),
('L3-CI-2425', 'Licence 3 Commerce International 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-CI'), '2024-2025', 3, 30);

-- ─── Licence Hôtellerie Tourisme ─────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-HT-2425', 'Licence 1 Hôtellerie Tourisme 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2024-2025', 1, 35),
('L2-HT-2425', 'Licence 2 Hôtellerie Tourisme 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2024-2025', 2, 30),
('L3-HT-2425', 'Licence 3 Hôtellerie Tourisme 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-HT'), '2024-2025', 3, 25);

-- ─── Licence Gestion des Ressources Humaines ─────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-GRH-2425', 'Licence 1 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2024-2025', 1, 40),
('L2-GRH-2425', 'Licence 2 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2024-2025', 2, 35),
('L3-GRH-2425', 'Licence 3 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GRH'), '2024-2025', 3, 30);

-- ─── Licence Génie Informatique ──────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-GI-2425', 'Licence 1 Génie Informatique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2024-2025', 1, 35),
('L2-GI-2425', 'Licence 2 Génie Informatique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2024-2025', 2, 30),
('L3-GI-2425', 'Licence 3 Génie Informatique 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-GI'), '2024-2025', 3, 25);

-- ─── Licence Informatique de Gestion ─────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-IG-2425', 'Licence 1 Informatique de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2024-2025', 1, 35),
('L2-IG-2425', 'Licence 2 Informatique de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2024-2025', 2, 30),
('L3-IG-2425', 'Licence 3 Informatique de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='LIC-IG'), '2024-2025', 3, 25);

-- ─── Masters ─────────────────────────────────────────────────
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('M1-CF-2425',  'Master 1 Comptabilité et Finance 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-CF'), '2024-2025', 1, 30),
('M2-CF-2425',  'Master 2 Comptabilité et Finance 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-CF'), '2024-2025', 2, 25),

('M1-ACG-2425', 'Master 1 Audit et Contrôle de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-ACG'), '2024-2025', 1, 30),
('M2-ACG-2425', 'Master 2 Audit et Contrôle de Gestion 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-ACG'), '2024-2025', 2, 25),

('M1-LOG-2425', 'Master 1 Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-LOG'), '2024-2025', 1, 30),
('M2-LOG-2425', 'Master 2 Logistique 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-LOG'), '2024-2025', 2, 25),

('M1-GRH-2425', 'Master 1 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-GRH'), '2024-2025', 1, 30),
('M2-GRH-2425', 'Master 2 Gestion des Ressources Humaines 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-GRH'), '2024-2025', 2, 25),

('M1-GP-2425',  'Master 1 Gestion de Projet 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-GP'), '2024-2025', 1, 30),
('M2-GP-2425',  'Master 2 Gestion de Projet 2024-2025',
    (SELECT id FROM filieres WHERE code='MST-GP'), '2024-2025', 2, 25);

-- ============================================================
-- FORMATIONS ACCÉLÉRÉES (DQP - DT - CAP - BEP)
-- ============================================================
INSERT INTO formations_accelerees (code, intitule, description, is_active) VALUES
('FA-SBI',  'Secrétariat Bureautique Informatique',
    'Maîtrise des outils bureautiques, traitement de texte, tableur, gestion administrative. Diplôme : DQP/CAP', 1),
('FA-DWB',  'Développement Web Full Stack',
    'HTML, CSS, JavaScript, PHP, bases de données. Conception et développement de sites web. Diplôme : DQP', 1),
('FA-INFOG','Infographie',
    'Design graphique, Adobe Photoshop, Illustrator, InDesign, création visuelle. Diplôme : DQP/CAP', 1),
('FA-PAT',  'Pâtisserie',
    'Techniques de pâtisserie, confiserie, décoration de gâteaux. Diplôme : CAP/BEP', 1),
('FA-TD',   'Transit Douane',
    'Procédures douanières, déclarations en douane, transit de marchandises. Diplôme : DT', 1),
('FA-HR',   'Hôtellerie Restauration',
    'Service en restauration, techniques d\'accueil, hygiène alimentaire. Diplôme : CAP/BEP', 1),
('FA-CGC',  'Comptabilité Gestion de Caisse',
    'Comptabilité de base, gestion caisse, facturation, TVA. Diplôme : DQP', 1);

-- ============================================================
-- VÉRIFICATION
-- ============================================================
SELECT 'DEPARTEMENTS' AS section, COUNT(*) AS total FROM departements
UNION ALL
SELECT 'FILIÈRES BTS',     COUNT(*) FROM filieres WHERE niveau = 'BTS'
UNION ALL
SELECT 'FILIÈRES LICENCE', COUNT(*) FROM filieres WHERE niveau = 'Licence'
UNION ALL
SELECT 'FILIÈRES MASTER',  COUNT(*) FROM filieres WHERE niveau = 'Master'
UNION ALL
SELECT 'CLASSES 2024-2025',COUNT(*) FROM classes  WHERE annee_scolaire = '2024-2025'
UNION ALL
SELECT 'FORMATIONS ACCÉL.',COUNT(*) FROM formations_accelerees;
