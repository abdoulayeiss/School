-- ============================================================
-- MAQUETTE PÉDAGOGIQUE : MARKETING & COMMUNICATION DIGITALE
-- Filière : LIC-MCD | Licence 1, 2, 3 | 6 semestres
-- 29 UEs  | 59 Matières | 180 crédits
-- Sémestres : L1→S1,S2 | L2→S3,S4 | L3→S5,S6
-- ⚠ Exécuter dans phpMyAdmin → base school_db → onglet SQL
-- ============================================================

USE school_db;

-- ============================================================
-- 1. UNITÉS D'ENSEIGNEMENT (UE)
-- ============================================================

INSERT INTO unites_enseignement (code, libelle, credits, semestre, filiere_id)
-- ── LICENCE 1 — SEMESTRE 1 ──────────────────────────────────
SELECT 'MKC111', 'Comptabilité & Économie', 6, 1, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC112', 'Marketing & Communication (Dominante)', 6, 1, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC113', 'Législation & Finance Bancaire', 6, 1, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC114', 'Anglais & Gestion des Ressources Humaines', 6, 1, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC115', 'Outils de Base', 6, 1, id FROM filieres WHERE code='LIC-MCD' UNION ALL
-- ── LICENCE 1 — SEMESTRE 2 ──────────────────────────────────
SELECT 'MKC121', 'Comptabilité & Mathématiques Financières', 6, 2, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC122', 'Communication Digitale & Infographie (Dominante)', 6, 2, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC123', 'Économie d\'Entreprise & Management', 6, 2, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC124', 'Finance, Fiscalité & Assurance', 6, 2, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC125', 'Outils de Base', 6, 2, id FROM filieres WHERE code='LIC-MCD' UNION ALL
-- ── LICENCE 2 — SEMESTRE 3 ──────────────────────────────────
SELECT 'MKC211', 'Comptabilité & Statistiques', 6, 3, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC212', 'Droit des Contrats & Techniques Bancaires', 6, 3, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC213', 'Force de Vente & TEC (Dominante)', 6, 3, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC214', 'Business English & Gestion RH', 6, 3, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC215', 'Outils de Base', 6, 3, id FROM filieres WHERE code='LIC-MCD' UNION ALL
-- ── LICENCE 2 — SEMESTRE 4 ──────────────────────────────────
SELECT 'MKC221', 'Comptabilité Analytique & Responsabilité Civile', 6, 4, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC222', 'Études de Marché & Technique de Vente (Dominante)', 6, 4, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC223', 'Économie d\'Entreprise & Assurance', 6, 4, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC224', 'Techniques Bancaires & Projet Entrepreneurial', 6, 4, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC225', 'Outils de Base', 6, 4, id FROM filieres WHERE code='LIC-MCD' UNION ALL
-- ── LICENCE 3 — SEMESTRE 5 ──────────────────────────────────
SELECT 'MKC311', 'Analyse Financière & Contrôle Budgétaire', 6, 5, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC312', 'Droit Commercial & Audit Social', 6, 5, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC313', 'Marketing des Services & Pratiques Bancaires (Dominante)', 6, 5, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC314', 'Préprofessionnalisation', 6, 5, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC315', 'Outils Informatiques de Gestion', 6, 5, id FROM filieres WHERE code='LIC-MCD' UNION ALL
-- ── LICENCE 3 — SEMESTRE 6 ──────────────────────────────────
SELECT 'MKC322', 'Négociation Commerciale & Communication Institutionnelle (Dominante)', 6, 6, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC323', 'Business Plan & Pratiques Bancaires', 6, 6, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC324', 'Management des Équipes & Saari Gestion Commerciale', 6, 6, id FROM filieres WHERE code='LIC-MCD' UNION ALL
SELECT 'MKC325', 'Mémoire / Projet de Fin de Cycle', 12, 6, id FROM filieres WHERE code='LIC-MCD';

-- ============================================================
-- 2. MATIÈRES (EC — Éléments Constitutifs)
-- volume_horaire = CM + TD (heures présentiel, TP=0 partout)
-- ============================================================

INSERT INTO matieres (code, libelle, ue_id, coefficient, volume_horaire)

