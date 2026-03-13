-- ============================================================
-- MAQUETTE PÉDAGOGIQUE OFFICIELLE ISDB — REESAO
-- Filières : LIC-GE (Gestion des Entreprises)
--            LIC-TL (Transport & Logistique)
-- Source : Documents officiels ISDB
-- Codification :
--   GES[Cycle][Sem][N°UE][N°EC] — ex: GES1121
--   TRL[Cycle][Sem][N°UE][N°EC] — ex: TRL1121
-- Volumes : CM + TD (heures présentiel)
-- ⚠ Exécuter dans phpMyAdmin → base school_db → onglet SQL
-- ============================================================

USE school_db;

-- ============================================================
-- ██████████████████████████████████████████████████████████
-- LICENCE GESTION DES ENTREPRISES  (LIC-GE)
-- 6 semestres | L1: S1-S2 | L2: S3-S4 | L3: S5-S6
-- ██████████████████████████████████████████████████████████
-- ============================================================

-- ============================================================
-- UE — LIC-GE
-- ============================================================
INSERT INTO unites_enseignement (code, libelle, credits, semestre, filiere_id)

-- ── LICENCE 1 — SEMESTRE 1 ──────────────────────────────────
SELECT 'GES111', 'Environnement Économique et Juridique',                      6, 1, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES112', 'Gestion, GRH et Communication (Dominante)',                  6, 1, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES113', 'Finance et Droit',                                            6, 1, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES114', 'Langues et Communication',                                    6, 1, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES115', 'Outils de Base',                                              6, 1, id FROM filieres WHERE code='LIC-GE' UNION ALL

-- ── LICENCE 1 — SEMESTRE 2 ──────────────────────────────────
SELECT 'GES121', 'Comptabilité et Mathématiques Financières',                  6, 2, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES122', 'Gestion d\'Entreprise (Dominante)',                           6, 2, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES123', 'Finance, Fiscalité et Assurance',                             6, 2, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES124', 'Monnaie et Communication Digitale',                           6, 2, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES125', 'Outils de Base',                                              6, 2, id FROM filieres WHERE code='LIC-GE' UNION ALL

-- ── LICENCE 2 — SEMESTRE 3 ──────────────────────────────────
SELECT 'GES211', 'Comptabilité et Statistiques',                                6, 3, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES212', 'Gestion Commerciale (Dominante)',                             6, 3, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES213', 'Droit et Ressources Humaines',                                6, 3, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES214', 'Langues et Communication',                                    6, 3, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES215', 'Outils de Base',                                              6, 3, id FROM filieres WHERE code='LIC-GE' UNION ALL

-- ── LICENCE 2 — SEMESTRE 4 ──────────────────────────────────
SELECT 'GES221', 'Comptabilité Analytique et Droit',                            6, 4, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES222', 'Marketing et Vente (Dominante)',                              6, 4, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES223', 'Économie et Assurance',                                       6, 4, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES224', 'Projet Entrepreneurial',                                      6, 4, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES225', 'Outils de Base',                                              6, 4, id FROM filieres WHERE code='LIC-GE' UNION ALL

-- ── LICENCE 3 — SEMESTRE 5 ──────────────────────────────────
SELECT 'GES311', 'Analyse Financière et Contrôle',                              6, 5, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES312', 'Droit et Audit',                                              6, 5, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES313', 'Marketing des Services et Pratiques Bancaires (Dominante)',   6, 5, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES314', 'Méthodologie et Droit des Sociétés',                          6, 5, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES315', 'Outils Informatiques de Gestion',                             6, 5, id FROM filieres WHERE code='LIC-GE' UNION ALL

-- ── LICENCE 3 — SEMESTRE 6 ──────────────────────────────────
SELECT 'GES322', 'Négociation et Communication Institutionnelle (Dominante)',   6, 6, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES323', 'Business Plan et Gestion des Équipes',                        6, 6, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES324', 'Logiciels et Techniques Bancaires',                           6, 6, id FROM filieres WHERE code='LIC-GE' UNION ALL
SELECT 'GES325', 'Mémoire / Projet de Fin de Cycle',                           12, 6, id FROM filieres WHERE code='LIC-GE';

