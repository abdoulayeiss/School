<?php
$pageTitle = 'Bulletins de Notes';
$pageKey   = 'bulletins';
require_once __DIR__ . '/../../views/layouts/main.php';

$db = Database::getInstance()->getConnection();

// ── Filtres ────────────────────────────────────────────────────
$classeRaw = $_GET['classe']  ?? '';
$isFa      = str_starts_with($classeRaw, 'fa_');
$classeId  = $isFa ? 0 : (int)$classeRaw;
$faId      = $isFa ? (int)substr($classeRaw, 3) : 0;
$studentId = (int)($_GET['student'] ?? 0);
$semestre  = (int)($_GET['semestre'] ?? 1); // 1 ou 2 (relatif) — défaut: 1er semestre

// ── Listes pour les selects ────────────────────────────────────
$classes = $db->query("
    SELECT c.id, c.nom, c.niveau AS classe_niveau, c.filiere_id,
           f.niveau AS filiere_type, f.nom AS filiere_nom, f.code AS filiere_code
    FROM classes c
    LEFT JOIN filieres f ON f.id = c.filiere_id
    WHERE c.annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY FIELD(f.niveau,'BTS','CAP','Licence','Master'), c.nom
")->fetchAll(PDO::FETCH_ASSOC);

$faList = $db->query("SELECT id, code, intitule FROM formations_accelerees WHERE is_active=1 ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);

// ── Étudiants ─────────────────────────────────────────────────
$students   = [];
$classeInfo = null;

if ($isFa && $faId) {
    $stmt = $db->prepare("SELECT id, matricule, nom, prenom FROM students WHERE formation_id=? AND is_active=1 ORDER BY nom,prenom");
    $stmt->execute([$faId]);
    $students = $stmt->fetchAll();
} elseif ($classeId) {
    $stmt = $db->prepare("SELECT id, matricule, nom, prenom FROM students WHERE classe_id=? AND is_active=1 ORDER BY nom,prenom");
    $stmt->execute([$classeId]);
    $students = $stmt->fetchAll();
    foreach ($classes as $c) {
        if ((int)$c['id'] === $classeId) { $classeInfo = $c; break; }
    }
}

// ── Données bulletin ───────────────────────────────────────────
$bulletin  = [];
$absences  = [];
$student   = null;
$classeNiv = $classeInfo ? (int)$classeInfo['classe_niveau'] : 0;
$deptNom   = '';
$semBase   = 0;

if ($studentId && $classeInfo) {
    $stmt = $db->prepare("SELECT matricule, nom, prenom, sexe, date_naissance, lieu_naissance, type_cours FROM students WHERE id=?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    // Département (Domaine)
    $stmt = $db->prepare("SELECT d.nom FROM departements d JOIN filieres f ON f.departement_id=d.id WHERE f.id=?");
    $stmt->execute([$classeInfo['filiere_id']]);
    $dept    = $stmt->fetch(PDO::FETCH_ASSOC);
    $deptNom = $dept ? $dept['nom'] : 'Sciences de Gestion';

    // Toujours charger les DEUX semestres pour le récap
    $semBase = ($classeNiv - 1) * 2 + 1;
    $inList  = $semBase . ',' . ($semBase + 1);

    $stmt = $db->prepare("
        SELECT ue.id AS ue_id, ue.code AS ue_code, ue.libelle AS ue_libelle,
               ue.credits AS ue_credits, ue.semestre,
               m.id AS mat_id, m.code AS mat_code, m.libelle AS mat_libelle,
               m.coefficient,
               n.note_cc, n.note_examen, n.note_rattrapage, n.note_finale
        FROM unites_enseignement ue
        JOIN matieres m ON m.ue_id = ue.id
        LEFT JOIN notes n ON n.matiere_id = m.id
            AND n.student_id = ?
            AND n.annee_scolaire = ?
            AND n.semestre = ue.semestre
        WHERE ue.filiere_id = ?
          AND ue.semestre IN ($inList)
        ORDER BY ue.semestre, ue.code, m.code
    ");
    $stmt->execute([$studentId, ANNEE_SCOLAIRE_ACTIVE, $classeInfo['filiere_id']]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $s = $r['semestre'];
        $u = $r['ue_id'];
        if (!isset($bulletin[$s])) $bulletin[$s] = [];
        if (!isset($bulletin[$s][$u])) {
            $bulletin[$s][$u] = [
                'code'     => $r['ue_code'],
                'libelle'  => $r['ue_libelle'],
                'credits'  => (int)$r['ue_credits'],
                'matieres' => [],
            ];
        }
        $bulletin[$s][$u]['matieres'][] = [
            'code'        => $r['mat_code'],
            'libelle'     => $r['mat_libelle'],
            'coef'        => (float)$r['coefficient'],
            'note_cc'     => $r['note_cc'],
            'note_examen' => $r['note_examen'],
            'note_rat'    => $r['note_rattrapage'],
            'note_fin'    => $r['note_finale'],
        ];
    }

    // Absences par semestre
    $stmtAbs = $db->prepare("
        SELECT semestre, nb_heures_justifiees, nb_heures_injustifiees
        FROM absences
        WHERE student_id=? AND annee_scolaire=?
    ");
    $stmtAbs->execute([$studentId, ANNEE_SCOLAIRE_ACTIVE]);
    $absRaw = $stmtAbs->fetchAll(PDO::FETCH_ASSOC);
    $absences = [];
    foreach ($absRaw as $a) {
        $absences[$a['semestre']] = [
            'just'   => (float)$a['nb_heures_justifiees'],
            'injust' => (float)$a['nb_heures_injustifiees'],
        ];
    }
}

// ── Fonctions ──────────────────────────────────────────────────
function calcMoyUE(array $matieres): array {
    $sum = 0; $totCoef = 0;
    foreach ($matieres as $m) {
        $note     = (float)($m['note_fin'] ?? 0);
        $sum     += $note * $m['coef'];
        $totCoef += $m['coef'];
    }
    return [
        'moy'     => $totCoef > 0 ? round($sum / $totCoef, 2) : null,
        'sumPond' => $sum,
        'totCoef' => $totCoef,
        'complet' => true,
    ];
}

function mention(float $m): string {
    if ($m >= 16) return 'Très Bien';
    if ($m >= 14) return 'Bien';
    if ($m >= 12) return 'Assez Bien';
    if ($m >= 10) return 'Passable';
    return 'Insuffisant';
}

function nf(float $v, int $dec = 2): string {
    return number_format($v, $dec, ',', ' ');
}

// ── Pré-calcul stats par semestre ──────────────────────────────
$semStats = [];
foreach ($bulletin as $sem => $ues) {
    $semCoef = 0; $semNote = 0; $semCredits = 0; $semCreditsVal = 0; $uesFailed = false;
    foreach ($ues as $ue) {
        $calc = calcMoyUE($ue['matieres']);
        $semCoef    += $calc['totCoef'];
        $semNote    += $calc['sumPond'];
        $semCredits += $ue['credits'];
        if ($calc['moy'] !== null && $calc['moy'] >= 10) {
            $semCreditsVal += $ue['credits'];
        } elseif ($calc['moy'] !== null && $calc['moy'] < 10) {
            $uesFailed = true;
        }
    }
    $moy = $semCoef > 0 ? round($semNote / $semCoef, 2) : null;
    $semStats[$sem] = [
        'moy'         => $moy,
        'credits'     => $semCredits,      // total UE credits du semestre
        'creditsVal'  => $semCreditsVal,   // crédits réellement validés
        'totCoef'     => $semCoef,
        'totNote'     => $semNote,
        'valide'      => $moy !== null && $moy >= 10 && !$uesFailed,
        'uesFailed'   => $uesFailed,
    ];
}

// Moyennes globales
$totalNote    = array_sum(array_column($semStats, 'totNote'));
$totalCoef    = array_sum(array_column($semStats, 'totCoef'));
$totalCredits = array_sum(array_column($semStats, 'credits'));
$moyGen       = $totalCoef > 0 ? round($totalNote / $totalCoef, 2) : null;
$admis        = $moyGen !== null && $moyGen >= 10 && !in_array(false, array_column($semStats, 'valide'), true);

// Toujours afficher les DEUX semestres
$allSems    = array_keys($bulletin);
$semsToShow = $allSems;

// Label badge
$semLabel = 'Année ' . ANNEE_SCOLAIRE_ACTIVE;
?>

<style>
@page { size: A4 portrait; margin: 8mm 0; }

/* ── Police Times New Roman + indentation globale ── */
.bul-wrap, .bul-wrap * {
    font-family: 'Times New Roman', Times, serif !important;
}
.bul-wrap {
    padding-left: 30px;
    padding-right: 30px;
}

/* ── Onglets semestres ─────────────────────── */
.bul-tab-btn {
    border: 2px solid #1e3a5f; background: #fff; color: #1e3a5f;
    padding: 7px 20px; border-radius: 6px; font-weight: 600;
    font-size: .84rem; cursor: pointer; transition: all .15s;
}
.bul-tab-btn:hover { background: #e8edf5; }
.bul-tab-btn.active { background: #1e3a5f; color: #fff; }

@media print {
    .no-print        { display: none !important; }
    .bul-page        { display: block !important; }
    .bul-print-hide  { display: none !important; }
    html, body       { margin: 0 !important; padding: 0 !important; background: #fff !important; }
    body             { font-size: 6pt !important; }
    #main-content    {
        margin: 0 !important;
        margin-top: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        left: 0 !important;
        position: static !important;
    }
    .bul-wrap        { width: 175mm !important; max-width: 175mm !important; margin: 0 auto !important; padding: 0 !important; page-break-inside: avoid; }

    /* En-tête */
    .bul-hdr-tbl td         { padding: 1px 4px !important; font-size: 6pt !important; }
    .bul-logo-cell          { padding: 3px !important; }
    .bul-logo-cell img      { height: 44px !important; }
    .bul-badge-title        { font-size: .72rem !important; }
    .bul-badge-sem          { font-size: .65rem !important; }

    /* Mention */
    .bul-mention-tbl td     { padding: 1px 4px !important; font-size: 5.5pt !important; }

    /* Notes */
    .bul-notes-tbl          { font-size: 5.5pt !important; }
    .bul-notes-tbl th,
    .bul-notes-tbl td       { padding: 1px 2px !important; line-height: 1.2 !important; }
    .ue-hdr td              { padding: 2px 5px !important; font-size: 5.5pt !important; }

    /* Récap / Sem */
    .bul-sem-tbl td         { padding: 1px 4px !important; font-size: 5.5pt !important; }
    .bul-recap-tbl th,
    .bul-recap-tbl td       { padding: 1px 2px !important; font-size: 5pt !important; }

    /* Décision / Légende */
    .bul-decision           { padding: 3px 8px !important; font-size: 6pt !important; }
    .bul-legende            { font-size: 5pt !important; padding: 2px 6px !important; }

    /* Signature */
    .bul-signature-wrap     { margin-top: 4px !important; }

    .bul-wrap.mb-4          { margin-bottom: 0 !important; }
}

/* ── En-tête ───────────────────────────────── */
.bul-hdr-tbl { width: 100%; border-collapse: collapse; border: 1.5px solid #1e3a5f; }
.bul-hdr-tbl td { border: none; padding: 2px 6px; font-size: .78rem; vertical-align: middle; }
.bul-hdr-tbl .lbl { font-weight: 600; background: #fff; color: #374151; width: 22%; font-size: .74rem; }
.bul-logo-cell {
    text-align: center; width: 17%; background: #fff; padding: 5px !important;
    border-right: 2px solid #1e3a5f !important;
}
.bul-badge-cell {
    text-align: center; background: #1e3a5f; color: #fff;
    width: 17%; vertical-align: middle; padding: 5px !important;
    border-left: 2px solid #1e3a5f !important;
}
.bul-badge-title { font-size: .92rem; font-weight: 800; line-height: 1.3; }
.bul-badge-sem   { font-size: .82rem; font-weight: 600; margin-top: 4px; opacity: .9; }

/* ── Domaine / Mention / Grade ─────────────── */
.bul-mention-tbl { width: 100%; border-collapse: collapse; border: 1.5px solid #1e3a5f; border-top: none; }
.bul-mention-tbl td {
    border: 1px solid #9ca3af; padding: 3px 6px; text-align: center;
    font-size: .75rem; width: 25%;
}
.bul-mention-tbl .lbl { font-size: .68rem; font-weight: 700; color: #6b7280; text-transform: uppercase; display: block; }
.bul-mention-tbl .val { font-weight: 700; color: #1e3a5f; display: block; margin-top: 2px; }

/* ── Table des notes ───────────────────────── */
.bul-notes-tbl { width: 100%; border-collapse: collapse; border: 1.5px solid #1e3a5f; border-top: none; font-size: .76rem; }
.bul-notes-tbl th, .bul-notes-tbl td { border: 1px solid #9ca3af; padding: 3px 5px; vertical-align: middle; }
.bul-notes-tbl thead th {
    background: #1e3a5f; color: #fff; text-align: center;
    font-size: .71rem; font-weight: 700; line-height: 1.3;
}
.bul-notes-tbl thead th.left { text-align: left; }

/* UE header row */
.ue-hdr td {
    background: #e5e7eb; font-weight: 700; font-size: .75rem;
    text-transform: uppercase; padding: 4px 8px; color: #111827;
    border-top: 2px solid #6b7280 !important;
}

/* EC rows */
.ec-row td { background: #fff; }
.ec-row td.num { text-align: center; font-weight: 600; }
.ec-row td.ec-name { font-size: .72rem; }

/* Sous-total UE */
.ue-subtotal td {
    background: #374151; color: #fff;
    font-weight: 700; font-size: .73rem; text-align: center;
}
.ue-subtotal td.empty { background: #4b5563; }

/* ── Tableau récap semestres ───────────────── */
.bul-sem-tbl { width: 100%; border-collapse: collapse; border: 1.5px solid #1e3a5f; border-top: none; }
.bul-sem-tbl td { border: 1px solid #9ca3af; padding: 4px 8px; font-size: .78rem; vertical-align: middle; }
.bul-sem-tbl .shdr { background: #1e3a5f; color: #fff; font-weight: 700; text-align: center; }
.bul-sem-tbl .slbl { background: #f9fafb; font-size: .72rem; font-weight: 600; color: #6b7280; }
.bul-sem-tbl .sval { font-weight: 700; text-align: center; }

/* ── Décision ──────────────────────────────── */
.bul-decision {
    border: 1.5px solid #1e3a5f; border-top: none;
    padding: 5px 12px; font-size: .8rem; font-weight: 600; background: #f0f4ff;
}

/* ── Récap UE ──────────────────────────────── */
.bul-recap-tbl { width: 100%; border-collapse: collapse; font-size: .65rem; table-layout: fixed; }
.bul-recap-tbl th, .bul-recap-tbl td { border: 1px solid #9ca3af; padding: 1px 2px; text-align: center; overflow: hidden; white-space: nowrap; }
.bul-recap-tbl thead .rtitle { background: #374151; color: #fff; font-weight: 700; font-size: .65rem; }
.bul-recap-tbl thead .rhead  { background: #6b7280; color: #fff; font-size: .6rem; width: 28px; }
.bul-recap-tbl tbody .rlbl   { text-align: left; font-weight: 600; background: #f9fafb; font-size: .62rem; width: 68px; }

/* ── Badges ────────────────────────────────── */
.badge-val  { background: #16a34a; color: #fff; padding: 1px 7px; border-radius: 3px; font-size: .68rem; font-weight: 700; }
.badge-nval { background: #dc2626; color: #fff; padding: 1px 7px; border-radius: 3px; font-size: .68rem; font-weight: 700; }

/* ── Légende ───────────────────────────────── */
.bul-legende {
    font-size: .66rem; color: #4b5563;
    border: 1px solid #d1d5db; padding: 4px 10px; margin-top: 4px;
    line-height: 1.8;
}
</style>

<?= renderFlash() ?>

<!-- ── Filtres (no-print) ────────────────────────────────────── -->
<div class="card mb-4 no-print">
    <div class="card-body py-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">
                    <i class="bi bi-building me-1 text-primary"></i>Classe
                </label>
                <select name="classe" class="form-select" onchange="this.form.submit()">
                    <option value="">— Sélectionner une classe —</option>
                    <?php
                    $classesByType = [];
                    foreach ($classes as $c) $classesByType[$c['filiere_type'] ?: 'Autre'][] = $c;
                    foreach ($classesByType as $type => $list): ?>
                    <optgroup label="── <?= $type ?> ──">
                        <?php foreach ($list as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (!$isFa && $classeId===$c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                    <?php if (!empty($faList)): ?>
                    <optgroup label="── Formations Accélérées ──">
                        <?php foreach ($faList as $fa): ?>
                        <option value="fa_<?= $fa['id'] ?>" <?= ($isFa && $faId===$fa['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($fa['intitule']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
            </div>


            <?php if ($studentId): ?>
            <div class="col-md-auto">
                <a href="?classe=<?= htmlspecialchars($classeRaw) ?>"
                   class="btn btn-outline-secondary rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i>Retour à la liste
                </a>
            </div>
            <?php endif; ?>
            <input type="hidden" name="student" value="<?= $studentId ?>">
        </form>
    </div>
</div>

<!-- ── Liste étudiants ───────────────────────────────────────── -->
<?php if (($classeId || ($isFa && $faId)) && !$studentId && !empty($students)): ?>
<div class="card shadow-sm no-print">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <h6 class="fw-bold mb-0">
            <i class="bi bi-people-fill me-2 text-primary"></i>
            <?= htmlspecialchars($classeInfo['nom'] ?? 'Étudiants') ?>
            <?php if ($classeInfo): ?>
            <span class="text-muted fw-normal fs-6 ms-1">— <?= htmlspecialchars($classeInfo['filiere_nom']) ?></span>
            <?php endif; ?>
        </h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
            <i class="bi bi-person me-1"></i><?= count($students) ?> étudiant<?= count($students)>1?'s':'' ?>
        </span>
    </div>
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            <?php foreach ($students as $i => $s): ?>
            <a href="?classe=<?= htmlspecialchars($classeRaw) ?>&student=<?= $s['id'] ?>&semestre=1"
               class="list-group-item list-group-item-action d-flex align-items-center justify-content-between px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted" style="font-size:.75rem;width:24px;text-align:right"><?= $i+1 ?></span>
                    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-white"
                         style="width:36px;height:36px;background:#2563eb;font-size:.85rem;flex-shrink:0">
                        <?= mb_strtoupper(mb_substr($s['prenom'],0,1).mb_substr($s['nom'],0,1)) ?>
                    </div>
                    <div>
                        <div class="fw-semibold"><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></div>
                        <code class="text-muted" style="font-size:.75rem"><?= htmlspecialchars($s['matricule']) ?></code>
                    </div>
                </div>
                <span class="text-primary" style="font-size:.8rem">
                    Voir le bulletin <i class="bi bi-chevron-right ms-1"></i>
                </span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php elseif (($classeId || ($isFa && $faId)) && !$studentId && empty($students)): ?>
<div class="alert alert-warning no-print">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>Aucun étudiant actif dans cette classe.
</div>

<?php elseif (!$classeId && !($isFa && $faId)): ?>
<div class="card shadow-sm no-print">
    <div class="card-body text-center py-5">
        <i class="bi bi-journals text-muted" style="font-size:3.5rem;opacity:.3"></i>
        <h5 class="mt-3 fw-semibold text-muted">Bulletins de notes</h5>
        <p class="text-muted mb-0">Sélectionnez une classe pour afficher les étudiants.</p>
    </div>
</div>
<?php endif; ?>

<?php if ($studentId && $student && !empty($bulletin)): ?>

<!-- ══════════════════════════════════════════════════════════
     BULLETINS — avec onglets semestre + téléchargement PDF
══════════════════════════════════════════════════════════ -->

<!-- Barre d'onglets + actions (no-print) -->
<div class="no-print d-flex align-items-center justify-content-between mb-3 gap-2 flex-wrap">
    <!-- Onglets semestres -->
    <div class="d-flex gap-2">
        <?php foreach ($semsToShow as $bIdx => $semShow): if (!isset($bulletin[$semShow])) continue; ?>
        <button id="tab-btn-<?= $semShow ?>"
                class="bul-tab-btn <?= $bIdx === 0 ? 'active' : '' ?>"
                onclick="showBulletin(<?= $semShow ?>)">
            <i class="bi bi-journal-text me-1"></i>Semestre <?= $semShow ?>
        </button>
        <?php endforeach; ?>
    </div>
    <!-- Actions -->
    <div class="d-flex gap-2">
        <button class="btn btn-outline-secondary rounded-pill px-3" onclick="printCurrentBulletin()" title="Imprimer">
            <i class="bi bi-printer me-1"></i>Imprimer
        </button>
        <button id="btn-pdf" class="btn btn-success rounded-pill px-3" onclick="downloadPDF()">
            <i class="bi bi-file-earmark-pdf me-1"></i>Télécharger PDF
        </button>
    </div>
</div>

<?php foreach ($semsToShow as $bIdx => $semShow):
    if (!isset($bulletin[$semShow])) continue;
    $uesShow  = $bulletin[$semShow];
    $stat     = $semStats[$semShow] ?? ['moy' => null, 'credits' => 0, 'valide' => false];
    $semMoy   = $stat['moy'];
    $semAdmis = $stat['valide'];
    $semOrdinal = ($bIdx === 0) ? '1<sup>er</sup>' : '2<sup>ème</sup>';
    $semLabelBadge = 'Semestre ' . $semShow;
    $isLastSemClass = ($bIdx === count($semsToShow) - 1 && count($semsToShow) > 1) ? 'bul-last-sem' : '';
?>

<div id="bul-page-<?= $semShow ?>" class="bul-page bul-wrap mb-4 <?= $isLastSemClass ?>"
     style="max-width:900px;margin-left:auto;margin-right:auto;margin-top:30px;<?= $bIdx > 0 ? 'display:none' : '' ?>"
     data-sem="<?= $semShow ?>"
     data-filename="Bulletin_<?= urlencode($student['nom'].'_'.$student['prenom']) ?>_S<?= $semShow ?>_<?= ANNEE_SCOLAIRE_ACTIVE ?>"
     data-print-onepage="1">

    <!-- ── En-tête ─────────────────────────────────────────── -->
    <table class="bul-hdr-tbl">
        <tr>
            <td class="bul-logo-cell" rowspan="6">
                <img src="/school_app/IMG/Logo officiel.jpg" alt="ISDB"
                     style="height:42px;object-fit:contain;display:block;margin:0 auto 2px">
                <div style="font-size:.56rem;font-weight:800;color:#1e3a5f;text-transform:uppercase;line-height:1.2">
                    Institut Supérieur<br>Dakar Banlieue
                </div>
                <div style="font-size:.5rem;color:#6b7280;margin-top:2px;line-height:1.4">
                    Agrément<br>
                    Arrêté N°007197/MESRI<br>
                    N°0091/AG/MESUCUR/DES/DFS
                </div>
            </td>
            <td class="lbl">Année académique :</td>
            <td><?= htmlspecialchars(ANNEE_SCOLAIRE_ACTIVE) ?></td>
            <td class="bul-badge-cell" rowspan="6">
                <div class="bul-badge-title">Bulletin de notes</div>
                <div class="bul-badge-sem"><?= $semLabelBadge ?></div>
            </td>
        </tr>
        <tr>
            <td class="lbl">Matricule :</td>
            <td><strong style="font-family:monospace"><?= htmlspecialchars($student['matricule'] ?? '') ?></strong></td>
        </tr>
        <tr>
            <td class="lbl">Prénom et nom :</td>
            <td><strong><?= htmlspecialchars($student['prenom'].' '.$student['nom']) ?></strong></td>
        </tr>
        <tr>
            <td class="lbl">Sexe :</td>
            <td><?= $student['sexe'] === 'F' ? 'Féminin' : 'Masculin' ?></td>
        </tr>
        <tr>
            <td class="lbl">Date et lieu de naissance :</td>
            <td>
                <?php
                $dn = $student['date_naissance'] ? date('d/m/Y', strtotime($student['date_naissance'])) : '—';
                $ln = htmlspecialchars($student['lieu_naissance'] ?? '');
                echo $dn . ($ln ? ' à ' . $ln : '');
                ?>
            </td>
        </tr>
        <tr>
            <td class="lbl">Absences :</td>
            <td>
                <?php
                $abs = $absences[$semShow] ?? null;
                if ($abs):
                    $tot = $abs['just'] + $abs['injust'];
                ?>
                <span style="color:#b45309;font-weight:600">
                    <?= number_format($tot, 1, ',', '') ?>h au total
                </span>
                &mdash;
                <span style="font-size:.78rem">
                    Justifiées : <strong><?= number_format($abs['just'], 1, ',', '') ?>h</strong>
                    &nbsp;/&nbsp;
                    Injustifiées : <strong style="color:#dc2626"><?= number_format($abs['injust'], 1, ',', '') ?>h</strong>
                </span>
                <?php else: ?>
                <span style="color:#9ca3af;font-style:italic;font-size:.78rem">Non renseignées</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <!-- ── Domaine / Mention / Spécialité / Grade ───────────── -->
    <?php
    $filiereNom = $classeInfo['filiere_nom'];
    // Mention / Spécialité selon la filière
    // Nom réel en DB : "BTS/Licence Marketing et Communication Digitale"
    if (stripos($filiereNom, 'Marketing') !== false && stripos($filiereNom, 'Communication') !== false) {
        $mentionLabel    = 'Marketing Communication';
        $specialiteLabel = 'Marketing Communication Digital';
    } else {
        // Mention = département (plus général), Spécialité = filière (plus spécifique)
        $mentionLabel    = $deptNom;
        $specialiteLabel = $filiereNom;
    }
    ?>
    <table class="bul-mention-tbl">
        <tr>
            <td>
                <span class="lbl">Domaine</span>
                <span class="val"><?= htmlspecialchars($deptNom) ?></span>
            </td>
            <td>
                <span class="lbl">Mention</span>
                <span class="val"><?= htmlspecialchars($mentionLabel) ?></span>
            </td>
            <td>
                <span class="lbl">Spécialité</span>
                <span class="val"><?= htmlspecialchars($specialiteLabel) ?></span>
            </td>
            <td>
                <span class="lbl">Grade</span>
                <span class="val"><?= htmlspecialchars($classeInfo['filiere_type']) ?> <?= $classeNiv ?></span>
            </td>
        </tr>
    </table>

    <!-- ── Table des notes ─────────────────────────────────── -->
    <table class="bul-notes-tbl">
        <thead>
            <tr>
                <th class="left" style="width:30%">Éléments Constitutifs (EC)</th>
                <th style="width:7%">MCC<br><small style="font-weight:400">40%</small></th>
                <th style="width:7%">Examen<br><small style="font-weight:400">60%</small></th>
                <th style="width:7%">Moy EC</th>
                <th style="width:6%">Coef<br>EC</th>
                <th style="width:8%">Moy.<br>× Coef</th>
                <th style="width:6%">Crédit</th>
                <th style="width:9%">Moy UE</th>
                <th style="width:12%">Appréciation</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($uesShow as $ueId => $ue):
            $calc   = calcMoyUE($ue['matieres']);
            $moyUE  = $calc['moy'];
            $sumP   = $calc['sumPond'];
            $valide = $moyUE !== null && $moyUE >= 10;
        ?>
            <!-- En-tête UE -->
            <tr class="ue-hdr">
                <td colspan="9"><?= htmlspecialchars($ue['code'].' — '.$ue['libelle']) ?></td>
            </tr>
            <!-- Matières -->
            <?php foreach ($ue['matieres'] as $mat):
                $cc   = nf((float)($mat['note_cc']     ?? 0));
                $exam = nf((float)($mat['note_examen'] ?? 0));
                $fin  = (float)($mat['note_fin']  ?? 0);
                $pond = nf($fin * $mat['coef']);
            ?>
            <tr class="ec-row">
                <td class="ec-name"><?= htmlspecialchars($mat['libelle']) ?></td>
                <td class="num"><?= $cc ?></td>
                <td class="num"><?= $exam ?></td>
                <td class="num"><?= nf($fin) ?></td>
                <td class="num"><?= nf($mat['coef']) ?></td>
                <td class="num"><?= $pond ?></td>
                <td class="num"></td>
                <td class="num"></td>
                <td style="text-align:center">
                    <?php if ($fin > 0): ?>
                    <span class="<?= $fin >= 10 ? 'badge-val' : 'badge-nval' ?>" style="font-size:.62rem;padding:1px 5px">
                        <?= $fin >= 10 ? 'Validé' : 'Non validé' ?>
                    </span>
                    <?php else: echo '—'; endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>

            <!-- Sous-total UE -->
            <tr class="ue-subtotal">
                <td class="empty" colspan="5" style="text-align:left;font-style:italic;padding-left:8px">
                    Sous-total <?= htmlspecialchars($ue['code']) ?>
                </td>
                <td><?= nf($sumP) ?></td>
                <td><?= $ue['credits'] ?></td>
                <td><?= $moyUE !== null ? nf($moyUE, 3) : '—' ?></td>
                <td style="text-align:center">
                    <?php if ($moyUE !== null): ?>
                    <span class="<?= $valide ? 'badge-val' : 'badge-nval' ?>" style="font-size:.68rem;padding:1px 7px">
                        <?= $valide ? 'Validé' : 'Non validé' ?>
                    </span>
                    <?php else: echo '—'; endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- ── Récap du semestre (toujours visible) ───────────── -->
    <table class="bul-sem-tbl">
        <tr>
            <td class="shdr">Semestre <?= $semShow ?></td>
            <td class="slbl">Crédits</td>
            <td class="sval"><?= $stat['credits'] ?> cr</td>
            <td class="slbl">Moyenne</td>
            <td class="sval" style="font-weight:800;font-size:.9rem;color:<?= $semAdmis ? '#16a34a' : '#dc2626' ?>">
                <?= $semMoy !== null ? nf($semMoy) : '—' ?>/20
            </td>
            <td class="slbl">Résultat</td>
            <td class="sval">
                <span class="<?= $semAdmis ? 'badge-val' : 'badge-nval' ?>" style="font-size:.72rem;padding:1px 8px">
                    <?= $semAdmis ? 'Validé' : 'Non validé' ?>
                </span>
            </td>
        </tr>
    </table>

    <!-- ── Récap UE du semestre ────────────────────────────── -->
    <?php
    // Pour le récap, si S2 : afficher S1 ET S2 côte à côte ; sinon juste ce semestre
    $isLastSem = !empty($isLastSemClass);
    $reCapSems = $isLastSem ? $semsToShow : [$semShow];
    $recapIdx  = 0;
    ?>
    <div style="display:flex;gap:0;margin-top:4px">
    <?php foreach ($reCapSems as $rSem):
        if (!isset($bulletin[$rSem])) continue;
        $rUes = $bulletin[$rSem];
        $recapIdx++;
        $rOrd = $recapIdx === 1 ? '1<sup>er</sup>' : '2<sup>ème</sup>';
    ?>
    <div style="flex:1;min-width:0">
        <table class="bul-recap-tbl">
            <thead>
                <tr>
                    <th class="rtitle" colspan="<?= count($rUes) + 1 ?>">
                        Récap du <?= $rOrd ?> semestre
                    </th>
                </tr>
                <tr>
                    <th class="rhead" style="text-align:left">UE</th>
                    <?php $i = 1; foreach ($rUes as $ue): ?>
                    <th class="rhead">UE <?= $i++ ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="rlbl">Moyennes</td>
                    <?php foreach ($rUes as $ue):
                        $c = calcMoyUE($ue['matieres']); ?>
                    <td><?= $c['moy'] !== null ? nf($c['moy']) : '—' ?></td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="rlbl">Validations</td>
                    <?php foreach ($rUes as $ue):
                        $c = calcMoyUE($ue['matieres']);
                        $v = $c['moy'] !== null && $c['moy'] >= 10; ?>
                    <td>
                        <span class="<?= $v ? 'badge-val' : 'badge-nval' ?>"
                              style="font-size:.58rem;padding:0 4px">
                            <?= $v ? '✓' : '✗' ?>
                        </span>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <td class="rlbl">Crédits obtenus</td>
                    <?php foreach ($rUes as $ue):
                        $c = calcMoyUE($ue['matieres']);
                        $v = $c['moy'] !== null && $c['moy'] >= 10; ?>
                    <td><?= $v ? $ue['credits'] : '0' ?>,00</td>
                    <?php endforeach; ?>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endforeach; // recap sems ?>
    </div>

    <?php if ($isLastSem): ?>
    <!-- ── Bilan annuel (60 crédits) ─────────────────────── -->
    <?php
    $creditsS1   = $semStats[$semsToShow[0]]['creditsVal'] ?? 0;
    $creditsS2   = $semStats[$semsToShow[1]]['creditsVal'] ?? 0;
    $creditsTotal = $creditsS1 + $creditsS2;
    $moyS1       = $semStats[$semsToShow[0]]['moy']      ?? null;
    $moyS2       = $semStats[$semsToShow[1]]['moy']      ?? null;
    $anneeValidee = $admis; // moy >= 10 + tous sems validés
    $creditsCibles = 60;
    ?>
    <table class="bul-sem-tbl" style="margin-top:4px">
        <tr>
            <td class="shdr" colspan="8" style="text-align:left;font-size:.75rem;padding:2px 6px">
                BILAN ANNUEL — <?= ANNEE_SCOLAIRE_ACTIVE ?>
            </td>
        </tr>
        <tr>
            <td class="slbl" style="font-size:.7rem">S<?= $semsToShow[0] ?> Moy.</td>
            <td class="sval" style="color:<?= ($semStats[$semsToShow[0]]['valide'] ?? false) ? '#16a34a' : '#dc2626' ?>;font-size:.78rem">
                <?= $moyS1 !== null ? nf($moyS1) : '—' ?>/20
            </td>
            <td class="slbl" style="font-size:.7rem">S<?= $semsToShow[1] ?> Moy.</td>
            <td class="sval" style="color:<?= ($semStats[$semsToShow[1]]['valide'] ?? false) ? '#16a34a' : '#dc2626' ?>;font-size:.78rem">
                <?= $moyS2 !== null ? nf($moyS2) : '—' ?>/20
            </td>
            <td class="slbl" style="font-size:.7rem">Moy. Générale</td>
            <td class="sval" style="font-weight:800;font-size:.85rem;color:<?= $admis ? '#16a34a' : '#dc2626' ?>">
                <?= $moyGen !== null ? nf($moyGen) : '—' ?>/20
            </td>
            <td class="slbl" style="font-size:.7rem">Crédits obtenus</td>
            <td class="sval" style="font-weight:800;font-size:.85rem;color:<?= $creditsTotal >= $creditsCibles ? '#16a34a' : '#dc2626' ?>">
                <?= str_pad($creditsTotal, 2, '0', STR_PAD_LEFT) ?> / <?= $creditsCibles ?>
            </td>
        </tr>
    </table>

    <!-- ── Décision annuelle ──────────────────────────────── -->
    <div class="bul-decision" style="font-size:.8rem;padding:3px 10px">
        <strong>Décision :</strong>&nbsp;
        <?php if ($moyGen !== null): ?>
        <span class="<?= $anneeValidee ? 'badge-val' : 'badge-nval' ?>"
              style="font-size:.8rem;padding:2px 12px">
            <?= $anneeValidee ? 'Année validée — Passage en année supérieure' : 'Année non validée — Ajourné(e)' ?>
        </span>
        &nbsp;&mdash; Crédits : <strong><?= $creditsTotal ?>/<?= $creditsCibles ?></strong>
        &mdash; Moy. : <strong><?= nf($moyGen) ?>/20</strong>
        &mdash; <em><?= mention($moyGen) ?></em>
        <?php else: ?>
        Notes incomplètes
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ── Légende ─────────────────────────────────────────── -->
    <div class="bul-legende" style="line-height:1.5">
        <strong>Légende :</strong>
        MCC = Moyenne Contrôles &nbsp;|&nbsp; EC = Élément Constitutif &nbsp;|&nbsp; Moy = Moyenne EC &nbsp;|&nbsp;
        <span class="badge-val" style="font-size:.6rem">✓ Validé</span> ≥ 10/20 &nbsp;|&nbsp;
        <span class="badge-nval" style="font-size:.6rem">✗ Non validé</span> &lt; 10/20
    </div>

    <!-- ── Signature ───────────────────────────────────────── -->
    <div class="bul-signature-wrap" style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:8px">
        <!-- Date à gauche -->
        <div style="font-size:.72rem;color:#374151;padding-bottom:4px;margin-left:40px">
            Fait à Dakar, le <?= date('d/m/Y') ?>
        </div>
        <!-- Directeur à droite -->
        <div style="text-align:center;min-width:200px;font-size:.78rem">
            <div style="height:60px;border-bottom:1px solid #374151;margin-bottom:4px"></div>
            <div style="font-weight:700;font-size:.8rem;color:#1e3a5f">
                Le Directeur des Études
            </div>
        </div>
    </div>

</div><!-- /bul-page -->

<?php endforeach; // fin boucle semestres ?>

<!-- html2pdf.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
// Semestre actif (index DOM)
var _activeSem = null;

function showBulletin(sem) {
    _activeSem = sem;
    document.querySelectorAll('.bul-page').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.bul-tab-btn').forEach(el => el.classList.remove('active'));
    var page = document.getElementById('bul-page-' + sem);
    if (page) page.style.display = '';
    var btn = document.getElementById('tab-btn-' + sem);
    if (btn) btn.classList.add('active');
}

function getActivePage() {
    // La page active est celle dont display n'est pas 'none'
    var pages = document.querySelectorAll('.bul-page');
    for (var i = 0; i < pages.length; i++) {
        if (pages[i].style.display !== 'none') return pages[i];
    }
    return pages[0];
}

function printCurrentBulletin() {
    var inactive = [];
    document.querySelectorAll('.bul-page').forEach(function(p) {
        if (p.style.display === 'none') {
            inactive.push(p);
            p.classList.add('bul-print-hide');
        }
    });

    // Forcer reset du décalage sidebar avant impression
    var main = document.getElementById('main-content');
    var prevMargin = main ? main.style.marginLeft : '';
    var prevPadding = main ? main.style.padding : '';
    if (main) {
        main.style.setProperty('margin-left', '0', 'important');
        main.style.setProperty('margin-top', '0', 'important');
        main.style.setProperty('padding', '0', 'important');
    }
    document.querySelectorAll('.bul-wrap').forEach(function(el) {
        el.style.setProperty('margin-left', 'auto', 'important');
        el.style.setProperty('margin-right', 'auto', 'important');
    });

    window.print();

    setTimeout(function() {
        inactive.forEach(function(p) { p.classList.remove('bul-print-hide'); });
        if (main) {
            main.style.marginLeft = prevMargin;
            main.style.marginTop  = '';
            main.style.padding    = prevPadding;
        }
        document.querySelectorAll('.bul-wrap').forEach(function(el) {
            el.style.marginLeft = '';
            el.style.marginRight = '';
        });
    }, 500);
}

function downloadPDF() {
    var page = getActivePage();
    if (!page) return;
    var filename = page.dataset.filename || 'bulletin.pdf';
    var btnPdf = document.getElementById('btn-pdf');
    btnPdf.disabled = true;
    btnPdf.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Génération...';
    html2pdf().set({
        margin:      [0, 0, 0, 0],
        filename:    filename + '.pdf',
        image:       { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, logging: false, scrollY: 0 },
        jsPDF:       { unit: 'mm', format: 'a4', orientation: 'portrait' }
    }).from(page).save().then(function() {
        btnPdf.disabled = false;
        btnPdf.innerHTML = '<i class="bi bi-file-earmark-pdf me-1"></i>Télécharger PDF';
    });
}
</script>

<?php elseif ($studentId && $classeInfo && empty($bulletin)): ?>
<div class="alert alert-warning no-print">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Aucune matière trouvée pour cette filière. Vérifiez que la maquette a été importée.
</div>
<?php elseif ($studentId && !$classeInfo): ?>
<div class="alert alert-warning no-print">
    <i class="bi bi-exclamation-triangle-fill me-2"></i>
    Les bulletins structurés ne sont disponibles que pour les étudiants en classe académique.
</div>
<?php endif; ?>
