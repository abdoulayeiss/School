-- ============================================================
-- BASE DE DONNÉES : Gestion Scolaire ISDB
-- Version : 1.0 | Compatible MySQL 5.7+
-- ============================================================

CREATE DATABASE IF NOT EXISTS school_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_db;

-- ============================================================
-- TABLE: roles
-- ============================================================
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO roles (name, label) VALUES
('admin', 'Administrateur'),
('pedagogie', 'Pédagogie'),
('comptabilite', 'Comptabilité');

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role_id INT NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
);

-- Mot de passe par défaut: Admin123! (haché avec bcrypt)
INSERT INTO users (nom, prenom, email, password, role_id) VALUES
('Admin', 'Système', 'admin@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1),
('Diallo', 'Fatou', 'pedagogie@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2),
('Ndiaye', 'Moussa', 'compta@school.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3);

-- ============================================================
-- TABLE: departements
-- ============================================================
CREATE TABLE departements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: filieres
-- ============================================================
CREATE TABLE filieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    departement_id INT NOT NULL,
    niveau VARCHAR(50) DEFAULT 'Licence',  -- Licence, Master, BTS, etc.
    duree INT DEFAULT 3,                    -- Durée en années
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (departement_id) REFERENCES departements(id) ON DELETE RESTRICT
);

-- ============================================================
-- TABLE: classes (promotions)
-- ============================================================
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    filiere_id INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,  -- ex: 2024-2025
    niveau INT NOT NULL DEFAULT 1,         -- Année 1, 2, 3...
    capacite INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE RESTRICT
);

-- ============================================================
-- TABLE: teachers (professeurs)
-- ============================================================
CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(30) UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE,
    telephone VARCHAR(20),
    cni VARCHAR(50),
    specialite VARCHAR(150),
    grade VARCHAR(100),
    type_contrat ENUM('permanent', 'vacataire') DEFAULT 'vacataire',
    date_recrutement DATE,
    photo VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: students (étudiants)
-- ============================================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    date_naissance DATE,
    lieu_naissance VARCHAR(100),
    sexe ENUM('M', 'F') NOT NULL,
    email VARCHAR(150),
    telephone VARCHAR(20),
    adresse TEXT,
    nationalite VARCHAR(80) DEFAULT 'Sénégalaise',
    photo VARCHAR(255),
    classe_id INT,
    annee_scolaire VARCHAR(20),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE SET NULL
);

-- ============================================================
-- TABLE: unites_enseignement (UE)
-- ============================================================
CREATE TABLE unites_enseignement (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(200) NOT NULL,
    credits INT DEFAULT 3,
    semestre INT NOT NULL,  -- 1 ou 2
    filiere_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE RESTRICT
);

-- ============================================================
-- TABLE: matieres (cours)
-- ============================================================
CREATE TABLE matieres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(200) NOT NULL,
    ue_id INT,
    coefficient DECIMAL(3,1) DEFAULT 1.0,
    volume_horaire INT DEFAULT 30,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ue_id) REFERENCES unites_enseignement(id) ON DELETE SET NULL
);

-- ============================================================
-- TABLE: enseignements (attribution cours-prof-classe)
-- ============================================================
CREATE TABLE enseignements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    matiere_id INT NOT NULL,
    classe_id INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,
    semestre INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enseignement (teacher_id, matiere_id, classe_id, annee_scolaire, semestre),
    FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE,
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: notes
-- ============================================================
CREATE TABLE notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    matiere_id INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,
    semestre INT NOT NULL,
    note_cc DECIMAL(5,2),      -- Contrôle continu (sur 20)
    note_examen DECIMAL(5,2),  -- Examen (sur 20)
    note_rattrapage DECIMAL(5,2),
    note_finale DECIMAL(5,2),   -- Calculée automatiquement
    mention VARCHAR(30),         -- Calculée automatiquement
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_note (student_id, matiere_id, annee_scolaire, semestre),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (matiere_id) REFERENCES matieres(id) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: tarifs (configuration des frais)
-- ============================================================
CREATE TABLE tarifs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filiere_id INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,
    frais_inscription DECIMAL(10,2) DEFAULT 0,
    frais_scolarite DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_tarif (filiere_id, annee_scolaire),
    FOREIGN KEY (filiere_id) REFERENCES filieres(id) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: enrollments (inscriptions)
