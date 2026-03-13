<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin', 'pedagogie');

$db = Database::getInstance()->getConnection();

// ── Paramètres GET ─────────────────────────────────────────────
$classeId  = (int)($_GET['classe']   ?? 0);
$semestre  = (int)($_GET['semestre'] ?? 0);
$ueId      = (int)($_GET['ue']       ?? 0);
$matiereId = (int)($_GET['matiere']  ?? 0);

// ── Toutes les classes ─────────────────────────────────────────
$classes = $db->query("
    SELECT c.id, c.nom, c.niveau, f.nom AS filiere_nom
    FROM classes c
    JOIN filieres f ON f.id = c.filiere_id
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY f.nom, c.nom
")->fetchAll();

// ── Infos classe sélectionnée ──────────────────────────────────
$classeInfo = null;
if ($classeId) {
    $stmt = $db->prepare("
        SELECT c.id, c.nom, c.niveau, c.filiere_id,
               f.nom AS filiere_nom
        FROM classes c
        JOIN filieres f ON f.id = c.filiere_id
        WHERE c.id = ?
    ");
    $stmt->execute([$classeId]);
    $classeInfo = $stmt->fetch();
}

// ── Semestres disponibles ──────────────────────────────────────
$semestresDispos = [];
if ($classeInfo) {
    $niv     = (int)$classeInfo['niveau'];
    $semBase = ($niv - 1) * 2 + 1;           // L1→1, L2→3, L3→5
    $semestresDispos = [$semBase, $semBase + 1];
    if (!$semestre || !in_array($semestre, $semestresDispos)) {
        $semestre = $semBase;
    }
}

// ── UEs du semestre ────────────────────────────────────────────
$ues = [];
if ($classeInfo && $semestre) {
    $stmt = $db->prepare("
        SELECT id, code, libelle FROM unites_enseignement
        WHERE filiere_id = ? AND semestre = ?
        ORDER BY code
    ");
    $stmt->execute([$classeInfo['filiere_id'], $semestre]);
    $ues = $stmt->fetchAll();
}

// ── Matières de l'UE ──────────────────────────────────────────
$matieres = [];
if ($ueId) {
    $stmt = $db->prepare("SELECT id, code, libelle, coefficient FROM matieres WHERE ue_id = ? ORDER BY code");
    $stmt->execute([$ueId]);
    $matieres = $stmt->fetchAll();
    if (!$matiereId && !empty($matieres)) $matiereId = $matieres[0]['id'];
}

// ── Étudiants de la classe ─────────────────────────────────────
$students = [];
if ($classeId) {
    $stmt = $db->prepare("
        SELECT s.id, s.matricule, s.nom, s.prenom, s.sexe
        FROM students s
        WHERE s.classe_id = ? AND s.is_active = 1
        ORDER BY s.nom, s.prenom
    ");
    $stmt->execute([$classeId]);
    $students = $stmt->fetchAll();
}

// ── Notes existantes pour la matière ──────────────────────────
$notesMap = []; // student_id => note row
if ($classeId && $matiereId && $semestre && !empty($students)) {
    $ids = implode(',', array_column($students, 'id'));
    $stmt = $db->prepare("
        SELECT student_id, note_cc, note_examen, note_rattrapage, note_finale, mention
        FROM notes
        WHERE student_id IN ($ids)
          AND matiere_id = ? AND semestre = ? AND annee_scolaire = ?
    ");
    $stmt->execute([$matiereId, $semestre, ANNEE_SCOLAIRE_ACTIVE]);
    foreach ($stmt->fetchAll() as $n) {
        $notesMap[$n['student_id']] = $n;
    }
}

// ── Infos matière ──────────────────────────────────────────────
$matiereInfo = null;
if ($matiereId) {
    $stmt = $db->prepare("
        SELECT m.*, ue.code AS ue_code, ue.libelle AS ue_libelle
        FROM matieres m JOIN unites_enseignement ue ON ue.id = m.ue_id
        WHERE m.id = ?
    ");
    $stmt->execute([$matiereId]);
    $matiereInfo = $stmt->fetch();
}

// ── Absences existantes pour ce semestre ───────────────────────
$absencesMap = []; // student_id => [just, injust]
if ($classeId && $semestre && !empty($students)) {
    $ids = implode(',', array_column($students, 'id'));
    $rows = $db->prepare("
        SELECT student_id, nb_heures_justifiees, nb_heures_injustifiees
        FROM absences
        WHERE student_id IN ($ids) AND annee_scolaire=? AND semestre=?
    ");
    $rows->execute([ANNEE_SCOLAIRE_ACTIVE, $semestre]);
    foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $absencesMap[$a['student_id']] = [
            'just'   => $a['nb_heures_justifiees'],
            'injust' => $a['nb_heures_injustifiees'],
        ];
    }
}

// ── Stats ──────────────────────────────────────────────────────
$stats = [];
if ($matiereId && !empty($notesMap)) {
    $finals = array_filter(array_column($notesMap, 'note_finale'), fn($n) => $n !== null);
    if (!empty($finals)) {
        $admis = count(array_filter($finals, fn($n) => $n >= 10));
        $total = count($finals);
        $stats = [
            'moyenne' => round(array_sum($finals) / $total, 2),
            'max'     => max($finals),
            'min'     => min($finals),
            'admis'   => $admis,
            'total'   => $total,
            'taux'    => round($admis / $total * 100, 1),
        ];
    }
}

// ── Sauvegarde absences ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_absences'])) {
    $postClasseId = (int)$_POST['classe_id'];
    $postSemestre = (int)$_POST['semestre'];
    $postUeId     = (int)($_POST['ue_id'] ?? 0);
    $ok = 0;
    foreach ($_POST['absences'] as $sid => $vals) {
        $sid    = (int)$sid;
        $just   = max(0, (float)($vals['just']   ?? 0));
        $injust = max(0, (float)($vals['injust'] ?? 0));
        $db->prepare("
            INSERT INTO absences (student_id, annee_scolaire, semestre, nb_heures_justifiees, nb_heures_injustifiees)
            VALUES (?,?,?,?,?)
            ON DUPLICATE KEY UPDATE nb_heures_justifiees=VALUES(nb_heures_justifiees),
                                    nb_heures_injustifiees=VALUES(nb_heures_injustifiees)
        ")->execute([$sid, ANNEE_SCOLAIRE_ACTIVE, $postSemestre, $just, $injust]);
        $ok++;
    }
    setFlash('success', "Absences enregistrées pour $ok étudiant(s).");
    header("Location: {$_SERVER['PHP_SELF']}?classe=$postClasseId&semestre=$postSemestre&ue=$postUeId&matiere=" . (int)($_POST['matiere_id'] ?? 0));
    exit;
}

// ── Suppression d'une note ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_note'])) {
    $delSid      = (int)($_POST['student_id'] ?? 0);
    $delMatId    = (int)($_POST['matiere_id'] ?? 0);
    $delSem      = (int)($_POST['semestre']   ?? 0);
    $delClasseId = (int)($_POST['classe_id']  ?? 0);
    $delUeId     = (int)($_POST['ue_id']      ?? 0);

    try {
        $stmt = $db->prepare("
            DELETE FROM notes
            WHERE student_id = ? AND matiere_id = ? AND semestre = ? AND annee_scolaire = ?
        ");
        $stmt->execute([$delSid, $delMatId, $delSem, ANNEE_SCOLAIRE_ACTIVE]);
        logActivity('DELETE_NOTE', 'notes', $delMatId, "Etudiant:$delSid supprimé");
        setFlash('success', 'Note supprimée avec succès.');
    } catch (Exception $e) {
        setFlash('danger', 'Erreur lors de la suppression : ' . $e->getMessage());
    }

    $redirect = BASE_URL . 'views/pedagogie/grades.php'
              . "?classe=$delClasseId&ue=$delUeId&matiere=$delMatId&semestre=$delSem";
    header("Location: $redirect");
    exit;
}

// ── Sauvegarde POST ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notes'])) {
    $postClasseId  = (int)$_POST['classe_id'];
    $postMatiereId = (int)$_POST['matiere_id'];
    $postSemestre  = (int)$_POST['semestre'];
    $postUeId      = (int)$_POST['ue_id'];
    $ok = $err = 0;

    foreach ($_POST['notes'] as $sid => $d) {
        $sid      = (int)$sid;
        $noteCC   = $d['cc']   !== '' ? min(20, max(0, (float)$d['cc']))   : null;
        $noteExam = $d['exam'] !== '' ? min(20, max(0, (float)$d['exam'])) : null;
        $noteRat  = $d['rat']  !== '' ? min(20, max(0, (float)$d['rat']))  : null;

        $noteFinale = null;
        $mention    = null;
        if ($noteCC !== null && $noteExam !== null) {
            $base       = round($noteCC * 0.4 + $noteExam * 0.6, 2);
            $noteFinale = ($noteRat !== null && $noteRat > $base) ? $noteRat : $base;
            $m          = getMention($noteFinale);
            $mention    = $m['label'];
        }

        try {
            $db->prepare("
                INSERT INTO notes (student_id, matiere_id, annee_scolaire, semestre,
                                   note_cc, note_examen, note_rattrapage, note_finale, mention)
                VALUES (?,?,?,?,?,?,?,?,?)
                ON DUPLICATE KEY UPDATE
                    note_cc=VALUES(note_cc), note_examen=VALUES(note_examen),
                    note_rattrapage=VALUES(note_rattrapage),
                    note_finale=VALUES(note_finale), mention=VALUES(mention)
            ")->execute([
                $sid, $postMatiereId, ANNEE_SCOLAIRE_ACTIVE, $postSemestre,
                $noteCC, $noteExam, $noteRat, $noteFinale, $mention
            ]);
            $ok++;
        } catch (PDOException) { $err++; }
    }

    logActivity('SAVE_NOTES', 'notes', $postMatiereId, "Classe:$postClasseId S$postSemestre — $ok sauvegardées");
    setFlash($err ? 'warning' : 'success', "$ok notes sauvegardées" . ($err ? ", $err erreurs." : '.'));
    header("Location: {$_SERVER['PHP_SELF']}?classe=$postClasseId&ue=$postUeId&matiere=$postMatiereId&semestre=$postSemestre");
    exit;
}

$pageTitle = 'Saisie des Notes';
$pageKey   = 'grades';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══════════════════════════════════════════════════════════════
     FILTRES
════════════════════════════════════════════════════════════════ -->
<div class="card shadow-sm mb-4">
  <div class="card-body py-3">
    <form method="GET" id="filterForm" class="row g-3 align-items-end">

      <!-- Classe -->
      <div class="col-12 col-md-3">
        <label class="form-label small fw-semibold mb-1">
          <i class="bi bi-building me-1 text-primary"></i>Classe
        </label>
        <select name="classe" class="form-select" onchange="this.form.submit()">
          <option value="">— Sélectionner une classe —</option>
          <?php foreach ($classes as $c): ?>
          <option value="<?= $c['id'] ?>" <?= $classeId === $c['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($c['nom']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <?php if ($classeInfo && !empty($semestresDispos)): ?>
      <!-- Semestre -->
      <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold mb-1">Semestre</label>
        <select name="semestre" class="form-select" onchange="this.form.submit()">
          <?php foreach ($semestresDispos as $s): ?>
          <option value="<?= $s ?>" <?= $semestre === $s ? 'selected' : '' ?>>
            Semestre <?= $s ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- UE -->
      <div class="col-12 col-md-3">
        <label class="form-label small fw-semibold mb-1">Unité d'Enseignement</label>
        <select name="ue" class="form-select" onchange="this.form.submit()">
          <option value="">— Choisir une UE —</option>
          <?php foreach ($ues as $u): ?>
          <option value="<?= $u['id'] ?>" <?= $ueId === $u['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($u['code'] . ' — ' . $u['libelle']) ?>
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Matière -->
      <div class="col-12 col-md-3">
        <label class="form-label small fw-semibold mb-1">Matière</label>
        <select name="matiere" class="form-select" <?= empty($matieres) ? 'disabled' : '' ?> onchange="this.form.submit()">
          <option value="">— Choisir une matière —</option>
          <?php foreach ($matieres as $m): ?>
          <option value="<?= $m['id'] ?>" <?= $matiereId === $m['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($m['libelle']) ?> (Coef. <?= $m['coefficient'] ?>)
          </option>
          <?php endforeach; ?>
        </select>
      </div>

      <input type="hidden" name="classe" value="<?= $classeId ?>">
      <?php endif; ?>

    </form>
  </div>
</div>

<?php if (!$classeId): ?>
<!-- ── État initial ────────────────────────────────────────────── -->
<div class="card shadow-sm">
  <div class="card-body text-center py-5">
    <i class="bi bi-people text-muted" style="font-size:3.5rem;opacity:.35"></i>
    <h5 class="mt-3 fw-semibold text-muted">Saisie des notes</h5>
    <p class="text-muted mb-0">Sélectionnez une classe pour afficher les étudiants.</p>
  </div>
</div>

<?php else: ?>

<!-- ── Stats (si matière sélectionnée) ────────────────────────── -->
<?php if (!empty($stats)): ?>
<div class="row g-3 mb-4">
  <?php foreach ([
    ['Moyenne classe', $stats['moyenne'].'/20', '#2563eb'],
    ['Meilleure note', $stats['max'].'/20',     '#059669'],
    ['Note min',       $stats['min'].'/20',     '#ef4444'],
    ['Admis',          $stats['admis'].'/'.$stats['total'], '#059669'],
    ['Taux de réussite', $stats['taux'].'%',   '#8b5cf6'],
  ] as [$lbl, $val, $col]): ?>
  <div class="col-6 col-md">
    <div class="card text-center py-3 px-2 h-100 border-0 shadow-sm">
      <div style="font-size:1.35rem;font-weight:700;color:<?= $col ?>"><?= $val ?></div>
      <div style="font-size:0.7rem;color:#64748b;margin-top:.15rem"><?= $lbl ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ── Tableau principal ───────────────────────────────────────── -->
<div class="card shadow-sm">
  <!-- En-tête -->
  <div class="card-header bg-white d-flex align-items-center justify-content-between flex-wrap gap-2 py-3">
    <div>
      <h6 class="fw-bold mb-0">
        <i class="bi bi-pencil-square me-2 text-primary"></i>
        <?= htmlspecialchars($classeInfo['nom']) ?>
        <span class="text-muted fw-normal fs-6 ms-1">— <?= htmlspecialchars($classeInfo['filiere_nom']) ?></span>
      </h6>
      <?php if ($matiereInfo): ?>
      <small class="text-muted">
        S<?= $semestre ?> &nbsp;·&nbsp;
        <span class="text-primary fw-semibold"><?= htmlspecialchars($matiereInfo['ue_code']) ?></span>
        &nbsp;·&nbsp; <?= htmlspecialchars($matiereInfo['libelle']) ?>
        &nbsp;·&nbsp; Coef. <?= $matiereInfo['coefficient'] ?>
      </small>
      <?php elseif ($ueId && empty($matieres)): ?>
      <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Aucune matière dans cette UE.</small>
      <?php elseif (!$ueId): ?>
      <small class="text-muted">Choisissez une UE et une matière pour saisir les notes.</small>
      <?php endif; ?>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2" style="font-size:.78rem">
      <i class="bi bi-people-fill me-1"></i><?= count($students) ?> étudiant<?= count($students) > 1 ? 's' : '' ?>
      <?php if ($matiereId): ?>
      &nbsp;·&nbsp; CC 40% + Exam 60%
      <?php endif; ?>
    </span>
  </div>

  <!-- Corps -->
  <div class="card-body p-0">
    <?php if (empty($students)): ?>
    <div class="text-center py-5 text-muted">
      <i class="bi bi-person-x" style="font-size:2.5rem;opacity:.4"></i>
      <p class="mt-2 mb-0">Aucun étudiant actif dans cette classe.</p>
    </div>
    <?php else: ?>

    <form method="POST" id="notesForm">
      <input type="hidden" name="save_notes"  value="1">
      <input type="hidden" name="classe_id"   value="<?= $classeId ?>">
      <input type="hidden" name="matiere_id"  value="<?= $matiereId ?>">
      <input type="hidden" name="semestre"    value="<?= $semestre ?>">
      <input type="hidden" name="ue_id"       value="<?= $ueId ?>">

      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.87rem">
          <thead class="table-light sticky-top">
            <tr>
              <th class="ps-3" style="width:36px">#</th>
              <th>Matricule</th>
              <th>Étudiant</th>
              <?php if ($matiereId): ?>
              <th style="width:115px" class="text-center">
                Devoir / CC
                <div class="text-muted fw-normal" style="font-size:.68rem">/20 · 40%</div>
              </th>
              <th style="width:115px" class="text-center">
                Examen
                <div class="text-muted fw-normal" style="font-size:.68rem">/20 · 60%</div>
              </th>
              <th style="width:115px" class="text-center">
                Rattrapage
                <div style="font-size:.68rem;color:#f59e0b;font-weight:400">optionnel /20</div>
              </th>
              <th style="width:80px" class="text-center">Finale</th>
              <th style="width:110px" class="text-center">Mention</th>
              <th style="width:110px" class="text-center">Actions</th>
              <?php else: ?>
              <th class="text-center text-muted fst-italic" style="font-size:.8rem">
                — Sélectionnez une matière pour saisir les notes —
              </th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $i => $s):
              $n   = $notesMap[$s['id']] ?? null;
              $fin = $n ? (float)$n['note_finale'] : null;
              $men = $fin !== null ? getMention($fin) : null;
            ?>
            <tr id="row-<?= $s['id'] ?>">
              <td class="ps-3 text-muted"><?= $i + 1 ?></td>
              <td>
                <code class="text-secondary" style="font-size:.8rem"><?= htmlspecialchars($s['matricule']) ?></code>
              </td>
              <td>
                <div class="fw-semibold"><?= htmlspecialchars($s['prenom'] . ' ' . $s['nom']) ?></div>
              </td>

              <?php if ($matiereId): ?>
              <!-- CC -->
              <td class="text-center">
                <input type="number"
                       name="notes[<?= $s['id'] ?>][cc]"
                       class="form-control form-control-sm text-center mx-auto note-cc"
                       data-sid="<?= $s['id'] ?>"
                       value="<?= $n ? ($n['note_cc'] ?? '') : '' ?>"
                       min="0" max="20" step="0.25" placeholder="—"
                       style="width:78px">
              </td>

              <!-- Examen -->
              <td class="text-center">
                <input type="number"
                       name="notes[<?= $s['id'] ?>][exam]"
                       class="form-control form-control-sm text-center mx-auto note-exam"
                       data-sid="<?= $s['id'] ?>"
                       value="<?= $n ? ($n['note_examen'] ?? '') : '' ?>"
                       min="0" max="20" step="0.25" placeholder="—"
                       style="width:78px">
              </td>

              <!-- Rattrapage -->
              <td class="text-center">
                <input type="number"
                       name="notes[<?= $s['id'] ?>][rat]"
                       class="form-control form-control-sm text-center mx-auto note-rat"
                       data-sid="<?= $s['id'] ?>"
                       value="<?= $n ? ($n['note_rattrapage'] ?? '') : '' ?>"
                       min="0" max="20" step="0.25" placeholder="—"
                       style="width:78px;border-color:#fbbf24">
              </td>

              <!-- Finale -->
              <td class="text-center">
                <span id="fin-<?= $s['id'] ?>"
                      class="fw-bold"
                      style="color:<?= $fin !== null ? ($fin >= 10 ? '#059669' : '#ef4444') : '#94a3b8' ?>">
                  <?= $fin !== null ? number_format($fin, 2) : '—' ?>
                </span>
              </td>

              <!-- Mention -->
              <td class="text-center">
                <span id="men-<?= $s['id'] ?>"
                      class="badge rounded-pill <?= $men ? 'bg-' . $men['class'] . '-subtle text-' . $men['class'] : 'bg-light text-muted' ?>"
                      style="font-size:.7rem">
                  <?= $men ? $men['label'] : '—' ?>
                </span>
              </td>

              <!-- Actions -->
              <td class="text-center">
                <div class="d-flex gap-1 justify-content-center">
                  <!-- Modifier : focus sur le CC de la ligne -->
                  <button type="button"
                          class="btn btn-sm btn-outline-primary px-2 py-1"
                          onclick="editRow(<?= $s['id'] ?>)"
                          title="Modifier les notes"
                          style="font-size:.75rem">
                    <i class="bi bi-pencil"></i>
                  </button>
                  <!-- Supprimer : uniquement si une note existe -->
                  <?php if (isset($notesMap[$s['id']])): ?>
                  <button type="button"
                          class="btn btn-sm btn-outline-danger px-2 py-1"
                          onclick="confirmDelete(<?= $s['id'] ?>, '<?= htmlspecialchars(addslashes($s['prenom'].' '.$s['nom'])) ?>')"
                          title="Supprimer la note"
                          style="font-size:.75rem">
                    <i class="bi bi-trash"></i>
                  </button>
                  <?php else: ?>
                  <button type="button" class="btn btn-sm btn-outline-danger px-2 py-1 disabled"
                          style="font-size:.75rem;opacity:.3" title="Aucune note à supprimer">
                    <i class="bi bi-trash"></i>
                  </button>
                  <?php endif; ?>
                </div>
              </td>

              <?php else: ?>
              <td></td>
              <?php endif; ?>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($matiereId): ?>
      <!-- Barre de sauvegarde -->
      <div class="p-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">
          <i class="bi bi-info-circle me-1"></i>
          Finale = CC×40% + Exam×60%. Le rattrapage remplace si supérieur.
        </small>
        <button type="submit" class="btn btn-success rounded-pill px-5 fw-semibold">
          <i class="bi bi-save-fill me-2"></i>Enregistrer les notes
        </button>
      </div>
      <?php endif; ?>
    </form>

    <?php endif; ?>
  </div>
</div>

<?php endif; ?>

<!-- ── Absences du semestre ──────────────────────────────────── -->
<?php if ($classeId && $semestre && !empty($students)): ?>
<div class="card shadow-sm mt-4">
  <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
    <h6 class="fw-bold mb-0">
      <i class="bi bi-calendar-x me-2 text-warning"></i>
      Absences — Semestre <?= $semestre ?>
      <span class="text-muted fw-normal fs-6 ms-1">— <?= htmlspecialchars($classeInfo['nom']) ?></span>
    </h6>
    <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2" style="font-size:.75rem">
      En heures
    </span>
  </div>
  <div class="card-body p-0">
    <form method="POST">
      <input type="hidden" name="save_absences" value="1">
      <input type="hidden" name="classe_id"     value="<?= $classeId ?>">
      <input type="hidden" name="semestre"      value="<?= $semestre ?>">
      <input type="hidden" name="ue_id"         value="<?= $ueId ?>">
      <input type="hidden" name="matiere_id"    value="<?= $matiereId ?>">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size:.87rem">
          <thead class="table-light">
            <tr>
              <th class="ps-3" style="width:36px">#</th>
              <th>Matricule</th>
              <th>Étudiant</th>
              <th class="text-center" style="width:130px">
                Justifiées (h)
              </th>
              <th class="text-center" style="width:130px">
                Injustifiées (h)
              </th>
              <th class="text-center" style="width:100px">Total (h)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $i => $s):
              $abs = $absencesMap[$s['id']] ?? ['just' => 0, 'injust' => 0];
              $tot = (float)$abs['just'] + (float)$abs['injust'];
            ?>
            <tr>
              <td class="ps-3 text-muted"><?= $i + 1 ?></td>
              <td><code class="text-secondary" style="font-size:.8rem"><?= htmlspecialchars($s['matricule']) ?></code></td>
              <td class="fw-semibold"><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></td>
              <td class="text-center">
                <input type="number" name="absences[<?= $s['id'] ?>][just]"
                       class="form-control form-control-sm text-center mx-auto abs-just"
                       data-sid="<?= $s['id'] ?>"
                       value="<?= number_format((float)$abs['just'], 1, '.', '') ?>"
                       min="0" step="0.5" style="width:85px">
              </td>
              <td class="text-center">
                <input type="number" name="absences[<?= $s['id'] ?>][injust]"
                       class="form-control form-control-sm text-center mx-auto abs-injust"
                       data-sid="<?= $s['id'] ?>"
                       value="<?= number_format((float)$abs['injust'], 1, '.', '') ?>"
                       min="0" step="0.5" style="width:85px;border-color:#fbbf24">
              </td>
              <td class="text-center">
                <strong id="abs-tot-<?= $s['id'] ?>"
                        style="color:<?= $tot > 0 ? '#b45309' : '#94a3b8' ?>">
                  <?= number_format($tot, 1, ',', '') ?>h
                </strong>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="p-3 border-top d-flex justify-content-end">
        <button type="submit" class="btn btn-warning rounded-pill px-5 fw-semibold">
          <i class="bi bi-save-fill me-2"></i>Enregistrer les absences
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<!-- Formulaire caché pour suppression -->
<?php if ($matiereId && $classeId): ?>
<form id="deleteForm" method="POST" style="display:none">
  <input type="hidden" name="delete_note"  value="1">
  <input type="hidden" name="classe_id"    value="<?= $classeId ?>">
  <input type="hidden" name="matiere_id"   value="<?= $matiereId ?>">
  <input type="hidden" name="semestre"     value="<?= $semestre ?>">
  <input type="hidden" name="ue_id"        value="<?= $ueId ?>">
  <input type="hidden" name="student_id"   id="deleteStudentId" value="">
</form>
<?php endif; ?>

<?php
$extraJS = <<<'JS'
<script>
document.querySelectorAll('.note-cc, .note-exam, .note-rat').forEach(inp => {
    inp.addEventListener('input', () => recalc(inp.dataset.sid));
});

// Modifier : met en surbrillance la ligne et focus sur CC
function editRow(sid) {
    const row = document.getElementById('row-' + sid);
    if (!row) return;
    row.style.transition = 'background .3s';
    row.style.background = '#eff6ff';
    setTimeout(() => row.style.background = '', 1500);
    const cc = row.querySelector('.note-cc');
    if (cc) { cc.focus(); cc.select(); }
}

// Supprimer : confirm puis soumet le formulaire caché
function confirmDelete(sid, nom) {
    if (!confirm('Supprimer définitivement la note de ' + nom + ' ?\n\nCette action est irréversible.')) return;
    document.getElementById('deleteStudentId').value = sid;
    document.getElementById('deleteForm').submit();
}

function recalc(sid) {
    const row  = document.getElementById('row-' + sid);
    const cc   = parseFloat(row.querySelector('.note-cc').value);
    const exam = parseFloat(row.querySelector('.note-exam').value);
    const rat  = parseFloat(row.querySelector('.note-rat').value);
    const finEl = document.getElementById('fin-' + sid);
    const menEl = document.getElementById('men-' + sid);

    if (isNaN(cc) || isNaN(exam)) {
        finEl.textContent = '—';
        finEl.style.color = '#94a3b8';
        menEl.textContent = '—';
        menEl.className = 'badge rounded-pill bg-light text-muted';
        return;
    }

    let base = +(cc * 0.4 + exam * 0.6).toFixed(2);
    let fin  = (!isNaN(rat) && rat > base) ? rat : base;

    finEl.textContent = fin.toFixed(2);
    finEl.style.color = fin >= 10 ? '#059669' : '#ef4444';

    const m = getMentionJS(fin);
    menEl.textContent = m.label;
    menEl.className   = 'badge rounded-pill bg-' + m.cls + '-subtle text-' + m.cls;
}

function getMentionJS(n) {
    if (n >= 16) return {label:'Très Bien',  cls:'success'};
    if (n >= 14) return {label:'Bien',        cls:'primary'};
    if (n >= 12) return {label:'Assez Bien',  cls:'info'};
    if (n >= 10) return {label:'Passable',    cls:'warning'};
    return              {label:'Insuffisant', cls:'danger'};
}

// Absences — recalcul total en temps réel
document.querySelectorAll('.abs-just, .abs-injust').forEach(inp => {
    inp.addEventListener('input', () => {
        const sid    = inp.dataset.sid;
        const row    = inp.closest('tr');
        const just   = parseFloat(row.querySelector('.abs-just').value)   || 0;
        const injust = parseFloat(row.querySelector('.abs-injust').value)  || 0;
        const tot    = just + injust;
        const el     = document.getElementById('abs-tot-' + sid);
        if (el) {
            el.textContent = tot.toFixed(1).replace('.', ',') + 'h';
            el.style.color = tot > 0 ? '#b45309' : '#94a3b8';
        }
    });
});
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