-- ============================================================
-- MATIÈRES — LIC-GE
-- volume_horaire = CM + TD
-- ============================================================
INSERT INTO matieres (code, libelle, ue_id, coefficient, volume_horaire)

-- ── SEMESTRE 1 ───────────────────────────────────────────────
SELECT 'GES1111', 'Comptabilité Générale',                              id, 3, 20 FROM unites_enseignement WHERE code='GES111' UNION ALL
SELECT 'GES1112', 'Économie Générale',                                  id, 2, 10 FROM unites_enseignement WHERE code='GES111' UNION ALL

SELECT 'GES1121', 'Introduction à la Gestion',                          id, 4, 20 FROM unites_enseignement WHERE code='GES112' UNION ALL
SELECT 'GES1122', 'Marketing',                                          id, 3, 10 FROM unites_enseignement WHERE code='GES112' UNION ALL

SELECT 'GES1131', 'Monnaie et Finance Bancaire',                        id, 2, 15 FROM unites_enseignement WHERE code='GES113' UNION ALL
SELECT 'GES1132', 'Législation',                                        id, 2, 15 FROM unites_enseignement WHERE code='GES113' UNION ALL

SELECT 'GES1141', 'Techniques d\'Expression et de Communication (TEC)', id, 3, 15 FROM unites_enseignement WHERE code='GES114' UNION ALL
SELECT 'GES1142', 'Anglais',                                            id, 3, 15 FROM unites_enseignement WHERE code='GES114' UNION ALL

SELECT 'GES1151', 'Bureautique / Informatique',                         id, 3, 15 FROM unites_enseignement WHERE code='GES115' UNION ALL
SELECT 'GES1152', 'Développement Personnel',                            id, 2, 15 FROM unites_enseignement WHERE code='GES115' UNION ALL

-- ── SEMESTRE 2 ───────────────────────────────────────────────
SELECT 'GES1211', 'Comptabilité Générale II',                           id, 3, 20 FROM unites_enseignement WHERE code='GES121' UNION ALL
SELECT 'GES1212', 'Mathématiques Financières',                          id, 2, 10 FROM unites_enseignement WHERE code='GES121' UNION ALL

SELECT 'GES1221', 'Économie d\'Entreprise',                             id, 4, 20 FROM unites_enseignement WHERE code='GES122' UNION ALL
SELECT 'GES1222', 'Introduction au Management',                         id, 3, 10 FROM unites_enseignement WHERE code='GES122' UNION ALL

SELECT 'GES1231', 'Fiscalité des Entreprises',                          id, 3, 15 FROM unites_enseignement WHERE code='GES123' UNION ALL
SELECT 'GES1232', 'Assurance',                                          id, 2, 15 FROM unites_enseignement WHERE code='GES123' UNION ALL

SELECT 'GES1241', 'Monnaie et Finance Bancaire II',                     id, 2, 15 FROM unites_enseignement WHERE code='GES124' UNION ALL
SELECT 'GES1242', 'Communication Digitale',                             id, 2, 15 FROM unites_enseignement WHERE code='GES124' UNION ALL

SELECT 'GES1251', 'Atelier de Technique d\'Expression (ATE)',           id, 3, 15 FROM unites_enseignement WHERE code='GES125' UNION ALL
SELECT 'GES1252', 'Bureautique II',                                     id, 2, 15 FROM unites_enseignement WHERE code='GES125' UNION ALL

-- ── SEMESTRE 3 ───────────────────────────────────────────────
SELECT 'GES2111', 'Comptabilité Générale III',                          id, 3, 20 FROM unites_enseignement WHERE code='GES211' UNION ALL
SELECT 'GES2112', 'Statistiques Appliquées',                            id, 2, 10 FROM unites_enseignement WHERE code='GES211' UNION ALL