-- ============================================================
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    classe_id INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,
    date_inscription DATE NOT NULL,
    montant_du DECIMAL(10,2) DEFAULT 0,
    montant_paye DECIMAL(10,2) DEFAULT 0,
    solde DECIMAL(10,2) GENERATED ALWAYS AS (montant_du - montant_paye) STORED,
    statut ENUM('inscrit', 'suspendu', 'abandonne', 'diplome') DEFAULT 'inscrit',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_enrollment (student_id, annee_scolaire),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (classe_id) REFERENCES classes(id) ON DELETE RESTRICT
);

-- ============================================================
-- TABLE: payments (paiements)
-- ============================================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    numero_recu VARCHAR(50) UNIQUE,
    montant DECIMAL(10,2) NOT NULL,
    type_paiement ENUM('inscription', 'scolarite', 'rattrapage', 'autre') DEFAULT 'scolarite',
    mode_paiement ENUM('especes', 'virement', 'cheque', 'mobile_money') DEFAULT 'especes',
    date_paiement DATE NOT NULL,
    remarque TEXT,
    created_by INT,  -- ID de l'utilisateur qui a saisi
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- TABLE: emploi_du_temps
-- ============================================================
CREATE TABLE emploi_du_temps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignement_id INT NOT NULL,
    jour ENUM('Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi') NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    salle VARCHAR(50),
    semestre INT NOT NULL,
    annee_scolaire VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enseignement_id) REFERENCES enseignements(id) ON DELETE CASCADE
);

