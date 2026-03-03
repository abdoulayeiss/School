-- Migration : formation_id + niveau_etude dans students
-- Date : 2026-03-01
-- Exécuter chaque bloc séparément dans phpMyAdmin si nécessaire

-- ─── 1. Colonne formation_id (ignorer si #1060 = déjà présente) ───────────────
ALTER TABLE students
    ADD COLUMN formation_id INT NULL AFTER classe_id;

-- ─── 2. Contrainte FK (ignorer si déjà présente) ─────────────────────────────
ALTER TABLE students
    ADD CONSTRAINT fk_students_formation
        FOREIGN KEY (formation_id) REFERENCES formations_accelerees(id) ON DELETE SET NULL;

-- ─── 3. Formations Accélérées (INSERT IGNORE = pas d'écrasement) ─────────────
INSERT IGNORE INTO formations_accelerees (code, intitule, description, is_active) VALUES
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

-- ─── Vérification ─────────────────────────────────────────────────────────────
SHOW COLUMNS FROM students LIKE 'formation_id';
SELECT id, code, intitule, is_active FROM formations_accelerees ORDER BY code;