SELECT 'GES2121', 'Force de Vente',                                     id, 4, 20 FROM unites_enseignement WHERE code='GES212' UNION ALL
SELECT 'GES2122', 'Techniques et Pratiques Bancaires',                  id, 2, 10 FROM unites_enseignement WHERE code='GES212' UNION ALL

SELECT 'GES2131', 'Droit des Obligations',                              id, 2, 15 FROM unites_enseignement WHERE code='GES213' UNION ALL
SELECT 'GES2132', 'Gestion des Ressources Humaines',                    id, 3, 15 FROM unites_enseignement WHERE code='GES213' UNION ALL

SELECT 'GES2141', 'Business English',                                   id, 3, 15 FROM unites_enseignement WHERE code='GES214' UNION ALL
SELECT 'GES2142', 'Techniques d\'Expression et de Communication (TEC)', id, 3, 15 FROM unites_enseignement WHERE code='GES214' UNION ALL

SELECT 'GES2151', 'Bureautique / Informatique',                         id, 3, 20 FROM unites_enseignement WHERE code='GES215' UNION ALL
SELECT 'GES2152', 'Logiciels de Gestion',                               id, 2, 10 FROM unites_enseignement WHERE code='GES215' UNION ALL

-- ── SEMESTRE 4 ───────────────────────────────────────────────
SELECT 'GES2211', 'Comptabilité Analytique',                            id, 2, 15 FROM unites_enseignement WHERE code='GES221' UNION ALL
SELECT 'GES2212', 'Responsabilité Civile',                              id, 2, 15 FROM unites_enseignement WHERE code='GES221' UNION ALL

SELECT 'GES2221', 'Étude de Marché',                                    id, 4, 20 FROM unites_enseignement WHERE code='GES222' UNION ALL
SELECT 'GES2222', 'Techniques de Vente',                                id, 3, 10 FROM unites_enseignement WHERE code='GES222' UNION ALL

SELECT 'GES2231', 'Économie d\'Entreprise II',                          id, 3, 15 FROM unites_enseignement WHERE code='GES223' UNION ALL
SELECT 'GES2232', 'Assurance (Approfondissement)',                       id, 2, 15 FROM unites_enseignement WHERE code='GES223' UNION ALL

SELECT 'GES2241', 'Entrepreneuriat',                                    id, 3, 15 FROM unites_enseignement WHERE code='GES224' UNION ALL
SELECT 'GES2242', 'Techniques Bancaires II',                            id, 2, 15 FROM unites_enseignement WHERE code='GES224' UNION ALL

SELECT 'GES2251', 'Bureautique III',                                    id, 3, 15 FROM unites_enseignement WHERE code='GES225' UNION ALL
SELECT 'GES2252', 'Logiciels de Gestion II',                            id, 2, 15 FROM unites_enseignement WHERE code='GES225' UNION ALL

-- ── SEMESTRE 5 ───────────────────────────────────────────────
SELECT 'GES3111', 'Analyse Financière',                                 id, 3, 10 FROM unites_enseignement WHERE code='GES311' UNION ALL
SELECT 'GES3112', 'Contrôle Budgétaire',                                id, 2, 10 FROM unites_enseignement WHERE code='GES311' UNION ALL
SELECT 'GES3113', 'Comptabilité des Sociétés',                          id, 2, 10 FROM unites_enseignement WHERE code='GES311' UNION ALL

SELECT 'GES3121', 'Droit Commercial',                                   id, 2, 15 FROM unites_enseignement WHERE code='GES312' UNION ALL
SELECT 'GES3122', 'Audit Social',                                       id, 2, 15 FROM unites_enseignement WHERE code='GES312' UNION ALL

SELECT 'GES3131', 'Marketing des Services',                             id, 4, 20 FROM unites_enseignement WHERE code='GES313' UNION ALL
SELECT 'GES3132', 'Pratiques Bancaires',                                id, 2, 10 FROM unites_enseignement WHERE code='GES313' UNION ALL

