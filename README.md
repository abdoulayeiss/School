# 🎓 ISDB — Application de Gestion Scolaire

> Application PHP/MySQL complète pour XAMPP — Gestion Admin, Pédagogie et Comptabilité

---

## 📁 Structure du Projet

```
school_app/
├── config/
│   ├── database.php        ← Connexion PDO + constantes
│   └── helpers.php         ← Auth, flash, formatage, log
│
├── auth/
│   ├── login.php           ← Page de connexion
│   └── logout.php          ← Déconnexion
│
├── views/
│   ├── layouts/
│   │   ├── main.php        ← Sidebar + topbar (inclus en tête de page)
│   │   └── footer.php      ← Scripts JS + fermeture HTML
│   │
│   ├── admin/
│   │   ├── dashboard.php   ← Dashboard Admin
│   │   ├── users.php       ← Gestion utilisateurs
│   │   ├── students.php    ← Gestion étudiants
│   │   ├── teachers.php    ← Gestion professeurs
│   │   ├── departments.php ← Départements & Filières
│   │   ├── subjects.php    ← Matières & UE
│   │   ├── classes.php     ← Classes
│   │   ├── grades.php      ← Notes
│   │   ├── schedule.php    ← Emploi du temps
│   │   ├── payments.php    ← Paiements
│   │   ├── formations.php  ← Formations accélérées
│   │   └── logs.php        ← Journal d'activité
│   │
│   ├── pedagogie/
│   │   ├── dashboard.php   ← Dashboard Pédagogie
│   │   ├── students.php
│   │   ├── teachers.php
│   │   ├── grades.php      ← Saisie notes
│   │   ├── schedule.php
│   │   └── ...
│   │
│   └── comptabilite/
│       ├── dashboard.php   ← Dashboard Comptabilité (graphiques)
│       ├── payments.php    ← Gestion paiements
│       ├── enrollments.php ← Inscriptions
│       ├── receipts.php    ← Reçus
│       ├── reports.php     ← Rapports
│       └── unpaid.php      ← Impayés
│
├── controllers/
│   ├── receipt.php         ← Générateur reçu imprimable
│   └── export.php          ← Export Excel/PDF
│
├── assets/
│   ├── css/
│   ├── js/
│   ├── img/
│   └── uploads/            ← Photos étudiants/profs
│
├── sql/
│   └── school_db.sql       ← Script SQL complet
│
└── index.php               ← Point d'entrée (router)
```

---

## 🚀 Installation sur XAMPP

### Étape 1 — Copier les fichiers

1. Télécharger/extraire le projet dans :
   ```
   C:\xampp\htdocs\school_app\
   ```
   (ou `/opt/lampp/htdocs/school_app/` sur Linux)

### Étape 2 — Démarrer XAMPP

1. Ouvrir **XAMPP Control Panel**
2. Démarrer **Apache** et **MySQL**

### Étape 3 — Créer la base de données

1. Ouvrir **http://localhost/phpmyadmin**
2. Cliquer sur **"Nouvelle base de données"** (ou "New")
3. Nommer : `school_db` → Encodage : `utf8mb4_unicode_ci` → **Créer**
4. Sélectionner `school_db` dans la liste de gauche
5. Cliquer sur onglet **"Importer"**
6. Choisir le fichier `sql/school_db.sql`
7. Cliquer **"Exécuter"**

> ✅ Les tables, vues, triggers et données de démo seront créés automatiquement.

### Étape 4 — Configuration (si nécessaire)

Modifier `config/database.php` si vos paramètres XAMPP sont différents :

```php
define('DB_HOST', 'localhost');    // Généralement localhost
define('DB_NAME', 'school_db');   // Nom de la DB créée
define('DB_USER', 'root');         // Utilisateur MySQL XAMPP
define('DB_PASS', '');             // Mot de passe (vide par défaut)
define('BASE_URL', 'http://localhost/school_app/');  // Adapter si besoin
```

### Étape 5 — Accéder à l'application

Ouvrir : **http://localhost/school_app/**

---

## 🔐 Comptes par défaut

| Email | Mot de passe | Rôle |
|-------|-------------|------|
| admin@school.com | password | Administrateur |
| pedagogie@school.com | password | Pédagogie |
| compta@school.com | password | Comptabilité |

> ⚠️ **Changer les mots de passe après la première connexion !**

---

## 👥 Fonctionnalités par rôle

### 🔴 ADMIN
- Dashboard global (stats + emploi du temps)
- Gestion des utilisateurs et rôles
- Accès complet à tous les modules
- Journal d'activité complet
- Supervision financière et pédagogique

### 🟢 PÉDAGOGIE
- Dashboard emploi du temps du jour
- Gestion étudiants (CRUD complet + pagination)
- Gestion professeurs
- Saisie des notes (CC + Examen + Rattrapage)
- Calcul automatique moyenne + mention
- Gestion emploi du temps
- Départements, filières, classes, matières

### 🟡 COMPTABILITÉ
- Dashboard financier avec graphiques
- Barre de recouvrement global
- Enregistrement des paiements
- Génération de reçus imprimables
- Suivi des impayés avec alertes
- Rapports financiers mensuels/annuels

---

## 🗄️ Schéma de la base de données

```
roles ─────────────── users
                          
departements ──── filieres ──── classes ──── students
                     │                │
                     └── unites_enseignement    └── enrollments ──── payments
                                │
                            matieres ──── enseignements ──── emploi_du_temps
                                              │     │
                                          teachers  classes
                                                │
                                             notes ← students
```

### Relations principales
- `users` → `roles` (1 user a 1 rôle)
- `filieres` → `departements` (1 filière dans 1 département)
- `classes` → `filieres` (1 classe dans 1 filière)
- `students` → `classes` (1 étudiant dans 1 classe)
- `enseignements` → `teachers` + `matieres` + `classes` (attribution cours)
- `enrollments` → `students` + `classes` (inscription annuelle)
- `payments` → `enrollments` (paiements liés à une inscription)
- `notes` → `students` + `matieres` (notes par matière)

---

## 🔧 Triggers automatiques

1. **`calc_note_finale`** — Calcule note finale = CC×40% + Examen×60%, attribue la mention
2. **`update_note_finale`** — Mise à jour lors de la modification
3. **`gen_numero_recu`** — Génère automatiquement le numéro de reçu (ex: REC-2024-000001)
4. **`update_montant_paye`** — Met à jour le solde de l'inscription après paiement

---

## 📦 Technologies utilisées

- **Backend**: PHP 7.4+ (natif, sans framework)
- **Base de données**: MySQL 5.7+ / MariaDB
- **Frontend**: Bootstrap 5.3, Bootstrap Icons
- **Polices**: Google Fonts (Inter)
- **Graphiques**: Chart.js
- **Serveur**: XAMPP (Apache)

---

## 🔒 Sécurité

- Sessions PHP sécurisées (`session_regenerate_id`)
- Mots de passe hachés avec `bcrypt` (PASSWORD_BCRYPT)
- Requêtes préparées PDO (anti-injection SQL)
- Contrôle d'accès par rôle (`requireRole()`)
- Sanitisation des inputs (`sanitize()`)
- Journal d'activité complet

---

## 📈 Évolutions futures suggérées

1. **Module bulletins** — Génération de bulletins de notes (page HTML + impression)
2. **Notifications** — Email/SMS pour impayés
3. **API REST** — Pour application mobile
4. **Backup automatique** — Sauvegarde planifiée
5. **Multi-établissements** — Architecture multi-tenant
6. **Module présences** — Gestion des absences

---

*Développé par Jeune Kilifeu — © 2024*