-- ── SEMESTRE 1 ───────────────────────────────────────────────
SELECT 'MKC1111', 'Comptabilité Générale',                    id, 3, 20 FROM unites_enseignement WHERE code='MKC111' UNION ALL
SELECT 'MKC1112', 'Économie Générale',                        id, 2, 10 FROM unites_enseignement WHERE code='MKC111' UNION ALL
SELECT 'MKC1121', 'Marketing Fondamental',                    id, 4, 20 FROM unites_enseignement WHERE code='MKC112' UNION ALL
SELECT 'MKC1122', 'Techniques d\'Expression et de Communication', id, 3, 10 FROM unites_enseignement WHERE code='MKC112' UNION ALL
SELECT 'MKC1131', 'Législation',                              id, 2, 15 FROM unites_enseignement WHERE code='MKC113' UNION ALL
SELECT 'MKC1132', 'Monnaie & Finance Bancaire',               id, 2, 15 FROM unites_enseignement WHERE code='MKC113' UNION ALL
SELECT 'MKC1141', 'Anglais',                                  id, 3, 15 FROM unites_enseignement WHERE code='MKC114' UNION ALL
SELECT 'MKC1142', 'Introduction à la GRH',                    id, 2, 15 FROM unites_enseignement WHERE code='MKC114' UNION ALL
SELECT 'MKC1151', 'Bureautique',                              id, 3, 15 FROM unites_enseignement WHERE code='MKC115' UNION ALL
SELECT 'MKC1152', 'Développement Personnel',                  id, 2, 15 FROM unites_enseignement WHERE code='MKC115' UNION ALL

-- ── SEMESTRE 2 ───────────────────────────────────────────────
SELECT 'MKC1211', 'Comptabilité Générale II',                 id, 3, 20 FROM unites_enseignement WHERE code='MKC121' UNION ALL
SELECT 'MKC1212', 'Mathématiques Financières',                id, 2, 10 FROM unites_enseignement WHERE code='MKC121' UNION ALL
SELECT 'MKC1221', 'Communication Digitale',                   id, 4, 20 FROM unites_enseignement WHERE code='MKC122' UNION ALL
SELECT 'MKC1222', 'Infographie',                              id, 3, 10 FROM unites_enseignement WHERE code='MKC122' UNION ALL
SELECT 'MKC1231', 'Économie d\'Entreprise',                   id, 3, 15 FROM unites_enseignement WHERE code='MKC123' UNION ALL
SELECT 'MKC1232', 'Introduction au Management',               id, 2, 15 FROM unites_enseignement WHERE code='MKC123' UNION ALL
SELECT 'MKC1241', 'Monnaie & Finance Bancaire II',            id, 2, 15 FROM unites_enseignement WHERE code='MKC124' UNION ALL
SELECT 'MKC1242', 'Fiscalité & Assurance',                    id, 2, 15 FROM unites_enseignement WHERE code='MKC124' UNION ALL
SELECT 'MKC1251', 'Atelier Traitement de l\'Écrit',           id, 3, 15 FROM unites_enseignement WHERE code='MKC125' UNION ALL
SELECT 'MKC1252', 'Bureautique II',                           id, 2, 15 FROM unites_enseignement WHERE code='MKC125' UNION ALL

-- ── SEMESTRE 3 ───────────────────────────────────────────────
SELECT 'MKC2111', 'Comptabilité Générale III',                id, 3, 20 FROM unites_enseignement WHERE code='MKC211' UNION ALL
SELECT 'MKC2112', 'Statistiques Appliquées',                  id, 2, 10 FROM unites_enseignement WHERE code='MKC211' UNION ALL
SELECT 'MKC2121', 'Droit des Contrats',                       id, 2, 15 FROM unites_enseignement WHERE code='MKC212' UNION ALL
SELECT 'MKC2122', 'Techniques Bancaires',                     id, 2, 15 FROM unites_enseignement WHERE code='MKC212' UNION ALL
SELECT 'MKC2131', 'Force de Vente',                           id, 3, 15 FROM unites_enseignement WHERE code='MKC213' UNION ALL
SELECT 'MKC2132', 'Techniques d\'Expression et de Communication', id, 3, 15 FROM unites_enseignement WHERE code='MKC213' UNION ALL
SELECT 'MKC2141', 'Business English',                         id, 3, 15 FROM unites_enseignement WHERE code='MKC214' UNION ALL
SELECT 'MKC2142', 'Gestion des Ressources Humaines',          id, 2, 15 FROM unites_enseignement WHERE code='MKC214' UNION ALL
SELECT 'MKC2151', 'Bureautique',                              id, 3, 20 FROM unites_enseignement WHERE code='MKC215' UNION ALL
SELECT 'MKC2152', 'Logiciels de Gestion',                     id, 2, 10 FROM unites_enseignement WHERE code='MKC215' UNION ALL

