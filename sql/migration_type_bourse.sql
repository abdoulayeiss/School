-- Migration : ajout du champ type_bourse dans la table students
-- À exécuter une seule fois

ALTER TABLE students
    ADD COLUMN type_bourse ENUM('NB', 'BE') NOT NULL DEFAULT 'NB'
    AFTER type_cours;