SELECT 'GES3141', 'Travaux de Fin d\'Exercice',                         id, 2, 15 FROM unites_enseignement WHERE code='GES314' UNION ALL
SELECT 'GES3142', 'Droit des Sociétés',                                 id, 2, 15 FROM unites_enseignement WHERE code='GES314' UNION ALL

SELECT 'GES3151', 'Bureautique Avancée / Sage Comptabilité',            id, 3, 15 FROM unites_enseignement WHERE code='GES315' UNION ALL
SELECT 'GES3152', 'Méthodologie de Rédaction et Recherche',             id, 2, 15 FROM unites_enseignement WHERE code='GES315' UNION ALL

-- ── SEMESTRE 6 ───────────────────────────────────────────────
SELECT 'GES3221', 'Négociation Commerciale',                            id, 4, 15 FROM unites_enseignement WHERE code='GES322' UNION ALL
SELECT 'GES3222', 'Communication Institutionnelle',                     id, 4, 15 FROM unites_enseignement WHERE code='GES322' UNION ALL

SELECT 'GES3231', 'Business Plan',                                      id, 3, 20 FROM unites_enseignement WHERE code='GES323' UNION ALL
SELECT 'GES3232', 'Management des Équipes (RH)',                        id, 2, 10 FROM unites_enseignement WHERE code='GES323' UNION ALL

SELECT 'GES3241', 'SAARI / Gestion Commerciale',                        id, 2, 15 FROM unites_enseignement WHERE code='GES324' UNION ALL
SELECT 'GES3242', 'Techniques Bancaires Avancées',                      id, 2, 15 FROM unites_enseignement WHERE code='GES324' UNION ALL

SELECT 'GES3251', 'Méthodologie de Rédaction du Mémoire',               id, 3,  0 FROM unites_enseignement WHERE code='GES325' UNION ALL
SELECT 'GES3252', 'Soutenance du Mémoire',                              id, 2,  0 FROM unites_enseignement WHERE code='GES325';


-- ============================================================
-- ██████████████████████████████████████████████████████████
-- LICENCE TRANSPORT & LOGISTIQUE  (LIC-TL)
-- 6 semestres | L1: S1-S2 | L2: S3-S4 | L3: S5-S6
-- ██████████████████████████████████████████████████████████
-- ============================================================

-- ============================================================
-- UE — LIC-TL
-- ============================================================
INSERT INTO unites_enseignement (code, libelle, credits, semestre, filiere_id)

-- ── LICENCE 1 — SEMESTRE 1 ──────────────────────────────────
SELECT 'TRL111', 'Comptabilité & Économie',                                     6, 1, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL112', 'Logistique & Transit Douane (Dominante)',                      6, 1, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL113', 'Droit & Communication',                                        6, 1, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL114', 'Anglais & Marketing',                                          6, 1, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL115', 'Outils de Base',                                               6, 1, id FROM filieres WHERE code='LIC-TL' UNION ALL

-- ── LICENCE 1 — SEMESTRE 2 ──────────────────────────────────
SELECT 'TRL121', 'Comptabilité & Mathématiques Financières',                    6, 2, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL122', 'Logistique & Transit Douane II (Dominante)',                   6, 2, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL123', 'Commerce International & Droit du Transport',                  6, 2, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL124', 'Économie d\'Entreprise & Fiscalité',                           6, 2, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL125', 'Outils de Base',                                               6, 2, id FROM filieres WHERE code='LIC-TL' UNION ALL

-- ── LICENCE 2 — SEMESTRE 3 ──────────────────────────────────
SELECT 'TRL211', 'Comptabilité & Statistiques',                                  6, 3, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL212', 'Logistique & Transit Douane III (Dominante)',                  6, 3, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL213', 'Droit des Obligations & TEC',                                  6, 3, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL214', 'Force de Vente & Business English',                            6, 3, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL215', 'Outils de Base',                                               6, 3, id FROM filieres WHERE code='LIC-TL' UNION ALL