-- ── SEMESTRE 4 ───────────────────────────────────────────────
SELECT 'MKC2211', 'Comptabilité Analytique',                  id, 2, 15 FROM unites_enseignement WHERE code='MKC221' UNION ALL
SELECT 'MKC2212', 'Responsabilité Civile',                    id, 2, 15 FROM unites_enseignement WHERE code='MKC221' UNION ALL
SELECT 'MKC2221', 'Études de Marché',                         id, 4, 20 FROM unites_enseignement WHERE code='MKC222' UNION ALL
SELECT 'MKC2222', 'Technique de Vente',                       id, 3, 10 FROM unites_enseignement WHERE code='MKC222' UNION ALL
SELECT 'MKC2231', 'Économie d\'Entreprise II',                id, 3, 15 FROM unites_enseignement WHERE code='MKC223' UNION ALL
SELECT 'MKC2232', 'Assurance',                                id, 2, 15 FROM unites_enseignement WHERE code='MKC223' UNION ALL
SELECT 'MKC2241', 'Techniques Bancaires II',                  id, 2, 15 FROM unites_enseignement WHERE code='MKC224' UNION ALL
SELECT 'MKC2242', 'Entrepreneuriat',                          id, 3, 15 FROM unites_enseignement WHERE code='MKC224' UNION ALL
SELECT 'MKC2251', 'Bureautique III',                          id, 3, 15 FROM unites_enseignement WHERE code='MKC225' UNION ALL
SELECT 'MKC2252', 'Logiciels de Gestion II',                  id, 2, 15 FROM unites_enseignement WHERE code='MKC225' UNION ALL

-- ── SEMESTRE 5 ───────────────────────────────────────────────
SELECT 'MKC3111', 'Analyse Financière',                       id, 3, 10 FROM unites_enseignement WHERE code='MKC311' UNION ALL
SELECT 'MKC3112', 'Contrôle Budgétaire',                      id, 2, 10 FROM unites_enseignement WHERE code='MKC311' UNION ALL
SELECT 'MKC3113', 'Comptabilité des Sociétés',                id, 2, 10 FROM unites_enseignement WHERE code='MKC311' UNION ALL
SELECT 'MKC3121', 'Droit Commercial',                         id, 2, 15 FROM unites_enseignement WHERE code='MKC312' UNION ALL
SELECT 'MKC3122', 'Audit Social',                             id, 2, 15 FROM unites_enseignement WHERE code='MKC312' UNION ALL
SELECT 'MKC3131', 'Marketing des Services',                   id, 4, 20 FROM unites_enseignement WHERE code='MKC313' UNION ALL
SELECT 'MKC3132', 'Pratiques Bancaires',                      id, 2, 10 FROM unites_enseignement WHERE code='MKC313' UNION ALL
SELECT 'MKC3141', 'Travaux de Fin d\'Exercice',               id, 2, 20 FROM unites_enseignement WHERE code='MKC314' UNION ALL
SELECT 'MKC3142', 'Droit des Sociétés',                       id, 2, 10 FROM unites_enseignement WHERE code='MKC314' UNION ALL
SELECT 'MKC3151', 'Bureautique',                              id, 3, 15 FROM unites_enseignement WHERE code='MKC315' UNION ALL
SELECT 'MKC3152', 'Sage Comptabilité',                        id, 2, 15 FROM unites_enseignement WHERE code='MKC315' UNION ALL

-- ── SEMESTRE 6 ───────────────────────────────────────────────
SELECT 'MKC3221', 'Négociation Commerciale',                  id, 4, 15 FROM unites_enseignement WHERE code='MKC322' UNION ALL
SELECT 'MKC3222', 'Communication Institutionnelle',           id, 4, 15 FROM unites_enseignement WHERE code='MKC322' UNION ALL
SELECT 'MKC3231', 'Business Plan',                            id, 3, 20 FROM unites_enseignement WHERE code='MKC323' UNION ALL
SELECT 'MKC3232', 'Pratiques Bancaires',                      id, 2, 10 FROM unites_enseignement WHERE code='MKC323' UNION ALL
SELECT 'MKC3241', 'Management des Équipes',                   id, 2, 15 FROM unites_enseignement WHERE code='MKC324' UNION ALL
SELECT 'MKC3242', 'Saari — Gestion Commerciale',              id, 2, 15 FROM unites_enseignement WHERE code='MKC324' UNION ALL
SELECT 'MKC3251', 'Méthodologie de Rédaction du Mémoire',     id, 3,  0 FROM unites_enseignement WHERE code='MKC325' UNION ALL
SELECT 'MKC3252', 'Soutenance du Mémoire',                    id, 2,  0 FROM unites_enseignement WHERE code='MKC325';

-- ============================================================
-- Vérification rapide
-- ============================================================
-- SELECT 'UEs insérées', COUNT(*) FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-MCD');
-- SELECT 'Matières insérées', COUNT(*) FROM matieres WHERE ue_id IN (SELECT id FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-MCD'));