-- ============================================================
-- TABLE: formations_accelerees
-- ============================================================
CREATE TABLE formations_accelerees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) UNIQUE,
    intitule VARCHAR(200) NOT NULL,
    description TEXT,
    duree_jours INT,
    cout DECIMAL(10,2),
    date_debut DATE,
    date_fin DATE,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: activity_log (journal d'activité)
-- ============================================================
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================================

-- Départements
INSERT INTO departements (code, nom) VALUES
('INFO', 'Département Informatique'),
('GESTION', 'Département Gestion'),
('MATH', 'Département Mathématiques & Sciences'),
('LANGUES', 'Département Langues & Communication');

-- Filières
INSERT INTO filieres (code, nom, departement_id, niveau, duree) VALUES
('L-INFO', 'Licence Informatique', 1, 'Licence', 3),
('M-INFO', 'Master Informatique', 1, 'Master', 2),
('L-COMPTA', 'Licence Comptabilité', 2, 'Licence', 3),
('BTS-INFO', 'BTS Informatique', 1, 'BTS', 2),
('L-GESTION', 'Licence Gestion des Entreprises', 2, 'Licence', 3);

-- Classes
INSERT INTO classes (code, nom, filiere_id, annee_scolaire, niveau, capacite) VALUES
('L1-INFO-2425', 'L1 Informatique 2024-2025', 1, '2024-2025', 1, 40),
('L2-INFO-2425', 'L2 Informatique 2024-2025', 1, '2024-2025', 2, 35),
('L3-INFO-2425', 'L3 Informatique 2024-2025', 1, '2024-2025', 3, 30),
('L1-COMPTA-2425', 'L1 Comptabilité 2024-2025', 3, '2024-2025', 1, 45),
('L1-GESTION-2425', 'L1 Gestion 2024-2025', 5, '2024-2025', 1, 40);

-- ============================================================
-- VUES UTILES
-- ============================================================

CREATE OR REPLACE VIEW v_dashboard_stats AS
SELECT
    (SELECT COUNT(*) FROM students WHERE is_active = 1) AS total_etudiants,
    (SELECT COUNT(*) FROM students WHERE is_active = 1 AND YEAR(created_at) = YEAR(CURDATE())) AS nouveaux_inscrits,
    (SELECT COUNT(*) FROM filieres) AS total_filieres,
    (SELECT COUNT(*) FROM teachers WHERE is_active = 1) AS total_professeurs,
    (SELECT COUNT(*) FROM classes WHERE annee_scolaire = '2024-2025') AS total_classes,
    (SELECT COALESCE(SUM(montant), 0) FROM payments WHERE YEAR(date_paiement) = YEAR(CURDATE())) AS total_recettes_annee;

CREATE OR REPLACE VIEW v_enrollments_detail AS
SELECT
    e.id,
    s.matricule,
    CONCAT(s.nom, ' ', s.prenom) AS etudiant,
    c.nom AS classe,
    f.nom AS filiere,
    e.annee_scolaire,
    e.date_inscription,
    e.montant_du,
    e.montant_paye,
    e.solde,
    e.statut
FROM enrollments e
JOIN students s ON s.id = e.student_id
JOIN classes c ON c.id = e.classe_id
JOIN filieres f ON f.id = c.filiere_id;

-- ============================================================
-- TRIGGERS: Calcul automatique note finale
-- ============================================================
DELIMITER //
CREATE TRIGGER calc_note_finale BEFORE INSERT ON notes
FOR EACH ROW
BEGIN
    DECLARE note_calc DECIMAL(5,2);
    IF NEW.note_cc IS NOT NULL AND NEW.note_examen IS NOT NULL THEN
        SET note_calc = (NEW.note_cc * 0.4) + (NEW.note_examen * 0.6);
        IF NEW.note_rattrapage IS NOT NULL AND NEW.note_rattrapage > note_calc THEN
            SET note_calc = (note_calc + NEW.note_rattrapage) / 2;
        END IF;
        SET NEW.note_finale = ROUND(note_calc, 2);
        SET NEW.mention = CASE
            WHEN note_calc >= 16 THEN 'Très Bien'
            WHEN note_calc >= 14 THEN 'Bien'
            WHEN note_calc >= 12 THEN 'Assez Bien'
            WHEN note_calc >= 10 THEN 'Passable'
            ELSE 'Insuffisant'
        END;
    END IF;
END //

CREATE TRIGGER update_note_finale BEFORE UPDATE ON notes
FOR EACH ROW
BEGIN
    DECLARE note_calc DECIMAL(5,2);
    IF NEW.note_cc IS NOT NULL AND NEW.note_examen IS NOT NULL THEN
        SET note_calc = (NEW.note_cc * 0.4) + (NEW.note_examen * 0.6);
        IF NEW.note_rattrapage IS NOT NULL AND NEW.note_rattrapage > note_calc THEN
            SET note_calc = (note_calc + NEW.note_rattrapage) / 2;
        END IF;
        SET NEW.note_finale = ROUND(note_calc, 2);
        SET NEW.mention = CASE
            WHEN note_calc >= 16 THEN 'Très Bien'
            WHEN note_calc >= 14 THEN 'Bien'
            WHEN note_calc >= 12 THEN 'Assez Bien'
            WHEN note_calc >= 10 THEN 'Passable'
            ELSE 'Insuffisant'
        END;
    END IF;
END //

-- Trigger: Générer numéro de reçu automatiquement
CREATE TRIGGER gen_numero_recu BEFORE INSERT ON payments
FOR EACH ROW
BEGIN
    IF NEW.numero_recu IS NULL OR NEW.numero_recu = '' THEN
        SET NEW.numero_recu = CONCAT('REC-', YEAR(NOW()), '-', LPAD((SELECT COALESCE(MAX(id),0)+1 FROM payments), 6, '0'));
    END IF;
END //

-- Trigger: Mettre à jour montant_paye dans enrollment
CREATE TRIGGER update_montant_paye AFTER INSERT ON payments
FOR EACH ROW
BEGIN
    UPDATE enrollments
    SET montant_paye = (SELECT COALESCE(SUM(montant), 0) FROM payments WHERE enrollment_id = NEW.enrollment_id)
    WHERE id = NEW.enrollment_id;
END //
DELIMITER ;