-- ── LICENCE 2 — SEMESTRE 4 ──────────────────────────────────
SELECT 'TRL221', 'Comptabilité Analytique & Responsabilité Civile',             6, 4, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL222', 'Logistique IV & Économie d\'Entreprise (Dominante)',           6, 4, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL223', 'Études de Marché & Techniques de Vente',                       6, 4, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL224', 'Projet Entrepreneurial',                                       6, 4, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL225', 'Outils de Base',                                               6, 4, id FROM filieres WHERE code='LIC-TL' UNION ALL

-- ── LICENCE 3 — SEMESTRE 5 ──────────────────────────────────
SELECT 'TRL311', 'Analyse Financière & Contrôle Budgétaire',                    6, 5, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL312', 'Supply Chain & Gestion des Approvisionnements (Dominante)',    6, 5, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL313', 'Droit Commercial & Marketing des Services',                    6, 5, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL314', 'Préprofessionnalisation',                                      6, 5, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL315', 'Outils Informatiques de Gestion',                              6, 5, id FROM filieres WHERE code='LIC-TL' UNION ALL

-- ── LICENCE 3 — SEMESTRE 6 ──────────────────────────────────
SELECT 'TRL322', 'Logistique Internationale & Gestion des Stocks (Dominante)',   6, 6, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL323', 'Assurance Transport & Business Plan',                          6, 6, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL324', 'Négociation Commerciale, Communication & Saari',               6, 6, id FROM filieres WHERE code='LIC-TL' UNION ALL
SELECT 'TRL325', 'Mémoire / Projet de Fin de Cycle',                            12, 6, id FROM filieres WHERE code='LIC-TL';

-- ============================================================
-- MATIÈRES — LIC-TL
-- volume_horaire = CM + TD
-- ============================================================
INSERT INTO matieres (code, libelle, ue_id, coefficient, volume_horaire)

-- ── SEMESTRE 1 ───────────────────────────────────────────────
SELECT 'TRL1111', 'Comptabilité Générale',                               id, 3, 20 FROM unites_enseignement WHERE code='TRL111' UNION ALL
SELECT 'TRL1112', 'Économie Générale',                                   id, 2, 10 FROM unites_enseignement WHERE code='TRL111' UNION ALL

SELECT 'TRL1121', 'Logistique Fondamentale',                             id, 4, 15 FROM unites_enseignement WHERE code='TRL112' UNION ALL
SELECT 'TRL1122', 'Transit & Douane',                                    id, 4, 15 FROM unites_enseignement WHERE code='TRL112' UNION ALL

SELECT 'TRL1131', 'Législation',                                         id, 2, 15 FROM unites_enseignement WHERE code='TRL113' UNION ALL
SELECT 'TRL1132', 'Techniques d\'Expression et de Communication (TEC)',  id, 2, 15 FROM unites_enseignement WHERE code='TRL113' UNION ALL

SELECT 'TRL1141', 'Anglais',                                             id, 3, 15 FROM unites_enseignement WHERE code='TRL114' UNION ALL
SELECT 'TRL1142', 'Marketing',                                           id, 2, 15 FROM unites_enseignement WHERE code='TRL114' UNION ALL

SELECT 'TRL1151', 'Bureautique',                                         id, 3, 15 FROM unites_enseignement WHERE code='TRL115' UNION ALL
SELECT 'TRL1152', 'Développement Personnel',                             id, 2, 15 FROM unites_enseignement WHERE code='TRL115' UNION ALL

-- ── SEMESTRE 2 ───────────────────────────────────────────────
SELECT 'TRL1211', 'Comptabilité Générale II',                            id, 3, 20 FROM unites_enseignement WHERE code='TRL121' UNION ALL
SELECT 'TRL1212', 'Mathématiques Financières',                           id, 2, 10 FROM unites_enseignement WHERE code='TRL121' UNION ALL

SELECT 'TRL1221', 'Logistique II',                                       id, 4, 15 FROM unites_enseignement WHERE code='TRL122' UNION ALL
SELECT 'TRL1222', 'Transit & Douane II',                                 id, 4, 15 FROM unites_enseignement WHERE code='TRL122' UNION ALL

