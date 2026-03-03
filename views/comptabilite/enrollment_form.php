<?php
// ── Config + Auth ────────────────────────────────────────────────
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin', 'comptabilite');

$db = Database::getInstance()->getConnection();

// ── Migrations silencieuses ──────────────────────────────────────
foreach ([
    "ALTER TABLE students ADD COLUMN dernier_diplome  VARCHAR(200) NULL",
    "ALTER TABLE students ADD COLUMN prenom_tuteur    VARCHAR(100) NULL",
    "ALTER TABLE students ADD COLUMN nom_tuteur       VARCHAR(100) NULL",
    "ALTER TABLE students ADD COLUMN profession_pere  VARCHAR(100) NULL",
    "ALTER TABLE students ADD COLUMN telephone_pere   VARCHAR(20)  NULL",
    "ALTER TABLE students ADD COLUMN profession_mere  VARCHAR(100) NULL",
    "ALTER TABLE students ADD COLUMN telephone_mere   VARCHAR(20)  NULL",
    "ALTER TABLE students ADD COLUMN formation_id     INT NULL",
    "ALTER TABLE enrollments ADD COLUMN type_bourse       ENUM('BE','NB') NOT NULL DEFAULT 'NB'",
    "ALTER TABLE enrollments ADD COLUMN frais_inscription DECIMAL(10,2)   NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN mensualite        DECIMAL(10,2)   NOT NULL DEFAULT 0",
    "ALTER TABLE enrollments ADD COLUMN nb_mois           TINYINT         NOT NULL DEFAULT 9",
    "ALTER TABLE enrollments ADD COLUMN type_inscription  ENUM('inscription','reinscription','mensualite') NOT NULL DEFAULT 'inscription'",
    "ALTER TABLE enrollments MODIFY COLUMN classe_id INT NULL",
    "ALTER TABLE enrollments ADD COLUMN formation_id INT NULL",
] as $sql) { try { $db->exec($sql); } catch(Exception $e) {} }

// ── Tarifs (PAT = tarif fixe, pas de bourse) ─────────────────────
// FA-PAT → inscription=60 000, mensualité=30 000, pas de bourse
// BTS/CAP/Master → BE:85/25, NB:95/30
// Licence/FA (hors PAT) → BE:85/25, NB:95/35
function frmTarif(string $niveau, string $typeBourse, string $faCode = ''): array {
    if ($faCode === 'FA-PAT') {
        return ['inscription' => 60000, 'mensualite' => 30000, 'bourse_fixe' => true];
    }
    $isLicFA = in_array($niveau, ['Licence', 'FA']);
    return [
        'inscription' => $typeBourse === 'BE' ? 85000 : 95000,
        'mensualite'  => $typeBourse === 'BE' ? 25000 : ($isLicFA ? 35000 : 30000),
        'bourse_fixe' => false,
    ];
}

