-- ============================================================
-- Correction des noms de filières (encodage + libellés)
-- ⚠ Exécuter avec : mysql -u root --default-character-set=utf8mb4 school_db
-- ============================================================

USE school_db;

-- ── BTS ──────────────────────────────────────────────────────
UPDATE filieres SET nom = 'BTS Transport & Logistique'          WHERE code = 'BTS-TL';
UPDATE filieres SET nom = 'BTS Comptabilité et Gestion'         WHERE code = 'BTS-CG';
UPDATE filieres SET nom = 'BTS Banque Finance Assurance'        WHERE code = 'BTS-BFA';
UPDATE filieres SET nom = 'BTS Gestion des Entreprises'         WHERE code = 'BTS-GE';
UPDATE filieres SET nom = 'BTS Marketing et Communication Digitale' WHERE code = 'BTS-MCD';
UPDATE filieres SET nom = 'BTS Commerce International'          WHERE code = 'BTS-CI';
UPDATE filieres SET nom = 'BTS Hôtellerie et Tourisme'          WHERE code = 'BTS-HT';
UPDATE filieres SET nom = 'BTS Gestion des Ressources Humaines' WHERE code = 'BTS-GRH';
UPDATE filieres SET nom = 'BTS Génie Informatique'              WHERE code = 'BTS-GI';
UPDATE filieres SET nom = 'BTS Informatique de Gestion'         WHERE code = 'BTS-IG';

-- ── LICENCE ──────────────────────────────────────────────────
UPDATE filieres SET nom = 'Licence Transport & Logistique'                  WHERE code = 'LIC-TL';
UPDATE filieres SET nom = 'Licence Comptabilité et Gestion'                 WHERE code = 'LIC-CG';
UPDATE filieres SET nom = 'Licence Banque Finance Assurance'                WHERE code = 'LIC-BFA';
UPDATE filieres SET nom = 'Licence Gestion des Entreprises'                 WHERE code = 'LIC-GE';
UPDATE filieres SET nom = 'Licence Marketing et Communication Digitale'     WHERE code = 'LIC-MCD';
UPDATE filieres SET nom = 'Licence Commerce International'                  WHERE code = 'LIC-CI';
UPDATE filieres SET nom = 'Licence Hôtellerie et Tourisme'                  WHERE code = 'LIC-HT';
UPDATE filieres SET nom = 'Licence Gestion des Ressources Humaines'         WHERE code = 'LIC-GRH';
UPDATE filieres SET nom = 'Licence Génie Informatique'                      WHERE code = 'LIC-GI';
UPDATE filieres SET nom = 'Licence Informatique de Gestion'                 WHERE code = 'LIC-IG';

-- ── MASTER ───────────────────────────────────────────────────
UPDATE filieres SET nom = 'Master Comptabilité et Finance'          WHERE code = 'MST-CF';
UPDATE filieres SET nom = 'Master Audit et Contrôle de Gestion'     WHERE code = 'MST-ACG';
UPDATE filieres SET nom = 'Master Logistique'                       WHERE code = 'MST-LOG';
UPDATE filieres SET nom = 'Master Gestion des Ressources Humaines'  WHERE code = 'MST-GRH';
UPDATE filieres SET nom = 'Master Gestion de Projet'                WHERE code = 'MST-GP';

-- ── CAP ──────────────────────────────────────────────────────
UPDATE filieres SET nom = 'CAP Hôtellerie Restauration'             WHERE code = 'CAP-HR';

-- ── Formations Accélérées ────────────────────────────────────
UPDATE filieres SET nom = 'Secrétariat Bureautique Informatique'    WHERE code = 'FA-SBI';
UPDATE filieres SET nom = 'Développement Web Full Stack'            WHERE code = 'FA-DWB';
UPDATE filieres SET nom = 'Infographie'                             WHERE code = 'FA-INFOG';
UPDATE filieres SET nom = 'Pâtisserie'                              WHERE code = 'FA-PAT';
UPDATE filieres SET nom = 'Transit Douane'                          WHERE code = 'FA-TD';
UPDATE filieres SET nom = 'Hôtellerie Restauration'                 WHERE code = 'FA-HR';
UPDATE filieres SET nom = 'Comptabilité Gestion de Caisse'          WHERE code = 'FA-CGC';

-- ── BTS manquants (INSERT IGNORE = sans erreur si déjà présent) ──
INSERT IGNORE INTO filieres (code, nom, departement_id, niveau, duree, description) VALUES
('BTS-CG',  'BTS Comptabilité et Gestion',                1, 'BTS', 2, 'Formation en comptabilité, contrôle de gestion'),
('BTS-BFA', 'BTS Banque Finance Assurance',               1, 'BTS', 2, 'Formation en banque, finance et assurance'),
('BTS-GE',  'BTS Gestion des Entreprises',                1, 'BTS', 2, 'Management et gestion d\'entreprise'),
('BTS-CI',  'BTS Commerce International',                 1, 'BTS', 2, 'Commerce extérieur, import-export'),
('BTS-HT',  'BTS Hôtellerie et Tourisme',                 3, 'BTS', 2, 'Hôtellerie, accueil, gestion touristique'),
('BTS-GRH', 'BTS Gestion des Ressources Humaines',        1, 'BTS', 2, 'Gestion du personnel, droit du travail'),
('BTS-GI',  'BTS Génie Informatique',                     2, 'BTS', 2, 'Développement logiciel, réseaux');