SELECT 'TRL1231', 'Commerce International',                              id, 3, 15 FROM unites_enseignement WHERE code='TRL123' UNION ALL
SELECT 'TRL1232', 'Droit du Transport',                                  id, 3, 15 FROM unites_enseignement WHERE code='TRL123' UNION ALL

SELECT 'TRL1241', 'Économie d\'Entreprise',                              id, 2, 15 FROM unites_enseignement WHERE code='TRL124' UNION ALL
SELECT 'TRL1242', 'Fiscalité',                                           id, 3, 15 FROM unites_enseignement WHERE code='TRL124' UNION ALL

SELECT 'TRL1251', 'Communication Digitale',                              id, 2, 15 FROM unites_enseignement WHERE code='TRL125' UNION ALL
SELECT 'TRL1252', 'Atelier Traitement de l\'Écrit (ATE)',                id, 3, 15 FROM unites_enseignement WHERE code='TRL125' UNION ALL

-- ── SEMESTRE 3 ───────────────────────────────────────────────
SELECT 'TRL2111', 'Comptabilité Générale III',                           id, 3, 20 FROM unites_enseignement WHERE code='TRL211' UNION ALL
SELECT 'TRL2112', 'Statistiques Appliquées',                             id, 2, 10 FROM unites_enseignement WHERE code='TRL211' UNION ALL

SELECT 'TRL2121', 'Logistique III',                                      id, 4, 15 FROM unites_enseignement WHERE code='TRL212' UNION ALL
SELECT 'TRL2122', 'Transit & Douane III',                                id, 4, 15 FROM unites_enseignement WHERE code='TRL212' UNION ALL

SELECT 'TRL2131', 'Droit des Obligations',                               id, 2, 15 FROM unites_enseignement WHERE code='TRL213' UNION ALL
SELECT 'TRL2132', 'Techniques d\'Expression et de Communication (TEC)',  id, 2, 15 FROM unites_enseignement WHERE code='TRL213' UNION ALL

SELECT 'TRL2141', 'Force de Vente',                                      id, 2, 15 FROM unites_enseignement WHERE code='TRL214' UNION ALL
SELECT 'TRL2142', 'Business English',                                    id, 3, 15 FROM unites_enseignement WHERE code='TRL214' UNION ALL

SELECT 'TRL2151', 'Bureautique',                                         id, 3, 20 FROM unites_enseignement WHERE code='TRL215' UNION ALL
SELECT 'TRL2152', 'Logiciels Métier',                                    id, 2, 10 FROM unites_enseignement WHERE code='TRL215' UNION ALL

-- ── SEMESTRE 4 ───────────────────────────────────────────────
SELECT 'TRL2211', 'Comptabilité Analytique',                             id, 3, 20 FROM unites_enseignement WHERE code='TRL221' UNION ALL
SELECT 'TRL2212', 'Responsabilité Civile',                               id, 2, 10 FROM unites_enseignement WHERE code='TRL221' UNION ALL

SELECT 'TRL2221', 'Logistique IV',                                       id, 4, 20 FROM unites_enseignement WHERE code='TRL222' UNION ALL
SELECT 'TRL2222', 'Économie d\'Entreprise II',                           id, 2, 10 FROM unites_enseignement WHERE code='TRL222' UNION ALL

SELECT 'TRL2231', 'Études de Marché',                                    id, 3, 20 FROM unites_enseignement WHERE code='TRL223' UNION ALL
SELECT 'TRL2232', 'Techniques de Vente',                                 id, 2, 10 FROM unites_enseignement WHERE code='TRL223' UNION ALL

SELECT 'TRL2241', 'Entrepreneuriat & Création d\'Entreprise',            id, 3, 30 FROM unites_enseignement WHERE code='TRL224' UNION ALL