// ── POST handler ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode         = $_POST['mode']             ?? 'existing';
    $formType     = $_POST['form_type']        ?? 'regular'; // regular|fa
    $faCode       = sanitize($_POST['fa_code'] ?? '');
    $formationId  = (int)($_POST['formation_id'] ?? 0);
    $classeId     = (int)$_POST['classe_id'];
    $typeBourse   = in_array($_POST['type_bourse'] ?? '', ['BE','NB'])
                    ? $_POST['type_bourse'] : 'NB';
    $typeInscr    = in_array($_POST['type_inscription'] ?? '', ['inscription','reinscription','mensualite'])
                    ? $_POST['type_inscription'] : 'inscription';
    $nbMois       = max(1, min(12, (int)($_POST['nb_mois'] ?? 9)));
    $dateI        = $_POST['date_inscription'] ?: date('Y-m-d');
    $montantVerse = (float)($_POST['montant_verse'] ?? 0);
    $modePaiement = sanitize($_POST['mode_paiement'] ?? 'especes');

    // Tarif selon contexte
    if ($faCode === 'FA-PAT') {
        $fraisI     = 60000;
        $mensualite = 30000;
        $typeBourse = 'NB'; // pas de bourse PAT
    } else {
        $t          = frmTarif($formType === 'fa' ? 'FA' : 'other', $typeBourse, $faCode);
        $fraisI     = (float)($_POST['frais_inscription'] ?? $t['inscription']);
        $mensualite = (float)($_POST['mensualite']        ?? $t['mensualite']);
    }
    $montantDu = $typeInscr === 'mensualite'
                 ? $mensualite * $nbMois
                 : $fraisI + ($mensualite * $nbMois);

    // Champs étudiant
    $prenom         = sanitize($_POST['prenom']           ?? '');
    $nom            = sanitize($_POST['nom']              ?? '');
    $sexe           = in_array($_POST['sexe'] ?? '', ['M','F']) ? $_POST['sexe'] : 'M';
    $dateNaiss      = $_POST['date_naissance']            ?? null;
    $lieuNaiss      = sanitize($_POST['lieu_naissance']   ?? '');
    $nationalite    = sanitize($_POST['nationalite']      ?? 'Sénégalaise');
    $telephone      = sanitize($_POST['telephone']        ?? '');
    $email          = sanitize($_POST['email']            ?? '');
    $cni            = sanitize($_POST['cni']              ?? '');
    $typeCours      = in_array($_POST['type_cours'] ?? '', ['jour','soir']) ? $_POST['type_cours'] : 'jour';
    $dernierDiplome = sanitize($_POST['dernier_diplome']  ?? '');
    $prenomTuteur   = sanitize($_POST['prenom_tuteur']    ?? '');
    $nomTuteur      = sanitize($_POST['nom_tuteur']       ?? '');
    $telTuteur      = sanitize($_POST['telephone_tuteur'] ?? '');
    $profPere       = sanitize($_POST['profession_pere']  ?? '');
    $telPere        = sanitize($_POST['telephone_pere']   ?? '');
    $profMere       = sanitize($_POST['profession_mere']  ?? '');
    $telMere        = sanitize($_POST['telephone_mere']   ?? '');

    // Pour FA: classe_id=NULL, formation_id est set ; sinon l'inverse
    $effClasseId = ($formType === 'fa') ? null : ($classeId ?: null);
    $effFormId   = ($formType === 'fa') ? ($formationId ?: null) : null;

    try {
        if ($mode === 'existing') {
            $studentId = (int)$_POST['student_id'];
            if (!$studentId) throw new Exception('Aucun étudiant sélectionné.');
            $db->prepare("
                UPDATE students SET
                    prenom=?, nom=?, sexe=?, date_naissance=?, lieu_naissance=?,
                    nationalite=?, telephone=?, email=?, cni=?, type_cours=?,
                    dernier_diplome=?, prenom_tuteur=?, nom_tuteur=?, telephone_tuteur=?,
                    profession_pere=?, telephone_pere=?, profession_mere=?, telephone_mere=?,
                    classe_id=?, formation_id=?, annee_scolaire=?
                WHERE id=?
            ")->execute([
                $prenom, $nom, $sexe, $dateNaiss ?: null, $lieuNaiss,
                $nationalite, $telephone, $email, $cni, $typeCours,
                $dernierDiplome, $prenomTuteur, $nomTuteur, $telTuteur,
                $profPere, $telPere, $profMere, $telMere,
                $effClasseId, $effFormId, ANNEE_SCOLAIRE_ACTIVE, $studentId,
            ]);
        } else {
            $maxId     = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM students")->fetchColumn();
            $matricule = 'ISDB-' . date('Y') . '-' . str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);
            $db->prepare("
                INSERT INTO students
                    (matricule, nom, prenom, sexe, date_naissance, lieu_naissance,
                     nationalite, telephone, email, cni, type_cours,
                     dernier_diplome, prenom_tuteur, nom_tuteur, telephone_tuteur,
                     profession_pere, telephone_pere, profession_mere, telephone_mere,
                     classe_id, formation_id, annee_scolaire, is_active)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)
            ")->execute([
                $matricule, $nom, $prenom, $sexe, $dateNaiss ?: null, $lieuNaiss,
                $nationalite, $telephone, $email, $cni, $typeCours,
                $dernierDiplome, $prenomTuteur, $nomTuteur, $telTuteur,
                $profPere, $telPere, $profMere, $telMere,
                $effClasseId, $effFormId, ANNEE_SCOLAIRE_ACTIVE,
            ]);
            $studentId = (int)$db->lastInsertId();
        }

        // Upsert enrollment
        $db->prepare("
            INSERT INTO enrollments
                (student_id, classe_id, formation_id, annee_scolaire, date_inscription,
                 type_bourse, frais_inscription, mensualite, nb_mois, montant_du, type_inscription)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                classe_id=VALUES(classe_id),
                formation_id=VALUES(formation_id),
                type_bourse=VALUES(type_bourse),
                frais_inscription=VALUES(frais_inscription),
                mensualite=VALUES(mensualite),
                nb_mois=VALUES(nb_mois),
                montant_du=VALUES(montant_du),
                date_inscription=VALUES(date_inscription),
                type_inscription=VALUES(type_inscription)
        ")->execute([
            $studentId, $effClasseId, $effFormId, ANNEE_SCOLAIRE_ACTIVE, $dateI,
            $typeBourse,
            $typeInscr === 'mensualite' ? 0 : $fraisI,
            $mensualite, $nbMois, $montantDu, $typeInscr,
        ]);

        // Paiement initial
        if ($montantVerse > 0) {
            $enrollId = (int)$db->query("
                SELECT id FROM enrollments WHERE student_id=$studentId
                AND annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "'
            ")->fetchColumn();
            if ($enrollId) {
                $typeP = $typeInscr === 'mensualite' ? 'scolarite' : 'inscription';
                $db->prepare("
                    INSERT INTO payments
                        (enrollment_id, montant, type_paiement, mode_paiement, date_paiement, created_by)
                    VALUES (?,?,?,?,?,?)
                ")->execute([$enrollId, $montantVerse, $typeP, $modePaiement, $dateI, $_SESSION['user_id']]);
            }
        }

        logActivity('ENROLLMENT', 'enrollments', $studentId,
            "$typeInscr $typeBourse" . ($faCode ? " [$faCode]" : '') . " — " . ANNEE_SCOLAIRE_ACTIVE);
        setFlash('success',
            "Inscription enregistrée — <strong>$prenom $nom</strong>"
            . ($montantVerse > 0 ? " | Versement : <strong>" . number_format($montantVerse,0,',',' ') . " FCFA</strong>" : ''));
        header('Location: ' . BASE_URL . 'views/comptabilite/enrollments.php'); exit;

    } catch (Exception $e) {
        setFlash('danger', 'Erreur : ' . $e->getMessage());
        header('Location: ' . $_SERVER['PHP_SELF']); exit;
    }
}

