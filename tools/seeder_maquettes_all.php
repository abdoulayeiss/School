<?php
/**
 * Seeder : Toutes les maquettes pédagogiques ISDB
 * Exécuter : php tools/seeder_maquettes_all.php
 */
require_once __DIR__ . '/../config/database.php';
$db = Database::getInstance()->getConnection();

$maquettes = [

// ════════════════════════════════════════════════════════════════
// BTS TRANSPORT LOGISTIQUE
// ════════════════════════════════════════════════════════════════
'BTS-TL' => [
  [['BTL11','Fondements du Transport & Logistique',6,1],[
    ['BTL111','Transport Fondamental',4,20],['BTL112','Introduction à la Logistique',2,10]]],
  [['BTL12','Géographie & Économie des Transports',6,1],[
    ['BTL121','Géographie des Transports',3,15],['BTL122','Économie Générale',3,15]]],
  [['BTL13','Droit & Réglementation des Transports',6,1],[
    ['BTL131','Droit Commercial',3,15],['BTL132','Réglementation des Transports',3,15]]],
  [['BTL14','Comptabilité & Gestion',6,1],[
    ['BTL141','Comptabilité Générale',4,20],['BTL142','Introduction à la Gestion',2,10]]],
  [['BTL15','Communication & Bureautique',6,1],[
    ['BTL151','Expression & Communication',3,15],['BTL152','Bureautique',3,15]]],

  [['BTL21','Transport Maritime & Aérien',6,2],[
    ['BTL211','Transport Maritime',4,20],['BTL212','Transport Aérien',2,10]]],
  [['BTL22','Transit & Douane',6,2],[
    ['BTL221','Procédures Douanières',4,20],['BTL222','Régimes Douaniers',2,10]]],
  [['BTL23','Commerce International',6,2],[
    ['BTL231','Techniques du Commerce Extérieur',3,15],['BTL232','Incoterms & Crédit Documentaire',3,15]]],
  [['BTL24','Comptabilité & Finance',6,2],[
    ['BTL241','Comptabilité Générale II',3,20],['BTL242','Mathématiques Financières',3,10]]],
  [['BTL25','Anglais Professionnel',6,2],[
    ['BTL251','Business English',3,15],['BTL252','Communication Écrite',3,15]]],

  [['BTL31','Entreposage & Gestion des Stocks',6,3],[
    ['BTL311','Gestion des Entrepôts',4,20],['BTL312','Gestion des Stocks',2,10]]],
  [['BTL32','Supply Chain Management',6,3],[
    ['BTL321','Chaîne Logistique',4,20],['BTL322','Optimisation des Flux',2,10]]],
  [['BTL33','Management & Gestion RH',6,3],[
    ['BTL331','Management des Équipes',3,15],['BTL332','Gestion des Ressources Humaines',3,15]]],
  [['BTL34','Fiscalité & Assurance Transport',6,3],[
    ['BTL341','Fiscalité des Entreprises',3,15],['BTL342','Assurance Transport',3,15]]],
  [['BTL35','Outils Informatiques de Gestion',6,3],[
    ['BTL351','Logiciels de Gestion',3,15],['BTL352','Informatique Appliquée',3,15]]],

  [['BTL41','Transport Multimodal',6,4],[
    ['BTL411','Transport Routier & Ferroviaire',4,20],['BTL412','Intermodalité',2,10]]],
  [['BTL42','Gestion de Projet Logistique',6,4],[
    ['BTL421','Planification de Projets',4,20],['BTL422','Contrôle & Évaluation',2,10]]],
  [['BTL43','Droit des Transports Internationaux',6,4],[
    ['BTL431','Conventions Internationales',3,15],['BTL432','Contrats de Transport',3,15]]],
  [['BTL44','Comptabilité Analytique',6,4],[
    ['BTL441','Comptabilité Analytique',3,15],['BTL442','Contrôle de Gestion',3,15]]],
  [['BTL45','Projet Professionnel',6,4],[
    ['BTL451','Méthodologie de Rapport de Stage',3,0],['BTL452','Soutenance',3,0]]],
],

// ════════════════════════════════════════════════════════════════
// BTS MARKETING ET COMMUNICATION DIGITALE
// ════════════════════════════════════════════════════════════════
'BTS-MCD' => [
  [['BMD11','Marketing Fondamental',6,1],[
    ['BMD111','Principes du Marketing',4,20],['BMD112','Comportement du Consommateur',2,10]]],
  [['BMD12','Communication & Expression',6,1],[
    ['BMD121','Techniques d\'Expression et Communication',3,15],['BMD122','Prise de parole en public',3,15]]],
  [['BMD13','Économie & Droit',6,1],[
    ['BMD131','Économie Générale',3,15],['BMD132','Droit Commercial',3,15]]],
  [['BMD14','Comptabilité & Gestion',6,1],[
    ['BMD141','Comptabilité Générale',4,20],['BMD142','Gestion d\'Entreprise',2,10]]],
  [['BMD15','Bureautique & Infographie de Base',6,1],[
    ['BMD151','Bureautique',3,15],['BMD152','Introduction à l\'Infographie',3,15]]],

  [['BMD21','Communication Digitale',6,2],[
    ['BMD211','Réseaux Sociaux & Community Management',4,20],['BMD212','Marketing Digital',2,10]]],
  [['BMD22','Publicité & Médias',6,2],[
    ['BMD221','Techniques Publicitaires',4,20],['BMD222','Plans Médias',2,10]]],
  [['BMD23','Commerce & Vente',6,2],[
    ['BMD231','Techniques de Vente',3,15],['BMD232','Négociation Commerciale',3,15]]],
  [['BMD24','Comptabilité & Finance',6,2],[
    ['BMD241','Comptabilité Générale II',3,20],['BMD242','Mathématiques Financières',3,10]]],
  [['BMD25','Anglais & Infographie',6,2],[
    ['BMD251','Anglais Commercial',3,15],['BMD252','Infographie Avancée',3,15]]],

  [['BMD31','Stratégie Marketing',6,3],[
    ['BMD311','Étude de Marché',4,20],['BMD312','Segmentation & Positionnement',2,10]]],
  [['BMD32','Marketing Digital Avancé',6,3],[
    ['BMD321','SEO & SEM',4,20],['BMD322','E-commerce & Marketplace',2,10]]],
  [['BMD33','Management & Entrepreneuriat',6,3],[
    ['BMD331','Management des Équipes',3,15],['BMD332','Entrepreneuriat',3,15]]],
  [['BMD34','Droit & Fiscalité',6,3],[
    ['BMD341','Droit des Affaires',3,15],['BMD342','Fiscalité Appliquée',3,15]]],
  [['BMD35','Outils Numériques',6,3],[
    ['BMD351','Création de Contenu Digital',3,15],['BMD352','Outils de Gestion de Projet',3,15]]],

  [['BMD41','Gestion de Marque & Communication Institutionnelle',6,4],[
    ['BMD411','Gestion de Marque (Branding)',4,20],['BMD412','Communication Institutionnelle',2,10]]],
  [['BMD42','Plan Marketing & Business Plan',6,4],[
    ['BMD421','Plan Marketing',4,20],['BMD422','Business Plan',2,10]]],
  [['BMD43','Relations Publiques & Événementiel',6,4],[
    ['BMD431','Relations Publiques',3,15],['BMD432','Organisation Événementielle',3,15]]],
  [['BMD44','Analyse Financière',6,4],[
    ['BMD441','Analyse des États Financiers',3,15],['BMD442','Budget & Contrôle',3,15]]],
  [['BMD45','Projet Professionnel',6,4],[
    ['BMD451','Rapport de Stage',3,0],['BMD452','Soutenance',3,0]]],
],

// ════════════════════════════════════════════════════════════════
// BTS INFORMATIQUE DE GESTION
// ════════════════════════════════════════════════════════════════
'BTS-IG' => [
  [['BIG11','Algorithmique & Programmation',6,1],[
    ['BIG111','Algorithmique & Structures de Données',4,20],['BIG112','Programmation Pascal/C',2,10]]],
  [['BIG12','Bases de Données',6,1],[
    ['BIG121','Modèle Entité-Association',3,15],['BIG122','SQL & SGBD',3,15]]],
  [['BIG13','Réseaux & Systèmes',6,1],[
    ['BIG131','Architecture des Ordinateurs',3,15],['BIG132','Systèmes d\'Exploitation',3,15]]],
  [['BIG14','Comptabilité & Gestion',6,1],[
    ['BIG141','Comptabilité Générale',4,20],['BIG142','Gestion d\'Entreprise',2,10]]],
  [['BIG15','Communication & Bureautique',6,1],[
    ['BIG151','Expression & Communication',3,15],['BIG152','Bureautique Avancée',3,15]]],

  [['BIG21','Programmation Orientée Objet',6,2],[
    ['BIG211','Programmation Java',4,20],['BIG212','UML & Conception OO',2,10]]],
  [['BIG22','Développement Web',6,2],[
    ['BIG221','HTML / CSS / JavaScript',4,20],['BIG222','PHP & MySQL',2,10]]],
  [['BIG23','Réseaux Informatiques',6,2],[
    ['BIG231','Protocoles Réseau (TCP/IP)',3,15],['BIG232','Administration Réseau',3,15]]],
  [['BIG24','Comptabilité & Statistiques',6,2],[
    ['BIG241','Comptabilité Générale II',3,20],['BIG242','Statistiques Appliquées',3,10]]],
  [['BIG25','Anglais & Logiciels de Gestion',6,2],[
    ['BIG251','Anglais Informatique',3,15],['BIG252','Logiciels de Gestion (Sage)',3,15]]],

  [['BIG31','Systèmes d\'Information',6,3],[
    ['BIG311','Analyse & Conception SI',4,20],['BIG312','Merise & Modélisation',2,10]]],
  [['BIG32','Développement d\'Applications de Gestion',6,3],[
    ['BIG321','Applications de Bureau (VBA)',4,20],['BIG322','Applications Web de Gestion',2,10]]],
  [['BIG33','Sécurité Informatique',6,3],[
    ['BIG331','Sécurité des Systèmes',3,15],['BIG332','Cryptographie & Cybersécurité',3,15]]],
  [['BIG34','Gestion de Projet Informatique',6,3],[
    ['BIG341','Méthodes de Gestion de Projet',3,15],['BIG342','MS Project & Outils',3,15]]],
  [['BIG35','Entrepreneuriat & Fiscalité',6,3],[
    ['BIG351','Création d\'Entreprise',3,15],['BIG352','Fiscalité des Entreprises',3,15]]],

  [['BIG41','ERP & Progiciels de Gestion',6,4],[
    ['BIG411','ERP (SAP / Odoo)',4,20],['BIG412','CRM & E-commerce',2,10]]],
  [['BIG42','Mobile & Technologies Émergentes',6,4],[
    ['BIG421','Développement Mobile',4,20],['BIG422','Intelligence Artificielle Appliquée',2,10]]],
  [['BIG43','Audit Informatique',6,4],[
    ['BIG431','Audit des Systèmes d\'Information',3,15],['BIG432','Contrôle Interne Informatique',3,15]]],
  [['BIG44','Comptabilité Analytique',6,4],[
    ['BIG441','Comptabilité Analytique',3,15],['BIG442','Contrôle de Gestion',3,15]]],
  [['BIG45','Projet Professionnel',6,4],[
    ['BIG451','Rapport de Stage',3,0],['BIG452','Soutenance',3,0]]],
],

// ════════════════════════════════════════════════════════════════
// CAP HÔTELLERIE RESTAURATION
// ════════════════════════════════════════════════════════════════
'CAP-HR' => [
  [['CHR11','Techniques Culinaires de Base',6,1],[
    ['CHR111','Cuisine de Base',4,20],['CHR112','Hygiène & Sécurité Alimentaire',2,10]]],
  [['CHR12','Service en Salle',6,1],[
    ['CHR121','Techniques de Service',4,20],['CHR122','Mise en Place & Accueil',2,10]]],
  [['CHR13','Hébergement & Accueil',6,1],[
    ['CHR131','Réception Hôtelière',3,15],['CHR132','Techniques d\'Accueil',3,15]]],
  [['CHR14','Gestion & Communication',6,1],[
    ['CHR141','Gestion de Base',3,15],['CHR142','Expression & Communication',3,15]]],
  [['CHR15','Environnement Professionnel',6,1],[
    ['CHR151','Connaissance du Secteur HCR',3,15],['CHR152','Informatique Appliquée',3,15]]],

  [['CHR21','Pâtisserie & Boulangerie',6,2],[
    ['CHR211','Pâtisserie de Base',4,20],['CHR212','Boulangerie & Viennoiserie',2,10]]],
  [['CHR22','Cuisine Africaine & Internationale',6,2],[
    ['CHR221','Cuisine Africaine',4,20],['CHR222','Cuisine Internationale',2,10]]],
  [['CHR23','Boissons & Sommellerie',6,2],[
    ['CHR231','Connaissance des Boissons',3,15],['CHR232','Bar & Cocktails',3,15]]],
  [['CHR24','Gestion Hôtelière de Base',6,2],[
    ['CHR241','Comptabilité Hôtelière',3,15],['CHR242','Gestion des Achats',3,15]]],
  [['CHR25','Anglais Hôtelier',6,2],[
    ['CHR251','Anglais du Tourisme & Hôtellerie',3,15],['CHR252','Communication Client',3,15]]],

  [['CHR31','Cuisine Gastronomique',6,3],[
    ['CHR311','Techniques Culinaires Avancées',4,20],['CHR312','Présentation & Dressage',2,10]]],
  [['CHR32','Gestion de Restaurant',6,3],[
    ['CHR321','Gestion d\'un Point de Restauration',4,20],['CHR322','Coût & Rentabilité',2,10]]],
  [['CHR33','Événementiel & Banquets',6,3],[
    ['CHR331','Organisation de Banquets',3,15],['CHR332','Traiteur & Événementiel',3,15]]],
  [['CHR34','Marketing Hôtelier',6,3],[
    ['CHR341','Marketing Touristique',3,15],['CHR342','Réseaux Sociaux & E-tourisme',3,15]]],
  [['CHR35','Droit & Réglementation',6,3],[
    ['CHR351','Droit du Travail HCR',3,15],['CHR352','Réglementation Sanitaire',3,15]]],

  [['CHR41','Management d\'Équipe',6,4],[
    ['CHR411','Management & Leadership',4,20],['CHR412','Gestion des Ressources Humaines',2,10]]],
  [['CHR42','Gestion Hôtelière Avancée',6,4],[
    ['CHR421','Contrôle de Gestion Hôtelière',4,20],['CHR422','Yield Management',2,10]]],
  [['CHR43','Diététique & Nutrition',6,4],[
    ['CHR431','Équilibre Alimentaire & Nutrition',3,15],['CHR432','Régimes Spéciaux',3,15]]],
  [['CHR44','Entrepreneuriat',6,4],[
    ['CHR441','Création d\'Entreprise HCR',3,15],['CHR442','Business Plan Hôtelier',3,15]]],
  [['CHR45','Projet Professionnel',6,4],[
    ['CHR451','Rapport de Stage',3,0],['CHR452','Soutenance',3,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE BANQUE FINANCE ASSURANCE
// ════════════════════════════════════════════════════════════════
'LIC-BFA' => [
  [['BFA111','Économie & Comptabilité',6,1],[
    ['BFA1111','Économie Générale',3,15],['BFA1112','Comptabilité Générale',3,20]]],
  [['BFA112','Mathématiques & Statistiques Financières',6,1],[
    ['BFA1121','Mathématiques Financières',4,20],['BFA1122','Statistiques Descriptives',2,10]]],
  [['BFA113','Introduction à la Banque',6,1],[
    ['BFA1131','Systèmes Bancaires',3,15],['BFA1132','Monnaie & Crédit',3,15]]],
  [['BFA114','Droit & Législation',6,1],[
    ['BFA1141','Droit Commercial',3,15],['BFA1142','Législation Bancaire',3,15]]],
  [['BFA115','Communication & Bureautique',6,1],[
    ['BFA1151','Techniques d\'Expression',3,15],['BFA1152','Bureautique',3,15]]],

  [['BFA121','Comptabilité & Finance',6,2],[
    ['BFA1211','Comptabilité Générale II',4,20],['BFA1212','Finance d\'Entreprise',2,10]]],
  [['BFA122','Opérations Bancaires',6,2],[
    ['BFA1221','Opérations de Dépôt & Crédit',4,20],['BFA1222','Moyens de Paiement',2,10]]],
  [['BFA123','Assurance Fondamentale',6,2],[
    ['BFA1231','Principes de l\'Assurance',3,15],['BFA1232','Produits d\'Assurance',3,15]]],
  [['BFA124','Économie Monétaire',6,2],[
    ['BFA1241','Politique Monétaire',3,15],['BFA1242','Marchés des Capitaux',3,15]]],
  [['BFA125','Anglais Professionnel',6,2],[
    ['BFA1251','Business English',3,15],['BFA1252','Communication Financière',3,15]]],

  [['BFA211','Analyse Financière',6,3],[
    ['BFA2111','Analyse des États Financiers',4,20],['BFA2112','Ratios & Diagnostics',2,10]]],
  [['BFA212','Techniques Bancaires Avancées',6,3],[
    ['BFA2121','Financement des Entreprises',4,20],['BFA2122','Crédits Immobiliers',2,10]]],
  [['BFA213','Gestion de Portefeuille',6,3],[
    ['BFA2131','Marchés Financiers',3,15],['BFA2132','Gestion d\'Actifs',3,15]]],
  [['BFA214','Droit Bancaire & Fiscal',6,3],[
    ['BFA2141','Droit Bancaire Approfondi',3,15],['BFA2142','Fiscalité Bancaire',3,15]]],
  [['BFA215','Informatique Bancaire',6,3],[
    ['BFA2151','Logiciels Bancaires',3,15],['BFA2152','SI Bancaire',3,15]]],

  [['BFA221','Comptabilité Bancaire',6,4],[
    ['BFA2211','Comptabilité des Établissements de Crédit',4,20],['BFA2212','Plan Comptable Bancaire',2,10]]],
  [['BFA222','Assurance Avancée',6,4],[
    ['BFA2221','Assurance Vie & Prévoyance',4,20],['BFA2222','Réassurance',2,10]]],
  [['BFA223','Économie Internationale',6,4],[
    ['BFA2231','Finance Internationale',3,15],['BFA2232','Change & Couverture de Risque',3,15]]],
  [['BFA224','Conformité & Contrôle Interne',6,4],[
    ['BFA2241','Conformité Bancaire',3,15],['BFA2242','Lutte Anti-Blanchiment',3,15]]],
  [['BFA225','Statistiques & Actuariat',6,4],[
    ['BFA2251','Statistiques Inférentielles',3,15],['BFA2252','Introduction à l\'Actuariat',3,15]]],

  [['BFA311','Audit Bancaire',6,5],[
    ['BFA3111','Audit Interne Bancaire',4,20],['BFA3112','Contrôle des Risques',2,10]]],
  [['BFA312','Ingénierie Financière',6,5],[
    ['BFA3121','Montages Financiers',4,20],['BFA3122','Capital-Investissement',2,10]]],
  [['BFA313','Marchés des Dérivés',6,5],[
    ['BFA3131','Options & Futures',3,15],['BFA3132','Swaps & Produits Structurés',3,15]]],
  [['BFA314','Droit des Affaires Avancé',6,5],[
    ['BFA3141','Droit des Sociétés',3,15],['BFA3142','Droit des Marchés Financiers',3,15]]],
  [['BFA315','Entrepreneuriat Financier',6,5],[
    ['BFA3151','Création d\'Entreprise Financière',3,15],['BFA3152','Business Plan',3,15]]],

  [['BFA321','Gestion des Risques',6,6],[
    ['BFA3211','Risk Management Bancaire',4,20],['BFA3212','Bâle III & Régulation',2,10]]],
  [['BFA322','Banque Digitale & Fintech',6,6],[
    ['BFA3221','Fintech & Innovation Bancaire',4,20],['BFA3222','Banque Mobile & Paiements',2,10]]],
  [['BFA323','Finance Islamique',6,6],[
    ['BFA3231','Principes de la Finance Islamique',3,15],['BFA3232','Produits Islamiques',3,15]]],
  [['BFA324','Gouvernance & Éthique',6,6],[
    ['BFA3241','Gouvernance d\'Entreprise',3,15],['BFA3242','Éthique Financière & RSE',3,15]]],
  [['BFA325','Mémoire de Fin de Cycle',12,6],[
    ['BFA3251','Méthodologie de Recherche',3,0],['BFA3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE COMMERCE INTERNATIONAL
// ════════════════════════════════════════════════════════════════
'LIC-CI' => [
  [['LCI111','Commerce & Économie Internationale',6,1],[
    ['LCI1111','Introduction au Commerce International',4,20],['LCI1112','Économie Mondiale',2,10]]],
  [['LCI112','Comptabilité & Finance',6,1],[
    ['LCI1121','Comptabilité Générale',4,20],['LCI1122','Introduction à la Finance',2,10]]],
  [['LCI113','Droit du Commerce International',6,1],[
    ['LCI1131','Droit Commercial',3,15],['LCI1132','Droit International des Affaires',3,15]]],
  [['LCI114','Langues & Communication',6,1],[
    ['LCI1141','Anglais Commercial',4,20],['LCI1142','Techniques d\'Expression',2,10]]],
  [['LCI115','Géographie & Relations Internationales',6,1],[
    ['LCI1151','Géopolitique & Relations Internationales',3,15],['LCI1152','Bureautique',3,15]]],

  [['LCI121','Techniques du Commerce Extérieur',6,2],[
    ['LCI1211','Incoterms & Contrats Internationaux',4,20],['LCI1212','Crédit Documentaire',2,10]]],
  [['LCI122','Transport & Logistique Internationale',6,2],[
    ['LCI1221','Transport International',4,20],['LCI1222','Transit & Douane',2,10]]],
  [['LCI123','Marketing International',6,2],[
    ['LCI1231','Marketing Fondamental',3,15],['LCI1232','Étude de Marché',3,15]]],
  [['LCI124','Comptabilité & Fiscalité',6,2],[
    ['LCI1241','Comptabilité Générale II',3,20],['LCI1242','Fiscalité des Entreprises',3,10]]],
  [['LCI125','Anglais & Espagnol des Affaires',6,2],[
    ['LCI1251','Anglais des Affaires',3,15],['LCI1252','Espagnol Commercial',3,15]]],

  [['LCI211','Négociation Commerciale Internationale',6,3],[
    ['LCI2111','Techniques de Négociation',4,20],['LCI2112','Interculturel & Protocole',2,10]]],
  [['LCI212','Finance Internationale',6,3],[
    ['LCI2121','Change & Devises',4,20],['LCI2122','Financement du Commerce',2,10]]],
  [['LCI213','Réglementation Douanière',6,3],[
    ['LCI2131','Procédures Douanières',3,15],['LCI2132','Régimes Douaniers Spéciaux',3,15]]],
  [['LCI214','Gestion & Management',6,3],[
    ['LCI2141','Management des Entreprises',3,15],['LCI2142','Gestion des Ressources Humaines',3,15]]],
  [['LCI215','Informatique de Gestion',6,3],[
    ['LCI2151','Logiciels de Commerce',3,15],['LCI2152','E-commerce International',3,15]]],

  [['LCI221','Stratégie à l\'International',6,4],[
    ['LCI2211','Stratégie d\'Internationalisation',4,20],['LCI2212','Implantation à l\'Étranger',2,10]]],
  [['LCI222','Droit de la CEDEAO & OHADA',6,4],[
    ['LCI2221','Droit OHADA',4,20],['LCI2222','Intégration Économique Africaine',2,10]]],
  [['LCI223','Assurance & Risques à l\'Export',6,4],[
    ['LCI2231','Assurance à l\'Export',3,15],['LCI2232','Gestion des Risques Pays',3,15]]],
  [['LCI224','Comptabilité Analytique',6,4],[
    ['LCI2241','Comptabilité Analytique',3,15],['LCI2242','Contrôle de Gestion',3,15]]],
  [['LCI225','Langue Additionnelle',6,4],[
    ['LCI2251','Anglais des Affaires Avancé',3,15],['LCI2252','Espagnol / Arabe Commercial',3,15]]],

  [['LCI311','Commerce Électronique International',6,5],[
    ['LCI3111','Plateformes E-commerce',4,20],['LCI3112','Logistique du E-commerce',2,10]]],
  [['LCI312','Gestion de la Chaîne Logistique',6,5],[
    ['LCI3121','Supply Chain Internationale',4,20],['LCI3122','Achats Internationaux',2,10]]],
  [['LCI313','Marketing Digital International',6,5],[
    ['LCI3131','Marketing Digital',3,15],['LCI3132','Réseaux Sociaux & Influence',3,15]]],
  [['LCI314','Droit des Sociétés & Contrats',6,5],[
    ['LCI3141','Droit des Sociétés',3,15],['LCI3142','Arbitrage International',3,15]]],
  [['LCI315','Développement Durable & Commerce',6,5],[
    ['LCI3151','RSE & Commerce Équitable',3,15],['LCI3152','Normes Environnementales',3,15]]],

  [['LCI321','Géopolitique des Ressources',6,6],[
    ['LCI3211','Ressources Naturelles & Enjeux Géopolitiques',4,20],['LCI3212','Marchés des Matières Premières',2,10]]],
  [['LCI322','Entrepreneuriat International',6,6],[
    ['LCI3221','Création d\'Entreprise Export',4,20],['LCI3222','Business Plan International',2,10]]],
  [['LCI323','Analyse Financière & Évaluation',6,6],[
    ['LCI3231','Analyse Financière',3,15],['LCI3232','Évaluation d\'Entreprises',3,15]]],
  [['LCI324','Intelligence Économique',6,6],[
    ['LCI3241','Veille Stratégique',3,15],['LCI3242','Protection de l\'Information',3,15]]],
  [['LCI325','Mémoire de Fin de Cycle',12,6],[
    ['LCI3251','Méthodologie de Recherche',3,0],['LCI3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE COMPTABILITÉ GESTION
// ════════════════════════════════════════════════════════════════
'LIC-CG' => [
  [['LCG111','Comptabilité Générale & Économie',6,1],[
    ['LCG1111','Comptabilité Générale I',4,20],['LCG1112','Économie Générale',2,10]]],
  [['LCG112','Mathématiques & Statistiques',6,1],[
    ['LCG1121','Mathématiques Financières',3,15],['LCG1122','Statistiques Descriptives',3,15]]],
  [['LCG113','Droit & Législation',6,1],[
    ['LCG1131','Droit Commercial',3,15],['LCG1132','Droit des Obligations',3,15]]],
  [['LCG114','Gestion d\'Entreprise',6,1],[
    ['LCG1141','Introduction à la Gestion',3,15],['LCG1142','Organisation des Entreprises',3,15]]],
  [['LCG115','Informatique & Communication',6,1],[
    ['LCG1151','Bureautique',3,15],['LCG1152','Techniques d\'Expression',3,15]]],

  [['LCG121','Comptabilité Générale II & Finance',6,2],[
    ['LCG1211','Comptabilité Générale II',4,20],['LCG1212','Introduction à la Finance',2,10]]],
  [['LCG122','Fiscalité de Base',6,2],[
    ['LCG1221','TVA & Impôts Indirects',4,20],['LCG1222','Impôt sur le Revenu',2,10]]],
  [['LCG123','Économie d\'Entreprise',6,2],[
    ['LCG1231','Économie d\'Entreprise',3,15],['LCG1232','Marchés & Concurrence',3,15]]],
  [['LCG124','Droit des Sociétés',6,2],[
    ['LCG1241','Constitution des Sociétés',3,15],['LCG1242','Fonctionnement des Sociétés',3,15]]],
  [['LCG125','Anglais & Logiciels',6,2],[
    ['LCG1251','Anglais des Affaires',3,15],['LCG1252','Sage Comptabilité',3,15]]],

  [['LCG211','Comptabilité Analytique',6,3],[
    ['LCG2111','Comptabilité Analytique d\'Exploitation',4,20],['LCG2112','Méthodes de Coûts',2,10]]],
  [['LCG212','Fiscalité Approfondie',6,3],[
    ['LCG2121','Impôt sur les Sociétés',4,20],['LCG2122','Fiscalité Internationale',2,10]]],
  [['LCG213','Finance d\'Entreprise',6,3],[
    ['LCG2131','Analyse Financière',3,15],['LCG2132','Gestion de Trésorerie',3,15]]],
  [['LCG214','Contrôle de Gestion',6,3],[
    ['LCG2141','Tableaux de Bord',3,15],['LCG2142','Budget & Prévision',3,15]]],
  [['LCG215','Logiciels de Gestion',6,3],[
    ['LCG2151','Sage Paie',3,15],['LCG2152','ERP de Gestion',3,15]]],

  [['LCG221','Comptabilité des Sociétés',6,4],[
    ['LCG2211','Opérations sur Capital',4,20],['LCG2212','Fusion & Acquisition',2,10]]],
  [['LCG222','Audit & Révision Comptable',6,4],[
    ['LCG2221','Démarche d\'Audit',4,20],['LCG2222','Audit des Comptes',2,10]]],
  [['LCG223','Gestion Financière',6,4],[
    ['LCG2231','Financement des Investissements',3,15],['LCG2232','Gestion du Besoin en Fonds de Roulement',3,15]]],
  [['LCG224','Droit du Travail & Social',6,4],[
    ['LCG2241','Droit du Travail',3,15],['LCG2242','Protection Sociale',3,15]]],
  [['LCG225','Contrôle Fiscal',6,4],[
    ['LCG2251','Contentieux Fiscal',3,15],['LCG2252','Optimisation Fiscale',3,15]]],

  [['LCG311','Consolidation des Comptes',6,5],[
    ['LCG3111','Méthodes de Consolidation',4,20],['LCG3112','Normes IFRS',2,10]]],
  [['LCG312','Audit Interne & Contrôle Interne',6,5],[
    ['LCG3121','Audit Interne',4,20],['LCG3122','Contrôle Interne COSO',2,10]]],
  [['LCG313','Évaluation d\'Entreprises',6,5],[
    ['LCG3131','Méthodes d\'Évaluation',3,15],['LCG3132','Ingénierie Financière',3,15]]],
  [['LCG314','Droit Fiscal Approfondi',6,5],[
    ['LCG3141','Contrôle & Vérification Fiscale',3,15],['LCG3142','Procédures Fiscales',3,15]]],
  [['LCG315','Entrepreneuriat',6,5],[
    ['LCG3151','Création d\'Entreprise',3,15],['LCG3152','Business Plan',3,15]]],

  [['LCG321','Reporting Financier',6,6],[
    ['LCG3211','Rapport de Gestion',4,20],['LCG3212','Communication Financière',2,10]]],
  [['LCG322','Gestion des Risques',6,6],[
    ['LCG3221','Identification des Risques',4,20],['LCG3222','Couverture & Assurance',2,10]]],
  [['LCG323','Comptabilité Publique',6,6],[
    ['LCG3231','Budget de l\'État',3,15],['LCG3232','Comptabilité des Collectivités',3,15]]],
  [['LCG324','Gouvernance & Éthique',6,6],[
    ['LCG3241','Gouvernance d\'Entreprise',3,15],['LCG3242','Éthique Comptable & RSE',3,15]]],
  [['LCG325','Mémoire de Fin de Cycle',12,6],[
    ['LCG3251','Méthodologie de Recherche',3,0],['LCG3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE GÉNIE INFORMATIQUE
// ════════════════════════════════════════════════════════════════
'LIC-GI' => [
  [['LGI111','Algorithmique & Mathématiques',6,1],[
    ['LGI1111','Algorithmique & Structures de Données',4,20],['LGI1112','Mathématiques pour l\'Informatique',2,10]]],
  [['LGI112','Architecture des Ordinateurs',6,1],[
    ['LGI1121','Architecture Matérielle',3,15],['LGI1122','Systèmes d\'Exploitation',3,15]]],
  [['LGI113','Programmation de Base',6,1],[
    ['LGI1131','Programmation C',4,20],['LGI1132','Introduction à Python',2,10]]],
  [['LGI114','Réseaux & Télécommunications',6,1],[
    ['LGI1141','Fondements des Réseaux',3,15],['LGI1142','Protocoles TCP/IP',3,15]]],
  [['LGI115','Communication & Anglais',6,1],[
    ['LGI1151','Anglais Informatique',3,15],['LGI1152','Techniques d\'Expression',3,15]]],

  [['LGI121','Programmation Orientée Objet',6,2],[
    ['LGI1211','Java & POO',4,20],['LGI1212','Design Patterns',2,10]]],
  [['LGI122','Bases de Données',6,2],[
    ['LGI1221','Modélisation & SQL',4,20],['LGI1222','SGBD Avancé',2,10]]],
  [['LGI123','Développement Web',6,2],[
    ['LGI1231','HTML / CSS / JavaScript',3,15],['LGI1232','Frameworks Web',3,15]]],
  [['LGI124','Administration Systèmes',6,2],[
    ['LGI1241','Administration Linux',3,15],['LGI1242','Virtualisation',3,15]]],
  [['LGI125','Mathématiques Appliquées',6,2],[
    ['LGI1251','Algèbre Linéaire',3,15],['LGI1252','Probabilités & Statistiques',3,15]]],

  [['LGI211','Génie Logiciel',6,3],[
    ['LGI2111','Analyse & Conception UML',4,20],['LGI2112','Méthodes Agiles',2,10]]],
  [['LGI212','Réseaux Avancés',6,3],[
    ['LGI2121','Administration Réseau',4,20],['LGI2122','Sécurité des Réseaux',2,10]]],
  [['LGI213','Développement Mobile',6,3],[
    ['LGI2131','Développement Android',3,15],['LGI2132','Développement iOS / Flutter',3,15]]],
  [['LGI214','Intelligence Artificielle',6,3],[
    ['LGI2141','Machine Learning',3,15],['LGI2142','Traitement des Données',3,15]]],
  [['LGI215','Gestion de Projet Informatique',6,3],[
    ['LGI2151','Méthodes de Gestion de Projet',3,15],['LGI2152','MS Project & Outils',3,15]]],

  [['LGI221','Sécurité Informatique',6,4],[
    ['LGI2211','Cybersécurité',4,20],['LGI2212','Cryptographie',2,10]]],
  [['LGI222','Cloud Computing',6,4],[
    ['LGI2221','Services Cloud (AWS/Azure)',4,20],['LGI2222','DevOps & CI/CD',2,10]]],
  [['LGI223','Big Data & Analyse',6,4],[
    ['LGI2231','Big Data & Hadoop',3,15],['LGI2232','Visualisation des Données',3,15]]],
  [['LGI224','Entrepreneuriat Tech',6,4],[
    ['LGI2241','Startup & Innovation',3,15],['LGI2242','Propriété Intellectuelle',3,15]]],
  [['LGI225','Bases de Données Avancées',6,4],[
    ['LGI2251','NoSQL',3,15],['LGI2252','Optimisation des Requêtes',3,15]]],

  [['LGI311','Intelligence Artificielle Avancée',6,5],[
    ['LGI3111','Deep Learning',4,20],['LGI3112','NLP & Vision par Ordinateur',2,10]]],
  [['LGI312','Systèmes Distribués',6,5],[
    ['LGI3121','Architecture Microservices',4,20],['LGI3122','API REST & GraphQL',2,10]]],
  [['LGI313','Internet des Objets (IoT)',6,5],[
    ['LGI3131','Systèmes Embarqués',3,15],['LGI3132','Protocoles IoT',3,15]]],
  [['LGI314','Audit & Gouvernance SI',6,5],[
    ['LGI3141','Audit des Systèmes d\'Information',3,15],['LGI3142','COBIT & ISO 27001',3,15]]],
  [['LGI315','Blockchain & Technologies Émergentes',6,5],[
    ['LGI3151','Blockchain & Smart Contracts',3,15],['LGI3152','Réalité Augmentée & VR',3,15]]],

  [['LGI321','Projet de Développement Logiciel',6,6],[
    ['LGI3211','Architecture Logicielle',4,20],['LGI3212','Tests & Qualité Logicielle',2,10]]],
  [['LGI322','Cybersécurité Avancée',6,6],[
    ['LGI3221','Ethical Hacking & Pentest',4,20],['LGI3222','Forensique Numérique',2,10]]],
  [['LGI323','Management SI',6,6],[
    ['LGI3231','Gouvernance SI',3,15],['LGI3232','ITIL & Gestion des Services',3,15]]],
  [['LGI324','Entrepreneuriat & Innovation',6,6],[
    ['LGI3241','Création de Startup Tech',3,15],['LGI3242','Financement de l\'Innovation',3,15]]],
  [['LGI325','Mémoire de Fin de Cycle',12,6],[
    ['LGI3251','Méthodologie de Recherche',3,0],['LGI3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE GESTION DES ENTREPRISES
// ════════════════════════════════════════════════════════════════
'LIC-GE' => [
  [['LGE111','Économie & Gestion',6,1],[
    ['LGE1111','Économie Générale',3,15],['LGE1112','Gestion d\'Entreprise',3,15]]],
  [['LGE112','Comptabilité & Finance',6,1],[
    ['LGE1121','Comptabilité Générale',4,20],['LGE1122','Introduction à la Finance',2,10]]],
  [['LGE113','Droit des Affaires',6,1],[
    ['LGE1131','Droit Commercial',3,15],['LGE1132','Droit des Contrats',3,15]]],
  [['LGE114','Management',6,1],[
    ['LGE1141','Théories du Management',4,20],['LGE1142','Organisation des Entreprises',2,10]]],
  [['LGE115','Communication & Bureautique',6,1],[
    ['LGE1151','Techniques d\'Expression',3,15],['LGE1152','Bureautique',3,15]]],

  [['LGE121','Marketing & Vente',6,2],[
    ['LGE1211','Marketing Fondamental',4,20],['LGE1212','Techniques de Vente',2,10]]],
  [['LGE122','Comptabilité & Fiscalité',6,2],[
    ['LGE1221','Comptabilité Générale II',4,20],['LGE1222','Fiscalité de Base',2,10]]],
  [['LGE123','Économie d\'Entreprise',6,2],[
    ['LGE1231','Économie d\'Entreprise',3,15],['LGE1232','Analyse de l\'Environnement',3,15]]],
  [['LGE124','Gestion des Ressources Humaines',6,2],[
    ['LGE1241','Introduction à la GRH',3,15],['LGE1242','Recrutement & Formation',3,15]]],
  [['LGE125','Anglais des Affaires',6,2],[
    ['LGE1251','Business English',3,15],['LGE1252','Communication Interculturelle',3,15]]],

  [['LGE211','Stratégie d\'Entreprise',6,3],[
    ['LGE2111','Diagnostic Stratégique',4,20],['LGE2112','Stratégies Concurrentielles',2,10]]],
  [['LGE212','Finance d\'Entreprise',6,3],[
    ['LGE2121','Analyse Financière',4,20],['LGE2122','Gestion de Trésorerie',2,10]]],
  [['LGE213','Marketing Opérationnel',6,3],[
    ['LGE2131','Plan Marketing',3,15],['LGE2132','Étude de Marché',3,15]]],
  [['LGE214','Droit Social & du Travail',6,3],[
    ['LGE2141','Droit du Travail',3,15],['LGE2142','Relations Sociales',3,15]]],
  [['LGE215','Comptabilité Analytique',6,3],[
    ['LGE2151','Comptabilité Analytique',3,15],['LGE2152','Contrôle de Gestion',3,15]]],

  [['LGE221','Gestion de Projet',6,4],[
    ['LGE2211','Méthodes de Gestion de Projet',4,20],['LGE2212','Outils & Pilotage',2,10]]],
  [['LGE222','Entrepreneuriat',6,4],[
    ['LGE2221','Création d\'Entreprise',4,20],['LGE2222','Business Plan & Financement',2,10]]],
  [['LGE223','Commerce International',6,4],[
    ['LGE2231','Techniques du Commerce Extérieur',3,15],['LGE2232','Négociation Internationale',3,15]]],
  [['LGE224','Fiscalité des Entreprises',6,4],[
    ['LGE2241','Impôt sur les Sociétés',3,15],['LGE2242','TVA & Fiscalité Locale',3,15]]],
  [['LGE225','Logistique & Supply Chain',6,4],[
    ['LGE2251','Gestion des Stocks',3,15],['LGE2252','Chaîne Logistique',3,15]]],

  [['LGE311','Management Avancé',6,5],[
    ['LGE3111','Leadership & Gouvernance',4,20],['LGE3112','Management du Changement',2,10]]],
  [['LGE312','Finance Avancée',6,5],[
    ['LGE3121','Ingénierie Financière',4,20],['LGE3122','Gestion des Risques Financiers',2,10]]],
  [['LGE313','Marketing Digital',6,5],[
    ['LGE3131','Marketing Digital & E-commerce',3,15],['LGE3132','Community Management',3,15]]],
  [['LGE314','Audit & Contrôle Interne',6,5],[
    ['LGE3141','Audit Interne',3,15],['LGE3142','Contrôle Interne',3,15]]],
  [['LGE315','RSE & Développement Durable',6,5],[
    ['LGE3151','Responsabilité Sociétale des Entreprises',3,15],['LGE3152','Management Environnemental',3,15]]],

  [['LGE321','Intelligence Économique',6,6],[
    ['LGE3211','Veille Stratégique',4,20],['LGE3212','Benchmarking',2,10]]],
  [['LGE322','Innovation & Transformation Digitale',6,6],[
    ['LGE3221','Innovation & Créativité',4,20],['LGE3222','Transformation Digitale',2,10]]],
  [['LGE323','Gouvernance d\'Entreprise',6,6],[
    ['LGE3231','Corporate Governance',3,15],['LGE3232','Éthique des Affaires',3,15]]],
  [['LGE324','Droit des Affaires Avancé',6,6],[
    ['LGE3241','Droit des Sociétés',3,15],['LGE3242','Droit de la Concurrence',3,15]]],
  [['LGE325','Mémoire de Fin de Cycle',12,6],[
    ['LGE3251','Méthodologie de Recherche',3,0],['LGE3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE GESTION DES RESSOURCES HUMAINES
// ════════════════════════════════════════════════════════════════
'LIC-GRH' => [
  [['LRH111','Économie & Gestion',6,1],[
    ['LRH1111','Économie Générale',3,15],['LRH1112','Introduction à la Gestion',3,15]]],
  [['LRH112','Introduction aux RH',6,1],[
    ['LRH1121','Fondements de la GRH',4,20],['LRH1122','Organisation du Travail',2,10]]],
  [['LRH113','Droit du Travail Fondamental',6,1],[
    ['LRH1131','Contrat de Travail',3,15],['LRH1132','Relations Individuelles de Travail',3,15]]],
  [['LRH114','Comptabilité & Finance',6,1],[
    ['LRH1141','Comptabilité Générale',4,20],['LRH1142','Gestion Budgétaire',2,10]]],
  [['LRH115','Communication & Bureautique',6,1],[
    ['LRH1151','Techniques d\'Expression',3,15],['LRH1152','Bureautique',3,15]]],

  [['LRH121','Recrutement & Sélection',6,2],[
    ['LRH1211','Processus de Recrutement',4,20],['LRH1212','Entretien & Évaluation',2,10]]],
  [['LRH122','Formation & Développement',6,2],[
    ['LRH1221','Ingénierie de Formation',4,20],['LRH1222','Plan de Développement des Compétences',2,10]]],
  [['LRH123','Droit Social',6,2],[
    ['LRH1231','Relations Collectives de Travail',3,15],['LRH1232','Conflits du Travail',3,15]]],
  [['LRH124','Gestion Administrative du Personnel',6,2],[
    ['LRH1241','Gestion des Dossiers du Personnel',3,15],['LRH1242','Paie & Rémunération de Base',3,15]]],
  [['LRH125','Anglais & Communication RH',6,2],[
    ['LRH1251','Business English',3,15],['LRH1252','Communication Interne',3,15]]],

  [['LRH211','Gestion de la Paie',6,3],[
    ['LRH2111','Calcul de la Paie',4,20],['LRH2112','Charges Sociales & Fiscales',2,10]]],
  [['LRH212','Gestion des Compétences',6,3],[
    ['LRH2121','GPEC & Cartographie des Métiers',4,20],['LRH2122','Évaluation des Performances',2,10]]],
  [['LRH213','Droit de la Sécurité Sociale',6,3],[
    ['LRH2131','Protection Sociale',3,15],['LRH2132','Retraite & Prévoyance',3,15]]],
  [['LRH214','Management des Équipes',6,3],[
    ['LRH2141','Leadership & Motivation',3,15],['LRH2142','Gestion des Conflits',3,15]]],
  [['LRH215','SIRH & Informatique RH',6,3],[
    ['LRH2151','Systèmes d\'Information RH',3,15],['LRH2152','Logiciels RH (Sage Paie)',3,15]]],

  [['LRH221','Audit Social',6,4],[
    ['LRH2211','Démarche d\'Audit Social',4,20],['LRH2212','Bilan Social',2,10]]],
  [['LRH222','Dialogue Social & Négociation',6,4],[
    ['LRH2221','Négociation Collective',4,20],['LRH2222','Accords d\'Entreprise',2,10]]],
  [['LRH223','Marketing RH',6,4],[
    ['LRH2231','Marque Employeur',3,15],['LRH2232','Attractivité & Fidélisation',3,15]]],
  [['LRH224','Stratégie RH',6,4],[
    ['LRH2241','Stratégie des Ressources Humaines',3,15],['LRH2242','Tableaux de Bord RH',3,15]]],
  [['LRH225','Diversité & Bien-être au Travail',6,4],[
    ['LRH2251','Gestion de la Diversité',3,15],['LRH2252','Qualité de Vie au Travail',3,15]]],

  [['LRH311','Gestion Internationale des RH',6,5],[
    ['LRH3111','GRH Internationale',4,20],['LRH3112','Expatriation & Mobilité',2,10]]],
  [['LRH312','Développement Organisationnel',6,5],[
    ['LRH3121','Conduite du Changement',4,20],['LRH3122','Culture Organisationnelle',2,10]]],
  [['LRH313','RSE & Éthique RH',6,5],[
    ['LRH3131','Responsabilité Sociale de l\'Employeur',3,15],['LRH3132','Éthique au Travail',3,15]]],
  [['LRH314','Droit Avancé du Travail',6,5],[
    ['LRH3141','Licenciement & Rupture de Contrat',3,15],['LRH3142','Inspection du Travail',3,15]]],
  [['LRH315','Entrepreneuriat RH',6,5],[
    ['LRH3151','Cabinet de Conseil RH',3,15],['LRH3152','Business Plan RH',3,15]]],

  [['LRH321','Innovation RH & Digital RH',6,6],[
    ['LRH3211','Digital RH & IA au Service des RH',4,20],['LRH3212','People Analytics',2,10]]],
  [['LRH322','Gestion des Talents',6,6],[
    ['LRH3221','Talent Management',4,20],['LRH3222','Succession Planning',2,10]]],
  [['LRH323','Droit Social Avancé',6,6],[
    ['LRH3231','Droit Disciplinaire',3,15],['LRH3232','Jurisprudence Sociale',3,15]]],
  [['LRH324','Management Interculturel',6,6],[
    ['LRH3241','Management Interculturel',3,15],['LRH3242','Négociation Internationale',3,15]]],
  [['LRH325','Mémoire de Fin de Cycle',12,6],[
    ['LRH3251','Méthodologie de Recherche',3,0],['LRH3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE HÔTELLERIE TOURISME
// ════════════════════════════════════════════════════════════════
'LIC-HT' => [
  [['LHT111','Tourisme & Hôtellerie Fondamentaux',6,1],[
    ['LHT1111','Introduction au Tourisme',3,15],['LHT1112','Industrie Hôtelière',3,15]]],
  [['LHT112','Techniques d\'Hébergement',6,1],[
    ['LHT1121','Réception & Front Office',4,20],['LHT1122','Gouvernance & Housekeeping',2,10]]],
  [['LHT113','Géographie Touristique',6,1],[
    ['LHT1131','Géographie du Tourisme Mondial',3,15],['LHT1132','Destinations Africaines',3,15]]],
  [['LHT114','Comptabilité & Gestion Hôtelière',6,1],[
    ['LHT1141','Comptabilité Hôtelière',4,20],['LHT1142','Gestion des Coûts',2,10]]],
  [['LHT115','Langues & Communication',6,1],[
    ['LHT1151','Anglais du Tourisme',4,20],['LHT1152','Techniques d\'Expression',2,10]]],

  [['LHT121','Restauration & Service en Salle',6,2],[
    ['LHT1211','Techniques de Service',4,20],['LHT1212','Restauration & Banquets',2,10]]],
  [['LHT122','Marketing Touristique',6,2],[
    ['LHT1221','Marketing des Services Touristiques',4,20],['LHT1222','Promotion de Destinations',2,10]]],
  [['LHT123','Agences de Voyages',6,2],[
    ['LHT1231','Organisation de Voyages',3,15],['LHT1232','Tour-Operating',3,15]]],
  [['LHT124','Droit du Tourisme',6,2],[
    ['LHT1241','Droit Hôtelier',3,15],['LHT1242','Réglementation Touristique',3,15]]],
  [['LHT125','Informatique Hôtelière',6,2],[
    ['LHT1251','Logiciels PMS (Property Management)',3,15],['LHT1252','Réservation en Ligne',3,15]]],

  [['LHT211','Revenue Management',6,3],[
    ['LHT2111','Yield Management',4,20],['LHT2112','Stratégie Tarifaire',2,10]]],
  [['LHT212','Événementiel & MICE',6,3],[
    ['LHT2121','Organisation de Conférences',4,20],['LHT2122','Gestion d\'Événements',2,10]]],
  [['LHT213','Développement Durable & Écotourisme',6,3],[
    ['LHT2131','Tourisme Durable',3,15],['LHT2132','Certification Éco-responsable',3,15]]],
  [['LHT214','Gestion des Ressources Humaines Hôtelières',6,3],[
    ['LHT2141','GRH en Hôtellerie',3,15],['LHT2142','Formation du Personnel',3,15]]],
  [['LHT215','Analyse Financière Hôtelière',6,3],[
    ['LHT2151','Analyse du Compte de Résultat',3,15],['LHT2152','Ratios Hôteliers',3,15]]],

  [['LHT221','Stratégie Hôtelière',6,4],[
    ['LHT2211','Stratégie de Développement Hôtelier',4,20],['LHT2212','Franchises & Chaînes Hôtelières',2,10]]],
  [['LHT222','E-tourisme & OTAs',6,4],[
    ['LHT2221','Distribution en Ligne (OTA)',4,20],['LHT2222','Réseaux Sociaux & Réputation',2,10]]],
  [['LHT223','Gastronomie & Œnologie',6,4],[
    ['LHT2231','Gastronomie Africaine & Internationale',3,15],['LHT2232','Vins & Accords Mets-Vins',3,15]]],
  [['LHT224','Management & Leadership',6,4],[
    ['LHT2241','Management d\'Équipes Hôtelières',3,15],['LHT2242','Leadership & Motivation',3,15]]],
  [['LHT225','Fiscalité & Assurance Hôtelière',6,4],[
    ['LHT2251','Fiscalité du Secteur HCR',3,15],['LHT2252','Assurance & Risques Hôteliers',3,15]]],

  [['LHT311','Gestion d\'Hôtel Avancée',6,5],[
    ['LHT3111','Direction Hôtelière',4,20],['LHT3112','Audit Hôtelier',2,10]]],
  [['LHT312','Tourisme de Santé & Bien-être',6,5],[
    ['LHT3121','Spa & Wellness Management',4,20],['LHT3122','Thalassothérapie',2,10]]],
  [['LHT313','Finance Hôtelière Avancée',6,5],[
    ['LHT3131','Investissement Hôtelier',3,15],['LHT3132','Montages Financiers',3,15]]],
  [['LHT314','Droit International du Tourisme',6,5],[
    ['LHT3141','Conventions Internationales du Tourisme',3,15],['LHT3142','Droit des Voyageurs',3,15]]],
  [['LHT315','Entrepreneuriat Hôtelier',6,5],[
    ['LHT3151','Création d\'Entreprise HCR',3,15],['LHT3152','Business Plan Hôtelier',3,15]]],

  [['LHT321','Innovation dans l\'Hôtellerie',6,6],[
    ['LHT3211','Hôtellerie Connectée & Smart Hotel',4,20],['LHT3212','Intelligence Artificielle en Tourisme',2,10]]],
  [['LHT322','Tourisme d\'Affaires',6,6],[
    ['LHT3221','Séminaires & Voyages d\'Incentive',4,20],['LHT3222','Gestion des Voyages Corporate',2,10]]],
  [['LHT323','Patrimoine & Culture',6,6],[
    ['LHT3231','Tourisme Patrimonial & Culturel',3,15],['LHT3232','Médiation Culturelle',3,15]]],
  [['LHT324','Gouvernance & Qualité',6,6],[
    ['LHT3241','Normes Qualité ISO 9001',3,15],['LHT3242','Certification Hôtelière',3,15]]],
  [['LHT325','Mémoire de Fin de Cycle',12,6],[
    ['LHT3251','Méthodologie de Recherche',3,0],['LHT3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE INFORMATIQUE DE GESTION
// ════════════════════════════════════════════════════════════════
'LIC-IG' => [
  [['LIG111','Informatique & Algorithmique',6,1],[
    ['LIG1111','Algorithmique & Programmation',4,20],['LIG1112','Introduction aux Systèmes',2,10]]],
  [['LIG112','Comptabilité & Gestion',6,1],[
    ['LIG1121','Comptabilité Générale',4,20],['LIG1122','Gestion d\'Entreprise',2,10]]],
  [['LIG113','Bases de Données',6,1],[
    ['LIG1131','Modélisation des Données',3,15],['LIG1132','SQL de Base',3,15]]],
  [['LIG114','Réseaux & Systèmes',6,1],[
    ['LIG1141','Architecture Réseau',3,15],['LIG1142','Systèmes d\'Exploitation',3,15]]],
  [['LIG115','Communication & Bureautique',6,1],[
    ['LIG1151','Bureautique Avancée',3,15],['LIG1152','Techniques d\'Expression',3,15]]],

  [['LIG121','Programmation de Gestion',6,2],[
    ['LIG1211','Développement d\'Applications de Gestion',4,20],['LIG1212','Programmation VBA',2,10]]],
  [['LIG122','Bases de Données Avancées',6,2],[
    ['LIG1221','SGBD & SQL Avancé',4,20],['LIG1222','Procédures Stockées',2,10]]],
  [['LIG123','Comptabilité & Fiscalité',6,2],[
    ['LIG1231','Comptabilité Générale II',3,15],['LIG1232','Fiscalité des Entreprises',3,15]]],
  [['LIG124','Développement Web',6,2],[
    ['LIG1241','HTML/CSS/JavaScript',3,15],['LIG1242','PHP & Bases de Données',3,15]]],
  [['LIG125','Anglais & Communication',6,2],[
    ['LIG1251','Anglais Informatique',3,15],['LIG1252','Rédaction Professionnelle',3,15]]],

  [['LIG211','Systèmes d\'Information',6,3],[
    ['LIG2111','Analyse & Conception SI',4,20],['LIG2112','Merise & UML',2,10]]],
  [['LIG212','ERP & Progiciels',6,3],[
    ['LIG2121','ERP (Sage / Odoo)',4,20],['LIG2122','CRM & Gestion Commerciale',2,10]]],
  [['LIG213','Comptabilité Analytique',6,3],[
    ['LIG2131','Comptabilité Analytique',3,15],['LIG2132','Contrôle de Gestion',3,15]]],
  [['LIG214','Réseaux Avancés',6,3],[
    ['LIG2141','Administration Réseau',3,15],['LIG2142','Sécurité des Systèmes',3,15]]],
  [['LIG215','Gestion de Projet Informatique',6,3],[
    ['LIG2151','Méthodes de Projet',3,15],['LIG2152','Outils de Pilotage',3,15]]],

  [['LIG221','Audit Informatique',6,4],[
    ['LIG2211','Audit des SI',4,20],['LIG2212','Contrôle Interne Informatique',2,10]]],
  [['LIG222','E-commerce & Business Digital',6,4],[
    ['LIG2221','Plateformes E-commerce',4,20],['LIG2222','Marketing Digital',2,10]]],
  [['LIG223','Sécurité Informatique',6,4],[
    ['LIG2231','Cybersécurité',3,15],['LIG2232','Protection des Données',3,15]]],
  [['LIG224','Finance & Analyse',6,4],[
    ['LIG2241','Analyse Financière',3,15],['LIG2242','Tableaux de Bord',3,15]]],
  [['LIG225','Entrepreneuriat Tech',6,4],[
    ['LIG2251','Startup & Numérique',3,15],['LIG2252','Business Plan Digital',3,15]]],

  [['LIG311','Big Data & Décisionnel',6,5],[
    ['LIG3111','Business Intelligence',4,20],['LIG3112','Data Warehouse',2,10]]],
  [['LIG312','Cloud & Services Numériques',6,5],[
    ['LIG3121','Cloud Computing',4,20],['LIG3122','SaaS & Services Managés',2,10]]],
  [['LIG313','Mobile & Applications Avancées',6,5],[
    ['LIG3131','Développement Mobile',3,15],['LIG3132','Applications Cross-Platform',3,15]]],
  [['LIG314','Gouvernance SI',6,5],[
    ['LIG3141','COBIT & ITIL',3,15],['LIG3142','ISO 27001 & Certification',3,15]]],
  [['LIG315','Intelligence Artificielle Appliquée',6,5],[
    ['LIG3151','IA & Machine Learning pour la Gestion',3,15],['LIG3152','RPA & Automatisation',3,15]]],

  [['LIG321','Transformation Digitale des Entreprises',6,6],[
    ['LIG3211','Stratégie de Transformation Digitale',4,20],['LIG3212','Change Management',2,10]]],
  [['LIG322','Innovation & Veille Technologique',6,6],[
    ['LIG3221','Veille Technologique',4,20],['LIG3222','Innovation & Créativité',2,10]]],
  [['LIG323','Droit du Numérique',6,6],[
    ['LIG3231','Droit Informatique & RGPD',3,15],['LIG3232','Propriété Intellectuelle',3,15]]],
  [['LIG324','Comptabilité des Groupes',6,6],[
    ['LIG3241','Consolidation des Comptes',3,15],['LIG3242','Normes IFRS',3,15]]],
  [['LIG325','Mémoire de Fin de Cycle',12,6],[
    ['LIG3251','Méthodologie de Recherche',3,0],['LIG3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// LICENCE TRANSPORT LOGISTIQUE
// ════════════════════════════════════════════════════════════════
'LIC-TL' => [
  [['LTL111','Fondements Transport & Logistique',6,1],[
    ['LTL1111','Introduction au Transport',4,20],['LTL1112','Logistique Fondamentale',2,10]]],
  [['LTL112','Géographie & Économie',6,1],[
    ['LTL1121','Géographie des Transports',3,15],['LTL1122','Économie Générale',3,15]]],
  [['LTL113','Droit des Transports',6,1],[
    ['LTL1131','Droit Commercial',3,15],['LTL1132','Réglementation des Transports',3,15]]],
  [['LTL114','Comptabilité & Gestion',6,1],[
    ['LTL1141','Comptabilité Générale',4,20],['LTL1142','Gestion d\'Entreprise',2,10]]],
  [['LTL115','Communication & Bureautique',6,1],[
    ['LTL1151','Techniques d\'Expression',3,15],['LTL1152','Bureautique',3,15]]],

  [['LTL121','Transport Maritime',6,2],[
    ['LTL1211','Transport Maritime Fondamental',4,20],['LTL1212','Affrètement Maritime',2,10]]],
  [['LTL122','Transit & Procédures Douanières',6,2],[
    ['LTL1221','Procédures Douanières',4,20],['LTL1222','Régimes Douaniers',2,10]]],
  [['LTL123','Commerce International',6,2],[
    ['LTL1231','Techniques du Commerce Extérieur',3,15],['LTL1232','Incoterms & Crédit Documentaire',3,15]]],
  [['LTL124','Comptabilité & Finance',6,2],[
    ['LTL1241','Comptabilité Générale II',3,20],['LTL1242','Mathématiques Financières',3,10]]],
  [['LTL125','Anglais Professionnel',6,2],[
    ['LTL1251','Anglais des Transports',3,15],['LTL1252','Communication Internationale',3,15]]],

  [['LTL211','Gestion des Stocks & Entreposage',6,3],[
    ['LTL2111','Gestion des Stocks',4,20],['LTL2112','Gestion des Entrepôts',2,10]]],
  [['LTL212','Transport Aérien & Multimodal',6,3],[
    ['LTL2121','Transport Aérien',4,20],['LTL2122','Transport Multimodal',2,10]]],
  [['LTL213','Supply Chain Management',6,3],[
    ['LTL2131','Chaîne Logistique Globale',3,15],['LTL2132','Optimisation des Flux',3,15]]],
  [['LTL214','Fiscalité & Assurance',6,3],[
    ['LTL2141','Fiscalité des Transports',3,15],['LTL2142','Assurance Transport',3,15]]],
  [['LTL215','Logiciels Logistiques',6,3],[
    ['LTL2151','TMS & WMS',3,15],['LTL2152','ERP Logistique',3,15]]],

  [['LTL221','Logistique Portuaire',6,4],[
    ['LTL2211','Gestion Portuaire',4,20],['LTL2212','Manutention & Conteneurisation',2,10]]],
  [['LTL222','Achats & Approvisionnement',6,4],[
    ['LTL2221','Gestion des Achats',4,20],['LTL2222','Sélection des Fournisseurs',2,10]]],
  [['LTL223','Gestion de Projet Logistique',6,4],[
    ['LTL2231','Planification de Projets',3,15],['LTL2232','Suivi & Contrôle',3,15]]],
  [['LTL224','Comptabilité Analytique',6,4],[
    ['LTL2241','Comptabilité Analytique',3,15],['LTL2242','Contrôle de Gestion',3,15]]],
  [['LTL225','Management des Équipes',6,4],[
    ['LTL2251','Management',3,15],['LTL2252','Gestion des Ressources Humaines',3,15]]],

  [['LTL311','Logistique Internationale Avancée',6,5],[
    ['LTL3111','Stratégies Logistiques Internationales',4,20],['LTL3112','Corridors de Transport',2,10]]],
  [['LTL312','Lean Logistics',6,5],[
    ['LTL3121','Lean Management',4,20],['LTL3122','Méthodes d\'Amélioration Continue',2,10]]],
  [['LTL313','Transport Durable',6,5],[
    ['LTL3131','Logistique Verte',3,15],['LTL3132','Mobilité Durable',3,15]]],
  [['LTL314','Droit International des Transports',6,5],[
    ['LTL3141','Conventions Internationales',3,15],['LTL3142','Arbitrage & Contentieux',3,15]]],
  [['LTL315','Entrepreneuriat Logistique',6,5],[
    ['LTL3151','Création d\'Entreprise Transport',3,15],['LTL3152','Business Plan',3,15]]],

  [['LTL321','Digitalisation de la Logistique',6,6],[
    ['LTL3211','Logistique 4.0 & IoT',4,20],['LTL3212','Intelligence Artificielle en Logistique',2,10]]],
  [['LTL322','Gestion des Risques Logistiques',6,6],[
    ['LTL3221','Risk Management',4,20],['LTL3222','Plan de Continuité',2,10]]],
  [['LTL323','Finance & Investissement Logistique',6,6],[
    ['LTL3231','Analyse Financière',3,15],['LTL3232','Financement d\'Infrastructures',3,15]]],
  [['LTL324','Gouvernance & RSE',6,6],[
    ['LTL3241','Gouvernance des Chaînes d\'Approvisionnement',3,15],['LTL3242','RSE & Commerce Équitable',3,15]]],
  [['LTL325','Mémoire de Fin de Cycle',12,6],[
    ['LTL3251','Méthodologie de Recherche',3,0],['LTL3252','Soutenance du Mémoire',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// MASTER AUDIT ET CONTRÔLE DE GESTION
// ════════════════════════════════════════════════════════════════
'MST-ACG' => [
  [['MAC111','Audit Interne Avancé',6,1],[
    ['MAC1111','Démarche et Outils d\'Audit Interne',4,20],['MAC1112','Audit Opérationnel',2,10]]],
  [['MAC112','Contrôle de Gestion Avancé',6,1],[
    ['MAC1121','Tableaux de Bord Stratégiques (BSC)',4,20],['MAC1122','Reporting & Pilotage',2,10]]],
  [['MAC113','Normes Comptables IFRS',6,1],[
    ['MAC1131','Normes IFRS & IAS',3,15],['MAC1132','Divergences SYSCOHADA/IFRS',3,15]]],
  [['MAC114','Droit des Affaires Avancé',6,1],[
    ['MAC1141','Droit des Sociétés Avancé',3,15],['MAC1142','Droit Fiscal Approfondi',3,15]]],
  [['MAC115','Recherche & Méthodologie',6,1],[
    ['MAC1151','Méthodologie de Recherche',3,15],['MAC1152','Techniques d\'Enquête',3,15]]],

  [['MAC121','Audit Externe & Commissariat aux Comptes',6,2],[
    ['MAC1211','Audit Légal des Comptes',4,20],['MAC1212','Rapport du Commissaire aux Comptes',2,10]]],
  [['MAC122','Contrôle Interne & Risk Management',6,2],[
    ['MAC1221','COSO & Référentiels',4,20],['MAC1222','Gestion des Risques Opérationnels',2,10]]],
  [['MAC123','Analyse Financière Avancée',6,2],[
    ['MAC1231','Diagnostic Financier',3,15],['MAC1232','Évaluation d\'Entreprises',3,15]]],
  [['MAC124','Systèmes d\'Information de Gestion',6,2],[
    ['MAC1241','ERP & Contrôle de Gestion',3,15],['MAC1242','Audit Informatique',3,15]]],
  [['MAC125','Management & Leadership',6,2],[
    ['MAC1251','Management des Organisations',3,15],['MAC1252','Leadership & Gouvernance',3,15]]],

  [['MAC211','Audit Fiscal',6,3],[
    ['MAC2111','Vérification Fiscale',4,20],['MAC2112','Optimisation & Planification Fiscale',2,10]]],
  [['MAC212','Consolidation des Comptes',6,3],[
    ['MAC2121','Méthodes de Consolidation',4,20],['MAC2122','Comptes de Groupe',2,10]]],
  [['MAC213','Ingénierie Financière',6,3],[
    ['MAC2131','Montages Financiers',3,15],['MAC2132','Restructuration d\'Entreprises',3,15]]],
  [['MAC214','Audit Social & RH',6,3],[
    ['MAC2141','Audit Social',3,15],['MAC2142','Bilan Social',3,15]]],
  [['MAC215','Gouvernance d\'Entreprise',6,3],[
    ['MAC2151','Corporate Governance',3,15],['MAC2152','Éthique & RSE',3,15]]],

  [['MAC221','Audit de Performance',6,4],[
    ['MAC2211','Audit de la Performance Publique & Privée',4,20],['MAC2212','Benchmarking',2,10]]],
  [['MAC222','Contrôle de Gestion Sectoriel',6,4],[
    ['MAC2221','Contrôle de Gestion Bancaire',3,15],['MAC2222','Contrôle de Gestion des Services Publics',3,15]]],
  [['MAC223','Audit Qualité & ISO',6,4],[
    ['MAC2231','Normes ISO 9001 & 14001',3,15],['MAC2232','Audit de Certification',3,15]]],
  [['MAC224','Intelligence Économique',6,4],[
    ['MAC2241','Veille Stratégique',3,15],['MAC2242','Protection de l\'Information',3,15]]],
  [['MAC225','Mémoire de Fin de Cycle',12,4],[
    ['MAC2251','Rédaction du Mémoire',3,0],['MAC2252','Soutenance',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// MASTER COMPTABILITÉ ET FINANCE
// ════════════════════════════════════════════════════════════════
'MST-CF' => [
  [['MCF111','Finance d\'Entreprise Avancée',6,1],[
    ['MCF1111','Gestion Financière Stratégique',4,20],['MCF1112','Politique Financière',2,10]]],
  [['MCF112','Marchés Financiers',6,1],[
    ['MCF1121','Marchés des Capitaux',4,20],['MCF1122','Gestion de Portefeuille',2,10]]],
  [['MCF113','Comptabilité Avancée',6,1],[
    ['MCF1131','Comptabilité des Groupes',3,15],['MCF1132','Comptes Consolidés',3,15]]],
  [['MCF114','Normes IFRS & SYSCOHADA',6,1],[
    ['MCF1141','Normes IFRS Fondamentales',3,15],['MCF1142','Transition SYSCOHADA/IFRS',3,15]]],
  [['MCF115','Droit Fiscal Approfondi',6,1],[
    ['MCF1151','Fiscalité des Sociétés',3,15],['MCF1152','Fiscalité Internationale',3,15]]],

  [['MCF121','Analyse & Évaluation Financière',6,2],[
    ['MCF1211','Diagnostic Financier',4,20],['MCF1212','Valorisation d\'Entreprises',2,10]]],
  [['MCF122','Ingénierie Financière',6,2],[
    ['MCF1221','Fusion-Acquisition',4,20],['MCF1222','LBO & Capital-Investissement',2,10]]],
  [['MCF123','Produits Dérivés',6,2],[
    ['MCF1231','Options, Futures & Swaps',3,15],['MCF1232','Couverture des Risques',3,15]]],
  [['MCF124','Gestion des Risques',6,2],[
    ['MCF1241','Risk Management',3,15],['MCF1242','Bâle III & Régulation',3,15]]],
  [['MCF125','Audit & Contrôle',6,2],[
    ['MCF1251','Audit des États Financiers',3,15],['MCF1252','Contrôle Interne',3,15]]],

  [['MCF211','Finance Islamique',6,3],[
    ['MCF2111','Principes de la Finance Islamique',4,20],['MCF2112','Produits Islamiques',2,10]]],
  [['MCF212','Comptabilité Publique',6,3],[
    ['MCF2121','Budget de l\'État',4,20],['MCF2122','Comptabilité des Établissements Publics',2,10]]],
  [['MCF213','Finance Internationale',6,3],[
    ['MCF2131','Change & Taux d\'Intérêt',3,15],['MCF2132','Finance des Multinationales',3,15]]],
  [['MCF214','Mathématiques Financières Avancées',6,3],[
    ['MCF2141','Calcul Stochastique',3,15],['MCF2142','Modèles d\'Évaluation',3,15]]],
  [['MCF215','Gouvernance & Éthique',6,3],[
    ['MCF2151','Gouvernance d\'Entreprise',3,15],['MCF2152','RSE & Finance Responsable',3,15]]],

  [['MCF221','Fintech & Innovation Financière',6,4],[
    ['MCF2211','Banque Digitale & Fintech',4,20],['MCF2212','Blockchain & Crypto-Actifs',2,10]]],
  [['MCF222','Gestion Actif-Passif',6,4],[
    ['MCF2221','ALM (Asset Liability Management)',4,20],['MCF2222','Gestion Bilancielle',2,10]]],
  [['MCF223','Planification Fiscale',6,4],[
    ['MCF2231','Optimisation Fiscale',3,15],['MCF2232','Contentieux Fiscal',3,15]]],
  [['MCF224','Reporting & Communication Financière',6,4],[
    ['MCF2241','Rapport de Gestion & Rapport Annuel',3,15],['MCF2242','Communication aux Investisseurs',3,15]]],
  [['MCF225','Mémoire de Fin de Cycle',12,4],[
    ['MCF2251','Rédaction du Mémoire',3,0],['MCF2252','Soutenance',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// MASTER GESTION DE PROJET
// ════════════════════════════════════════════════════════════════
'MST-GP' => [
  [['MGP111','Fondements du Management de Projet',6,1],[
    ['MGP1111','Référentiels PMI/PMBOK',4,20],['MGP1112','Cycle de Vie du Projet',2,10]]],
  [['MGP112','Planification & Ordonnancement',6,1],[
    ['MGP1121','Planification & Diagramme de Gantt',4,20],['MGP1122','Méthode du Chemin Critique',2,10]]],
  [['MGP113','Gestion des Risques de Projet',6,1],[
    ['MGP1131','Identification & Analyse des Risques',3,15],['MGP1132','Plan de Réponse aux Risques',3,15]]],
  [['MGP114','Finance de Projet',6,1],[
    ['MGP1141','Budget & Coûts du Projet',4,20],['MGP1142','Analyse de la Valeur Acquise',2,10]]],
  [['MGP115','Outils de Gestion de Projet',6,1],[
    ['MGP1151','MS Project & Primavera',3,15],['MGP1152','Outils Agiles (Jira, Trello)',3,15]]],

  [['MGP121','Méthodes Agiles',6,2],[
    ['MGP1211','Scrum & Kanban',4,20],['MGP1212','SAFe & Agile à l\'Échelle',2,10]]],
  [['MGP122','Management des Parties Prenantes',6,2],[
    ['MGP1221','Identification & Analyse des Parties Prenantes',4,20],['MGP1222','Communication du Projet',2,10]]],
  [['MGP123','Droit des Marchés Publics',6,2],[
    ['MGP1231','Code des Marchés Publics',3,15],['MGP1232','Contrats & Appels d\'Offres',3,15]]],
  [['MGP124','Leadership & Management d\'Équipes',6,2],[
    ['MGP1241','Leadership de Projet',3,15],['MGP1242','Gestion des Conflits',3,15]]],
  [['MGP125','Qualité de Projet',6,2],[
    ['MGP1251','Management de la Qualité',3,15],['MGP1252','Normes ISO 21500',3,15]]],

  [['MGP211','Gestion de Programme & Portefeuille',6,3],[
    ['MGP2111','Management de Portefeuille de Projets',4,20],['MGP2112','Bureau de Projets (PMO)',2,10]]],
  [['MGP212','Projets d\'Infrastructure & BTP',6,3],[
    ['MGP2121','Gestion de Projets de Construction',4,20],['MGP2122','Gestion des Contrats FIDIC',2,10]]],
  [['MGP213','Projets Informatiques',6,3],[
    ['MGP2131','Gestion de Projets SI',3,15],['MGP2132','Transformation Digitale',3,15]]],
  [['MGP214','Entrepreneuriat & Innovation',6,3],[
    ['MGP2141','Gestion de Projets Innovants',3,15],['MGP2142','Financement de Projets',3,15]]],
  [['MGP215','Recherche & Méthodologie',6,3],[
    ['MGP2151','Méthodes de Recherche Appliquée',3,15],['MGP2152','Rédaction Scientifique',3,15]]],

  [['MGP221','Projets Sociaux & de Développement',6,4],[
    ['MGP2211','Gestion de Projets de Développement',4,20],['MGP2212','Évaluation d\'Impact',2,10]]],
  [['MGP222','Gestion des Approvisionnements',6,4],[
    ['MGP2221','Achats & Contrats de Projet',4,20],['MGP2222','Négociation avec les Fournisseurs',2,10]]],
  [['MGP223','Gestion du Changement',6,4],[
    ['MGP2231','Conduite du Changement Organisationnel',3,15],['MGP2232','Communication du Changement',3,15]]],
  [['MGP224','Durabilité & RSE dans les Projets',6,4],[
    ['MGP2241','Projets Durables',3,15],['MGP2242','Empreinte Carbone & Bilan GES',3,15]]],
  [['MGP225','Mémoire de Fin de Cycle',12,4],[
    ['MGP2251','Rédaction du Mémoire',3,0],['MGP2252','Soutenance',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// MASTER GESTION DES RESSOURCES HUMAINES
// ════════════════════════════════════════════════════════════════
'MST-GRH' => [
  [['MRH111','Stratégie & Politique RH',6,1],[
    ['MRH1111','Stratégie des Ressources Humaines',4,20],['MRH1112','Politique de Rémunération',2,10]]],
  [['MRH112','GPEC & Gestion des Talents',6,1],[
    ['MRH1121','GPEC Avancée',4,20],['MRH1122','Talent Management & Succession Planning',2,10]]],
  [['MRH113','Droit Social Approfondi',6,1],[
    ['MRH1131','Droit du Travail Avancé',3,15],['MRH1132','Jurisprudence Sociale',3,15]]],
  [['MRH114','Audit Social & Reporting',6,1],[
    ['MRH1141','Audit Social',4,20],['MRH1142','Bilan Social & Reporting RH',2,10]]],
  [['MRH115','Méthodes de Recherche',6,1],[
    ['MRH1151','Méthodologie de Recherche',3,15],['MRH1152','Statistiques pour les RH',3,15]]],

  [['MRH121','Dialogue Social & Négociation',6,2],[
    ['MRH1211','Négociation Collective',4,20],['MRH1212','Relations avec les IRP',2,10]]],
  [['MRH122','Digital RH & SIRH Avancé',6,2],[
    ['MRH1221','SIRH & People Analytics',4,20],['MRH1222','IA & Automatisation des RH',2,10]]],
  [['MRH123','Développement Organisationnel',6,2],[
    ['MRH1231','Conduite du Changement',3,15],['MRH1232','Culture & Engagement',3,15]]],
  [['MRH124','Finance & Contrôle de Gestion RH',6,2],[
    ['MRH1241','Contrôle de Gestion Sociale',3,15],['MRH1242','Masse Salariale & Budget RH',3,15]]],
  [['MRH125','Leadership & Coaching',6,2],[
    ['MRH1251','Leadership Avancé',3,15],['MRH1252','Coaching & Mentoring',3,15]]],

  [['MRH211','GRH Internationale',6,3],[
    ['MRH2111','Management des Expatriés',4,20],['MRH2112','GRH dans les Multinationales',2,10]]],
  [['MRH212','Bien-être & QVT',6,3],[
    ['MRH2121','Qualité de Vie au Travail',4,20],['MRH2122','Prévention des Risques Psychosociaux',2,10]]],
  [['MRH213','RSE & Diversité',6,3],[
    ['MRH2131','Diversité & Inclusion',3,15],['MRH2132','RSE & Rapport Social',3,15]]],
  [['MRH214','Droit de la Sécurité Sociale Avancé',6,3],[
    ['MRH2141','Protection Sociale Approfondie',3,15],['MRH2142','Retraite & Épargne Salariale',3,15]]],
  [['MRH215','Entrepreneuriat RH',6,3],[
    ['MRH2151','Cabinet de Conseil en RH',3,15],['MRH2152','Business Plan de Cabinet RH',3,15]]],

  [['MRH221','Innovation RH',6,4],[
    ['MRH2211','Innovation en Management RH',4,20],['MRH2212','Nouveaux Modes de Travail',2,10]]],
  [['MRH222','Gouvernance & Éthique RH',6,4],[
    ['MRH2221','Gouvernance RH',4,20],['MRH2222','Éthique au Travail',2,10]]],
  [['MRH223','Management Interculturel',6,4],[
    ['MRH2231','Interculturel & Négociation',3,15],['MRH2232','Communication Interculturelle',3,15]]],
  [['MRH224','Économie du Travail',6,4],[
    ['MRH2241','Marché du Travail & Emploi',3,15],['MRH2242','Politiques de l\'Emploi',3,15]]],
  [['MRH225','Mémoire de Fin de Cycle',12,4],[
    ['MRH2251','Rédaction du Mémoire',3,0],['MRH2252','Soutenance',2,0]]],
],

// ════════════════════════════════════════════════════════════════
// MASTER LOGISTIQUE
// ════════════════════════════════════════════════════════════════
'MST-LOG' => [
  [['MLG111','Supply Chain Management Avancé',6,1],[
    ['MLG1111','Stratégies Supply Chain',4,20],['MLG1112','Supply Chain Mondiale',2,10]]],
  [['MLG112','Lean Management',6,1],[
    ['MLG1121','Lean & Six Sigma',4,20],['MLG1122','Amélioration Continue',2,10]]],
  [['MLG113','Achats Internationaux',6,1],[
    ['MLG1131','Stratégie Achats',3,15],['MLG1132','Négociation Fournisseurs',3,15]]],
  [['MLG114','Finance Logistique',6,1],[
    ['MLG1141','Analyse Financière Logistique',4,20],['MLG1142','Budget & Contrôle de Gestion',2,10]]],
  [['MLG115','Recherche & Méthodes',6,1],[
    ['MLG1151','Méthodes de Recherche',3,15],['MLG1152','Statistiques Avancées',3,15]]],

  [['MLG121','Logistique Urbaine & Dernier Kilomètre',6,2],[
    ['MLG1211','Distribution Urbaine',4,20],['MLG1212','Livraison du Dernier Kilomètre',2,10]]],
  [['MLG122','Systèmes d\'Information Logistiques',6,2],[
    ['MLG1221','TMS & WMS Avancés',4,20],['MLG1222','ERP & Digitalisation Logistique',2,10]]],
  [['MLG123','Gestion des Risques Supply Chain',6,2],[
    ['MLG1231','Risk Management Logistique',3,15],['MLG1232','Résilience & Plan de Continuité',3,15]]],
  [['MLG124','Droit des Transports Internationaux',6,2],[
    ['MLG1241','Conventions Internationales',3,15],['MLG1242','Contrats & Contentieux Transport',3,15]]],
  [['MLG125','Leadership & Management',6,2],[
    ['MLG1251','Management des Équipes Logistiques',3,15],['MLG1252','Leadership & Motivation',3,15]]],

  [['MLG211','Logistique 4.0',6,3],[
    ['MLG2111','IoT & Traçabilité',4,20],['MLG2112','Automatisation des Entrepôts',2,10]]],
  [['MLG212','Gestion des Flux Internationaux',6,3],[
    ['MLG2121','Transport Multimodal',4,20],['MLG2122','Ports & Zones Franches',2,10]]],
  [['MLG213','Logistique Humanitaire',6,3],[
    ['MLG2131','Logistique en Situation de Crise',3,15],['MLG2132','Chaînes d\'Approvisionnement Humanitaires',3,15]]],
  [['MLG214','Développement Durable & Logistique',6,3],[
    ['MLG2141','Logistique Verte',3,15],['MLG2142','Bilan Carbone & Empreinte Environnementale',3,15]]],
  [['MLG215','Gestion des Entrepôts Avancée',6,3],[
    ['MLG2151','Optimisation des Entrepôts',3,15],['MLG2152','Robotisation & Automatisation',3,15]]],

  [['MLG221','Politique Logistique Nationale',6,4],[
    ['MLG2211','Stratégie Nationale de Transport',4,20],['MLG2212','Infrastructures & PPP',2,10]]],
  [['MLG222','Innovation Logistique',6,4],[
    ['MLG2221','Drones & Nouvelles Technologies',4,20],['MLG2222','Blockchain en Logistique',2,10]]],
  [['MLG223','Achats Responsables',6,4],[
    ['MLG2231','Sourcing Éthique',3,15],['MLG2232','RSE dans les Achats',3,15]]],
  [['MLG224','Intelligence Économique',6,4],[
    ['MLG2241','Veille Logistique',3,15],['MLG2242','Analyse Concurrentielle',3,15]]],
  [['MLG225','Mémoire de Fin de Cycle',12,4],[
    ['MLG2251','Rédaction du Mémoire',3,0],['MLG2252','Soutenance',2,0]]],
],

]; // fin $maquettes

// ════════════════════════════════════════════════════════════════
// INSERTION
// ════════════════════════════════════════════════════════════════
$totalUE  = 0;
$totalMat = 0;
$errors   = [];

foreach ($maquettes as $filiereCode => $ues) {
    $filiereId = $db->query("SELECT id FROM filieres WHERE code='$filiereCode'")->fetchColumn();
    if (!$filiereId) {
        $errors[] = "Filière $filiereCode non trouvée — ignorée";
        continue;
    }

    foreach ($ues as $ueData) {
        [$ueInfo, $matieres] = $ueData;
        [$ueCode, $ueLibelle, $ueCredits, $ueSemestre] = $ueInfo;

        // Insérer UE (ignorer si déjà existant)
        $stmt = $db->prepare("INSERT IGNORE INTO unites_enseignement (code, libelle, credits, semestre, filiere_id) VALUES (?,?,?,?,?)");
        $stmt->execute([$ueCode, $ueLibelle, $ueCredits, $ueSemestre, $filiereId]);

        $ueId = $db->query("SELECT id FROM unites_enseignement WHERE code='$ueCode'")->fetchColumn();
        if (!$ueId) { $errors[] = "UE $ueCode non insérée"; continue; }
        $totalUE++;

        foreach ($matieres as [$matCode, $matLibelle, $matCoef, $matVH]) {
            $stmt2 = $db->prepare("INSERT IGNORE INTO matieres (code, libelle, ue_id, coefficient, volume_horaire) VALUES (?,?,?,?,?)");
            $stmt2->execute([$matCode, $matLibelle, $ueId, $matCoef, $matVH]);
            $totalMat++;
        }
    }
    echo "✓ $filiereCode OK\n";
}

echo "\n=== RÉSULTAT ===\n";
echo "UEs insérées   : $totalUE\n";
echo "Matières insérées : $totalMat\n";
if ($errors) {
    echo "\nErreurs :\n";
    foreach ($errors as $e) echo "  - $e\n";
}