SELECT 'TRL2251', 'Bureautique III',                                     id, 3, 15 FROM unites_enseignement WHERE code='TRL225' UNION ALL
SELECT 'TRL2252', 'Logiciels Métier II',                                 id, 2, 15 FROM unites_enseignement WHERE code='TRL225' UNION ALL

-- ── SEMESTRE 5 ───────────────────────────────────────────────
SELECT 'TRL3111', 'Analyse Financière',                                  id, 2, 10 FROM unites_enseignement WHERE code='TRL311' UNION ALL
SELECT 'TRL3112', 'Contrôle Budgétaire',                                 id, 2, 10 FROM unites_enseignement WHERE code='TRL311' UNION ALL
SELECT 'TRL3113', 'Comptabilité des Sociétés',                           id, 2, 10 FROM unites_enseignement WHERE code='TRL311' UNION ALL

SELECT 'TRL3121', 'Supply Chain Management',                             id, 4, 15 FROM unites_enseignement WHERE code='TRL312' UNION ALL
SELECT 'TRL3122', 'Gestion des Approvisionnements',                      id, 4, 15 FROM unites_enseignement WHERE code='TRL312' UNION ALL

SELECT 'TRL3131', 'Droit Commercial',                                    id, 2, 15 FROM unites_enseignement WHERE code='TRL313' UNION ALL
SELECT 'TRL3132', 'Marketing des Services',                              id, 2, 15 FROM unites_enseignement WHERE code='TRL313' UNION ALL

SELECT 'TRL3141', 'Travaux de Fin d\'Exercice',                          id, 2, 20 FROM unites_enseignement WHERE code='TRL314' UNION ALL
SELECT 'TRL3142', 'Droit des Sociétés',                                  id, 2, 10 FROM unites_enseignement WHERE code='TRL314' UNION ALL

SELECT 'TRL3151', 'Bureautique',                                         id, 3, 15 FROM unites_enseignement WHERE code='TRL315' UNION ALL
SELECT 'TRL3152', 'Sage Comptabilité',                                   id, 2, 15 FROM unites_enseignement WHERE code='TRL315' UNION ALL

-- ── SEMESTRE 6 ───────────────────────────────────────────────
SELECT 'TRL3221', 'Logistique Internationale',                           id, 4, 15 FROM unites_enseignement WHERE code='TRL322' UNION ALL
SELECT 'TRL3222', 'Gestion des Stocks',                                  id, 4, 15 FROM unites_enseignement WHERE code='TRL322' UNION ALL

SELECT 'TRL3231', 'Assurance Transport',                                 id, 2, 15 FROM unites_enseignement WHERE code='TRL323' UNION ALL
SELECT 'TRL3232', 'Business Plan',                                       id, 3, 15 FROM unites_enseignement WHERE code='TRL323' UNION ALL

SELECT 'TRL3241', 'Négociation Commerciale & Communication Institutionnelle', id, 2, 15 FROM unites_enseignement WHERE code='TRL324' UNION ALL
SELECT 'TRL3242', 'Saari (Gestion Commerciale)',                         id, 2, 15 FROM unites_enseignement WHERE code='TRL324' UNION ALL

SELECT 'TRL3251', 'Méthodologie de Rédaction du Mémoire',                id, 3,  0 FROM unites_enseignement WHERE code='TRL325' UNION ALL
SELECT 'TRL3252', 'Soutenance du Mémoire',                               id, 2,  0 FROM unites_enseignement WHERE code='TRL325';

-- ============================================================
-- Vérification rapide (décommenter pour contrôler)
-- ============================================================
-- SELECT 'UEs LIC-GE',      COUNT(*) FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-GE');
-- SELECT 'UEs LIC-TL',      COUNT(*) FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-TL');
-- SELECT 'Matières LIC-GE', COUNT(*) FROM matieres WHERE ue_id IN (SELECT id FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-GE'));
-- SELECT 'Matières LIC-TL', COUNT(*) FROM matieres WHERE ue_id IN (SELECT id FROM unites_enseignement WHERE filiere_id=(SELECT id FROM filieres WHERE code='LIC-TL'));