// ── Données ──────────────────────────────────────────────────────

// Classes régulières
$classes = $db->query("
    SELECT c.id, c.code, c.nom, c.niveau,
           f.nom AS filiere_nom, f.niveau AS filiere_niveau
    FROM classes c
    JOIN filieres f ON f.id=c.filiere_id
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY f.niveau, f.nom, c.niveau
")->fetchAll();

// Formations accélérées
try {
    $faFormations = $db->query("SELECT id, code, intitule FROM formations_accelerees WHERE is_active=1 ORDER BY intitule")->fetchAll();
} catch(Exception $e) { $faFormations = []; }

// Étudiants existants (prefill)
try {
    $rawStudents = $db->query("
        SELECT s.id, s.matricule, s.prenom, s.nom, s.sexe,
               s.date_naissance, s.lieu_naissance, s.nationalite,
               s.telephone, s.email, s.cni, s.type_cours,
               COALESCE(s.dernier_diplome,'')   AS dernier_diplome,
               COALESCE(s.prenom_tuteur,'')     AS prenom_tuteur,
               COALESCE(s.nom_tuteur,'')        AS nom_tuteur,
               COALESCE(s.telephone_tuteur,'')  AS telephone_tuteur,
               COALESCE(s.profession_pere,'')   AS profession_pere,
               COALESCE(s.telephone_pere,'')    AS telephone_pere,
               COALESCE(s.profession_mere,'')   AS profession_mere,
               COALESCE(s.telephone_mere,'')    AS telephone_mere,
               COALESCE(s.formation_id,0)       AS formation_id,
               CASE WHEN e.id IS NOT NULL THEN 1 ELSE 0 END AS deja_inscrit
        FROM students s
        LEFT JOIN enrollments e ON e.student_id=s.id AND e.annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "'
        WHERE s.is_active=1 ORDER BY s.nom, s.prenom
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) { $rawStudents = []; }

$studentsById = [];
foreach ($rawStudents as $rs) $studentsById[$rs['id']] = $rs;
$studentsJson = json_encode($studentsById);

// ── Vue ──────────────────────────────────────────────────────────
$pageTitle = 'Formulaire d\'Inscription — ' . ANNEE_SCOLAIRE_ACTIVE;
$pageKey   = 'enrollments';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- En-tête -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>views/comptabilite/enrollments.php"
       class="btn btn-outline-secondary rounded-pill">
        <i class="bi bi-arrow-left me-1"></i>Retour
    </a>
    <div>
        <h5 class="fw-700 mb-0">Formulaire d'Inscription</h5>
        <small class="text-muted">Année scolaire <?= ANNEE_SCOLAIRE_ACTIVE ?> — Date d'échéance mensualité : le <strong>6 de chaque mois</strong></small>
    </div>
</div>

<form method="POST" id="frmInscription" novalidate>
<input type="hidden" name="mode"      id="fld_mode"      value="existing">
<input type="hidden" name="form_type" id="fld_form_type"  value="regular">
<input type="hidden" name="fa_code"   id="fld_fa_code"    value="">

<!-- ── Sélecteur mode ──────────────────────────────────────────── -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex gap-3 align-items-center flex-wrap">
            <span class="fw-600 text-muted small text-uppercase">Dossier :</span>
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-primary active" id="btnModeExisting"
                        onclick="setMode('existing')">
                    <i class="bi bi-person-check-fill me-1"></i>Étudiant existant
                </button>
                <button type="button" class="btn btn-outline-primary" id="btnModeNew"
                        onclick="setMode('new')">
                    <i class="bi bi-person-plus-fill me-1"></i>Nouvel étudiant
                </button>
            </div>
            <div id="zoneExisting" class="flex-grow-1" style="max-width:460px">
                <select id="sel_existing_student" class="form-select"
                        onchange="prefillStudent(this.value)">
                    <option value="">— Sélectionner un étudiant existant —</option>
                    <?php foreach ($rawStudents as $rs): ?>
                    <option value="<?= $rs['id'] ?>"
                            <?= $rs['deja_inscrit'] ? 'style="color:#94a3b8"' : '' ?>>
                        <?= htmlspecialchars($rs['prenom'].' '.$rs['nom']) ?>
                        (<?= htmlspecialchars($rs['matricule']) ?>)<?= $rs['deja_inscrit'] ? ' ⟳' : '' ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">⟳ = déjà inscrit cette année (mise à jour possible)</div>
            </div>
        </div>
    </div>
</div>

<!-- ══ SECTION 1 : INFORMATIONS PERSONNELLES ══════════════════════ -->
<div class="card mb-4" style="border-left:4px solid #2563eb">
    <div class="card-header" style="background:#eff6ff;border-bottom:1px solid #bfdbfe">
        <span class="fw-700" style="color:#1d4ed8">
            <i class="bi bi-person-badge-fill me-2"></i>Informations Personnelles
        </span>
    </div>
    <div class="card-body">
        <input type="hidden" name="student_id" id="fld_student_id" value="">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-600">Prénom <span class="text-danger">*</span></label>
                <input type="text" name="prenom" id="fld_prenom" class="form-control" placeholder="Ex : Mamadou" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Nom <span class="text-danger">*</span></label>
                <input type="text" name="nom" id="fld_nom" class="form-control" placeholder="Ex : DIALLO" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Sexe</label>
                <select name="sexe" id="fld_sexe" class="form-select">
                    <option value="M">Masculin</option>
                    <option value="F">Féminin</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Date de naissance <span class="text-danger">*</span></label>
                <input type="date" name="date_naissance" id="fld_date_naissance" class="form-control" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Lieu de naissance <span class="text-danger">*</span></label>
                <input type="text" name="lieu_naissance" id="fld_lieu_naissance" class="form-control" placeholder="Ex : Dakar">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Nationalité</label>
                <input type="text" name="nationalite" id="fld_nationalite" class="form-control"
                       placeholder="Ex : Sénégalaise" list="natList" value="Sénégalaise">
                <datalist id="natList">
                    <option>Sénégalaise</option><option>Guinéenne</option><option>Malienne</option>
                    <option>Ivoirienne</option><option>Mauritanienne</option><option>Gambienne</option>
                    <option>Burkinabé</option><option>Nigériane</option><option>Ghanéenne</option>
                    <option>Camerounaise</option><option>Togolaise</option><option>Béninoise</option>
                    <option>Congolaise</option><option>Gabonaise</option><option>Tchadienne</option>
                    <option>Nigérienne</option><option>Marocaine</option><option>Algérienne</option>
                    <option>Tunisienne</option><option>Française</option><option>Américaine</option>
                    <option>Britannique</option><option>Canadienne</option><option>Libanaise</option>
                </datalist>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Téléphone</label>
                <input type="tel" name="telephone" id="fld_telephone" class="form-control" placeholder="+221 77 XXX XX XX">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Email</label>
                <input type="email" name="email" id="fld_email" class="form-control" placeholder="exemple@email.com">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">N° CNI / Pièce d'identité</label>
                <input type="text" name="cni" id="fld_cni" class="form-control" placeholder="Numéro CNI">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Type de cours</label>
                <div class="d-flex gap-3 mt-1">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="type_cours" id="tc_jour" value="jour" checked>
                        <label class="form-check-label" for="tc_jour"><i class="bi bi-sun-fill text-warning me-1"></i>Jour</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="type_cours" id="tc_soir" value="soir">
                        <label class="form-check-label" for="tc_soir"><i class="bi bi-moon-fill text-primary me-1"></i>Soir</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ SECTION 2 : DIPLÔME ════════════════════════════════════════ -->
<div class="card mb-4" style="border-left:4px solid #6366f1">
    <div class="card-header" style="background:#eef2ff;border-bottom:1px solid #c7d2fe">
        <span class="fw-700" style="color:#4338ca">
            <i class="bi bi-mortarboard-fill me-2"></i>Diplôme & Antécédents
        </span>
    </div>
    <div class="card-body">
        <div class="col-md-6">
            <label class="form-label small fw-600">Dernier diplôme obtenu <span class="text-danger">*</span></label>
            <input type="text" name="dernier_diplome" id="fld_dernier_diplome" class="form-control"
                   placeholder="Ex : Baccalauréat série S, BTS, Licence…" required>
        </div>
    </div>
</div>

<!-- ══ SECTION 3 : INFORMATIONS FAMILLE ═════════════════════════ -->
<div class="card mb-4" style="border-left:4px solid #059669">
    <div class="card-header" style="background:#f0fdf4;border-bottom:1px solid #bbf7d0">
        <span class="fw-700" style="color:#047857">
            <i class="bi bi-people-fill me-2"></i>Informations Famille & Tuteur
        </span>
    </div>
    <div class="card-body">
        <!-- Tuteur -->
        <div class="mb-4">
            <div class="fw-600 small text-uppercase text-muted mb-2"><i class="bi bi-person-hearts me-1"></i>Tuteur / Responsable légal</div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label small fw-600">Prénom du tuteur</label>
                    <input type="text" name="prenom_tuteur" id="fld_prenom_tuteur" class="form-control" placeholder="Prénom">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-600">Nom du tuteur</label>
                    <input type="text" name="nom_tuteur" id="fld_nom_tuteur" class="form-control" placeholder="Nom">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-600">Téléphone du tuteur</label>
                    <input type="tel" name="telephone_tuteur" id="fld_telephone_tuteur" class="form-control" placeholder="+221 77 XXX XX XX">
                </div>
            </div>
        </div>
        <!-- Père -->
        <div class="mb-4">
            <div class="fw-600 small text-uppercase text-muted mb-2"><i class="bi bi-person-fill me-1"></i>Père</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-600">Profession du père</label>
                    <input type="text" name="profession_pere" id="fld_profession_pere" class="form-control" placeholder="Ex : Commerçant">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-600">Téléphone du père</label>
                    <input type="tel" name="telephone_pere" id="fld_telephone_pere" class="form-control" placeholder="+221 77 XXX XX XX">
                </div>
            </div>
        </div>
        <!-- Mère -->
        <div>
            <div class="fw-600 small text-uppercase text-muted mb-2"><i class="bi bi-person-fill me-1" style="color:#ec4899"></i>Mère</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-600">Profession de la mère</label>
                    <input type="text" name="profession_mere" id="fld_profession_mere" class="form-control" placeholder="Ex : Ménagère">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-600">Téléphone de la mère</label>
                    <input type="tel" name="telephone_mere" id="fld_telephone_mere" class="form-control" placeholder="+221 77 XXX XX XX">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ SECTION 4 : INSCRIPTION ACADÉMIQUE & FINANCIÈRE ══════════ -->
<div class="card mb-4" style="border-left:4px solid #d97706">
    <div class="card-header" style="background:#fffbeb;border-bottom:1px solid #fde68a">
        <span class="fw-700" style="color:#b45309">
            <i class="bi bi-mortarboard-fill me-2"></i>Inscription Académique & Financière
        </span>
    </div>
    <div class="card-body">

        <!-- Type de formation : Régulier | Formation Accélérée -->
        <div class="mb-4">
            <label class="form-label small fw-600">Type de formation</label>
            <div class="d-flex gap-3">
                <div class="form-type-card active" id="ftcRegular" onclick="setFormType('regular')">
                    <i class="bi bi-mortarboard-fill" style="font-size:1.4rem;color:#2563eb"></i>
                    <div class="fw-600 mt-1" style="font-size:.85rem">Régulier</div>
                    <div style="font-size:.72rem;color:#64748b">BTS / CAP / Licence / Master</div>
                </div>
                <div class="form-type-card" id="ftcFA" onclick="setFormType('fa')">
                    <i class="bi bi-lightning-charge-fill" style="font-size:1.4rem;color:#d97706"></i>
                    <div class="fw-600 mt-1" style="font-size:.85rem">Formation Accélérée</div>
                    <div style="font-size:.72rem;color:#64748b">SBI, DWB, PAT, TD, HR…</div>
                </div>
            </div>
        </div>

        <!-- Classe (mode Régulier) -->
        <div id="zoneClasse" class="mb-3">
            <label class="form-label small fw-600">Classe <span class="text-danger">*</span></label>
            <select name="classe_id" id="fld_classe_id" class="form-select"
                    onchange="frmOnClasseChange()">
                <option value="">— Sélectionner une classe —</option>
                <?php
                $lastNv = '';
                foreach ($classes as $cl):
                    if ($cl['filiere_niveau'] !== $lastNv) {
                        if ($lastNv) echo '</optgroup>';
                        echo '<optgroup label="' . htmlspecialchars($cl['filiere_niveau']) . '">';
                        $lastNv = $cl['filiere_niveau'];
                    }
                ?>
                <option value="<?= $cl['id'] ?>"
                        data-niveau="<?= htmlspecialchars($cl['filiere_niveau']) ?>">
                    <?= htmlspecialchars($cl['nom']) ?>
                </option>
                <?php endforeach; if ($lastNv) echo '</optgroup>'; ?>
            </select>
        </div>

        <!-- Formation Accélérée (mode FA) -->
        <div id="zoneFA" class="mb-3" style="display:none">
            <label class="form-label small fw-600">Formation Accélérée <span class="text-danger">*</span></label>
            <select name="formation_id" id="fld_formation_id" class="form-select"
                    onchange="onFAChange()">
                <option value="">— Sélectionner une formation —</option>
                <?php foreach ($faFormations as $fa): ?>
                <option value="<?= $fa['id'] ?>" data-code="<?= htmlspecialchars($fa['code']) ?>">
                    <?= htmlspecialchars($fa['code']) ?> — <?= htmlspecialchars($fa['intitule']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <!-- Bandeau PAT -->
            <div id="bannerPAT" class="alert alert-warning mt-2 d-none py-2" style="font-size:.85rem">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>Formation Pâtisserie (FA-PAT)</strong> —
                Tarif fixe : Inscription <strong>60 000 FCFA</strong> |
                Mensualité <strong>30 000 FCFA</strong> |
                Pas de bourse
            </div>
        </div>

        <!-- Date inscription + type -->
        <div class="row g-3 mb-4">
            <div class="col-md-5">
                <label class="form-label small fw-600">Date d'inscription</label>
                <input type="date" name="date_inscription" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
        </div>

        <!-- Type opération -->
        <div class="mb-4">
            <label class="form-label small fw-600">Type d'opération <span class="text-danger">*</span></label>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="type-card active tc-selected-inscription" id="tcInscription" onclick="frmSetType('inscription')">
                        <input type="radio" name="type_inscription" value="inscription" class="d-none" id="ti_inscription" checked>
                        <div class="tc-icon" style="background:#dbeafe;color:#2563eb"><i class="bi bi-person-plus-fill"></i></div>
                        <div class="tc-label text-primary fw-700">Inscription</div>
                        <div class="tc-desc text-muted small">Première inscription</div>
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="type-card" id="tcReinscription" onclick="frmSetType('reinscription')">
                        <input type="radio" name="type_inscription" value="reinscription" class="d-none" id="ti_reinscription">
                        <div class="tc-icon" style="background:#d1fae5;color:#059669"><i class="bi bi-arrow-repeat"></i></div>
                        <div class="tc-label text-success fw-700">Réinscription</div>
                        <div class="tc-desc text-muted small">Étudiant de l'an passé</div>
                    </label>
                </div>
                <div class="col-md-4">
                    <label class="type-card" id="tcMensualite" onclick="frmSetType('mensualite')">
                        <input type="radio" name="type_inscription" value="mensualite" class="d-none" id="ti_mensualite">
                        <div class="tc-icon" style="background:#ede9fe;color:#7c3aed"><i class="bi bi-calendar-check-fill"></i></div>
                        <div class="tc-label fw-700" style="color:#7c3aed">Mensualité</div>
                        <div class="tc-desc text-muted small">Paiement mensuel</div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Bourse (caché pour FA-PAT) -->
        <div id="zoneBoursier" class="mb-4">
            <label class="form-label small fw-600">Type de bourse <span class="text-danger">*</span></label>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="bourse-card" id="bcBE" onclick="frmSetBourse('BE')">
                        <input type="radio" name="type_bourse" value="BE" class="d-none" id="tb_BE">
                        <div class="bourse-icon" style="background:#d1fae5;color:#059669"><i class="bi bi-award-fill"></i></div>
                        <div class="bourse-label text-success fw-700">Boursier (BE)</div>
                        <div class="bourse-desc text-muted small">Inscription : 85 000 FCFA<br>Mensualité : 25 000 FCFA</div>
                    </label>
                </div>
                <div class="col-md-6">
                    <label class="bourse-card" id="bcNB" onclick="frmSetBourse('NB')">
                        <input type="radio" name="type_bourse" value="NB" class="d-none" id="tb_NB">
                        <div class="bourse-icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-person-fill"></i></div>
                        <div class="bourse-label text-warning fw-700">Non Boursier (NB)</div>
                        <div class="bourse-desc text-muted small" id="nb_desc">Inscription : 95 000 FCFA<br>Mensualité : 30 000 FCFA</div>
                    </label>
                </div>
            </div>
        </div>

        <!-- Nb mois -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label small fw-600">Nombre de mois</label>
                <input type="number" name="nb_mois" id="fld_nb_mois" class="form-control"
                       value="9" min="1" max="12" oninput="frmRecalc()">
                <div class="form-text">Échéance : le <strong>6 de chaque mois</strong></div>
            </div>
        </div>

        <!-- Champs cachés calculés -->
        <input type="hidden" name="frais_inscription" id="fld_frais_inscription" value="0">
        <input type="hidden" name="mensualite"        id="fld_mensualite"        value="0">

        <!-- Récapitulatif -->
        <div id="frm_recap" class="d-none">
            <div class="card" style="background:#fafafa;border:2px solid #e2e8f0">
                <div class="card-body">
                    <div class="fw-700 small text-uppercase text-muted mb-3">Récapitulatif financier</div>
                    <div class="row text-center g-2" id="recapScol">
                        <div class="col-4">
                            <div class="text-muted small">Frais inscription</div>
                            <div class="fw-700 fs-6" id="r_inscr">—</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small" id="r_scol_label">Scolarité annuelle</div>
                            <div class="fw-700 fs-6" id="r_scol">—</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted small">TOTAL DÛ</div>
                            <div class="fw-700 fs-4 text-primary" id="r_total">—</div>
                        </div>
                    </div>
                    <div class="text-center d-none" id="recapMens">
                        <div class="text-muted small mb-1">Montant mensualité (due le 6 du mois)</div>
                        <div class="fw-700 fs-3" id="r_mens_seule" style="color:#7c3aed">—</div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- ══ SECTION 5 : VERSEMENT ══════════════════════════════════════ -->
<div class="card mb-4" style="border-left:4px solid #7c3aed">
    <div class="card-header" style="background:#f5f3ff;border-bottom:1px solid #ddd6fe">
        <span class="fw-700" style="color:#6d28d9">
            <i class="bi bi-cash-coin me-2"></i>Versement Initial (optionnel)
        </span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-600">Montant versé ce jour (FCFA)</label>
                <input type="number" name="montant_verse" id="fld_montant_verse"
                       class="form-control" min="0" step="500" placeholder="0 si aucun versement">
                <div class="form-text">Laisser vide si aucun paiement aujourd'hui</div>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Mode de paiement</label>
                <select name="mode_paiement" class="form-select">
                    <option value="especes">💵 Espèces</option>
                    <option value="mobile_money">📱 Mobile Money</option>
                    <option value="virement">🏦 Virement</option>
                    <option value="cheque">📄 Chèque</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- ── Boutons ─────────────────────────────────────────────────── -->
<div class="d-flex gap-3 justify-content-end mb-5">
    <a href="<?= BASE_URL ?>views/comptabilite/enrollments.php"
       class="btn btn-light rounded-pill px-4">
        <i class="bi bi-x-circle me-1"></i>Annuler
    </a>
    <button type="submit" class="btn btn-success rounded-pill px-5 fw-600" style="font-size:1rem">
        <i class="bi bi-check-circle-fill me-2"></i>Enregistrer l'inscription
    </button>
</div>
</form>


<style>
.form-type-card {
    display:inline-flex; flex-direction:column; align-items:center;
    padding:1rem 1.5rem; border:2px solid #e2e8f0; border-radius:14px;
    cursor:pointer; transition:all .2s; text-align:center; min-width:160px;
}
.form-type-card:hover { border-color:#94a3b8; background:#f8fafc; }
.form-type-card.active { border-color:#d97706; background:#fffbeb; box-shadow:0 4px 16px rgba(217,119,6,.15); }
.type-card { display:block; cursor:pointer; border:2px solid #e2e8f0; border-radius:14px;
    padding:1rem; text-align:center; transition:all .2s; user-select:none; }
.type-card:hover { border-color:#94a3b8; background:#f8fafc; }
.type-card.tc-selected-inscription  { border-color:#2563eb; background:#eff6ff; }
.type-card.tc-selected-reinscription{ border-color:#059669; background:#f0fdf4; }
.type-card.tc-selected-mensualite   { border-color:#7c3aed; background:#f5f3ff; }
.tc-icon  { width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;margin:0 auto .6rem; }
.tc-label { font-size:.92rem;margin-bottom:.25rem; }
.tc-desc  { font-size:.78rem;line-height:1.5; }
.bourse-card { display:block; cursor:pointer; border:2px solid #e2e8f0; border-radius:14px;
    padding:1.2rem 1rem; text-align:center; transition:all .2s; user-select:none; }
.bourse-card:hover { border-color:#94a3b8; background:#f8fafc; }
.bourse-card.selected-be { border-color:#059669; background:#f0fdf4; }
.bourse-card.selected-nb { border-color:#d97706; background:#fffbeb; }
.bourse-icon { width:52px;height:52px;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;margin:0 auto .7rem; }
.bourse-label { font-size:.95rem;margin-bottom:.3rem; }
.bourse-desc  { line-height:1.6; }
</style>

<!-- JSON étudiants (invisible) -->
<script type="application/json" id="studentsData"><?= $studentsJson ?></script>

<?php
$extraJS = <<<'JS'
<script>
const STUDENTS = JSON.parse(document.getElementById('studentsData').textContent);

var _mode     = 'existing';
var _formType = 'regular';
var _bourse   = '';
var _typeI    = 'inscription';
var _niveau   = '';
var _faCode   = '';

function frmFmt(n) { return new Intl.NumberFormat('fr-FR').format(n) + ' FCFA'; }

function calcTarif(niveau, bourse, nbMois, faCode) {
    faCode = faCode || '';
    if (faCode === 'FA-PAT') {
        return { inscription: 60000, mensualite: 30000, total: 60000 + 30000 * nbMois, isPAT: true };
    }
    var isLicFA = (niveau === 'Licence' || niveau === 'FA');
    var inscr   = bourse === 'BE' ? 85000 : 95000;
    var mens    = bourse === 'BE' ? 25000 : (isLicFA ? 35000 : 30000);
    return { inscription: inscr, mensualite: mens, total: inscr + mens * nbMois, isPAT: false };
}

// ── Mode étudiant ────────────────────────────────────────────────
function setMode(m) {
    _mode = m;
    document.getElementById('fld_mode').value = m;
    var btnEx  = document.getElementById('btnModeExisting');
    var btnNew = document.getElementById('btnModeNew');
    var zEx    = document.getElementById('zoneExisting');
    if (m === 'existing') {
        btnEx.classList.add('btn-primary','active'); btnEx.classList.remove('btn-outline-primary');
        btnNew.classList.add('btn-outline-primary'); btnNew.classList.remove('btn-primary','active');
        zEx.style.display = '';
    } else {
        btnNew.classList.add('btn-primary','active'); btnNew.classList.remove('btn-outline-primary');
        btnEx.classList.add('btn-outline-primary'); btnEx.classList.remove('btn-primary','active');
        zEx.style.display = 'none';
        clearFields();
        document.getElementById('fld_student_id').value = '';
    }
}

// ── Prefill étudiant ─────────────────────────────────────────────
function prefillStudent(id) {
    document.getElementById('fld_student_id').value = id;
    if (!id) { clearFields(); return; }
    var s = STUDENTS[id]; if (!s) return;
    var fields = ['prenom','nom','date_naissance','lieu_naissance','nationalite',
                  'telephone','email','cni','dernier_diplome',
                  'prenom_tuteur','nom_tuteur','telephone_tuteur',
                  'profession_pere','telephone_pere','profession_mere','telephone_mere'];
    fields.forEach(function(f) {
        var el = document.getElementById('fld_' + f);
        if (el) el.value = s[f] || '';
    });
    document.getElementById('fld_sexe').value = s.sexe || 'M';
    document.getElementById('tc_' + (s.type_cours || 'jour')).checked = true;
}

function clearFields() {
    ['prenom','nom','date_naissance','lieu_naissance','telephone','email','cni',
     'dernier_diplome','prenom_tuteur','nom_tuteur','telephone_tuteur',
     'profession_pere','telephone_pere','profession_mere','telephone_mere'].forEach(function(f) {
        var el = document.getElementById('fld_' + f); if (el) el.value = '';
    });
    document.getElementById('fld_nationalite').value = 'Sénégalaise';
    document.getElementById('fld_sexe').value = 'M';
    document.getElementById('tc_jour').checked = true;
}

// ── Type formation : régulier / FA ───────────────────────────────
function setFormType(t) {
    _formType = t;
    document.getElementById('fld_form_type').value = t;
    document.getElementById('ftcRegular').classList.toggle('active', t === 'regular');
    document.getElementById('ftcFA').classList.toggle('active', t === 'fa');
    document.getElementById('zoneClasse').style.display = t === 'regular' ? '' : 'none';
    document.getElementById('zoneFA').style.display     = t === 'fa'      ? '' : 'none';
    if (t === 'regular') {
        _faCode  = '';
        _niveau  = getCurrentClasseNiveau();
        document.getElementById('fld_fa_code').value = '';
        document.getElementById('zoneBoursier').style.display = '';
        document.getElementById('bannerPAT').classList.add('d-none');
    } else {
        _faCode  = '';
        _niveau  = 'FA';
        document.getElementById('fld_classe_id').value = '';
    }
    frmRecalc();
}

function getCurrentClasseNiveau() {
    var sel = document.getElementById('fld_classe_id');
    var opt = sel ? sel.options[sel.selectedIndex] : null;
    return opt ? (opt.dataset.niveau || '') : '';
}

function frmOnClasseChange() {
    var sel = document.getElementById('fld_classe_id');
    var opt = sel.options[sel.selectedIndex];
    _niveau = opt ? (opt.dataset.niveau || '') : '';
    updateNBDesc();
    frmRecalc();
}

// ── Changement formation FA ───────────────────────────────────────
function onFAChange() {
    var sel = document.getElementById('fld_formation_id');
    var opt = sel.options[sel.selectedIndex];
    _faCode = opt ? (opt.dataset.code || '') : '';
    _niveau = 'FA';
    document.getElementById('fld_fa_code').value = _faCode;
    var isPAT = (_faCode === 'FA-PAT');
    document.getElementById('bannerPAT').classList.toggle('d-none', !isPAT);
    document.getElementById('zoneBoursier').style.display = isPAT ? 'none' : '';
    if (isPAT) _bourse = 'NB';
    updateNBDesc();
    frmRecalc();
}

// ── Type inscription ─────────────────────────────────────────────
function frmSetType(t) {
    _typeI = t;
    document.getElementById('ti_' + t).checked = true;
    ['inscription','reinscription','mensualite'].forEach(function(x) {
        document.getElementById('tc' + x.charAt(0).toUpperCase() + x.slice(1))
                .classList.remove('tc-selected-inscription','tc-selected-reinscription','tc-selected-mensualite');
    });
    document.getElementById('tc' + t.charAt(0).toUpperCase() + t.slice(1))
            .classList.add('tc-selected-' + t);
    frmRecalc();
}

// ── Type bourse ───────────────────────────────────────────────────
function frmSetBourse(b) {
    _bourse = b;
    document.getElementById('tb_' + b).checked = true;
    ['BE','NB'].forEach(function(x) {
        document.getElementById('bc' + x).classList.remove('selected-be','selected-nb');
    });
    document.getElementById('bc' + b).classList.add(b === 'BE' ? 'selected-be' : 'selected-nb');
    frmRecalc();
}

function updateNBDesc() {
    var el = document.getElementById('nb_desc'); if (!el) return;
    var isLicFA = (_niveau === 'Licence' || _niveau === 'FA');
    el.innerHTML = 'Inscription : 95 000 FCFA<br>Mensualité : ' + (isLicFA ? '35 000' : '30 000') + ' FCFA';
}

// ── Recalcul ─────────────────────────────────────────────────────
function frmRecalc() {
    var nbMois = parseInt(document.getElementById('fld_nb_mois').value) || 9;
    var isPAT  = (_faCode === 'FA-PAT');

    if (!isPAT && (!_bourse || !_niveau)) {
        document.getElementById('frm_recap').classList.add('d-none'); return;
    }

    var t = calcTarif(_niveau, _bourse || 'NB', nbMois, _faCode);

    document.getElementById('fld_frais_inscription').value = t.inscription;
    document.getElementById('fld_mensualite').value        = t.mensualite;

    if (_typeI === 'mensualite') {
        document.getElementById('recapScol').classList.add('d-none');
        document.getElementById('recapMens').classList.remove('d-none');
        document.getElementById('r_mens_seule').textContent = frmFmt(t.mensualite);
        document.getElementById('fld_montant_verse').placeholder = frmFmt(t.mensualite);
    } else {
        document.getElementById('recapScol').classList.remove('d-none');
        document.getElementById('recapMens').classList.add('d-none');
        document.getElementById('r_inscr').textContent = frmFmt(t.inscription);
        document.getElementById('r_scol').textContent  = frmFmt(t.mensualite) + ' × ' + nbMois + 'm = ' + frmFmt(t.mensualite * nbMois);
        document.getElementById('r_total').textContent = frmFmt(t.total);
        document.getElementById('fld_montant_verse').placeholder = frmFmt(t.inscription);
    }
    document.getElementById('frm_recap').classList.remove('d-none');
}

document.getElementById('fld_nb_mois').addEventListener('input', frmRecalc);
frmSetType('inscription');
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
