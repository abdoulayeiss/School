<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// Filtres
$classeId  = (int)($_GET['classe'] ?? 0);
$matiereId = (int)($_GET['matiere'] ?? 0);
$semestre  = (int)($_GET['semestre'] ?? 1);
$search    = sanitize($_GET['search'] ?? '');

// Listes pour les filtres
$classes  = $db->query("SELECT id, nom FROM classes WHERE annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "' ORDER BY nom")->fetchAll();
$matieres = [];
if ($classeId) {
    $matieres = $db->prepare("
        SELECT DISTINCT m.id, m.libelle
        FROM matieres m
        JOIN enseignements en ON en.matiere_id = m.id
        WHERE en.classe_id = ? AND en.semestre = ? AND en.annee_scolaire = ?
        ORDER BY m.libelle
    ");
    $matieres->execute([$classeId, $semestre, ANNEE_SCOLAIRE_ACTIVE]);
    $matieres = $matieres->fetchAll();
}

// Notes
$notes = [];
if ($classeId && $matiereId) {
    $stmt = $db->prepare("
        SELECT s.id AS student_id, s.matricule, s.nom, s.prenom,
               n.id AS note_id, n.note_cc, n.note_examen, n.note_rattrapage, n.note_finale, n.mention
        FROM students s
        LEFT JOIN notes n ON n.student_id = s.id AND n.matiere_id = ? AND n.semestre = ? AND n.annee_scolaire = ?
        WHERE s.classe_id = ? AND s.is_active = 1
        ORDER BY s.nom, s.prenom
    ");
    $stmt->execute([$matiereId, $semestre, ANNEE_SCOLAIRE_ACTIVE, $classeId]);
    $notes = $stmt->fetchAll();
}

// Statistiques si on a les notes
$stats = [];
if (!empty($notes)) {
    $notesFinals = array_filter(array_column($notes, 'note_finale'), fn($n) => $n !== null);
    if (!empty($notesFinals)) {
        $stats = [
            'moyenne'  => round(array_sum($notesFinals) / count($notesFinals), 2),
            'max'      => max($notesFinals),
            'min'      => min($notesFinals),
            'admis'    => count(array_filter($notesFinals, fn($n) => $n >= 10)),
            'total'    => count($notesFinals),
        ];
        $stats['taux_reussite'] = round($stats['admis'] / $stats['total'] * 100, 1);
    }
}

// Traitement: sauvegarde des notes en masse
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_notes'])) {
    $savedCount = 0;
    $errors     = 0;
    foreach ($_POST['notes'] as $studentId => $noteData) {
        $studentId = (int)$studentId;
        $noteCC    = $noteData['cc'] !== '' ? (float)$noteData['cc'] : null;
        $noteExam  = $noteData['exam'] !== '' ? (float)$noteData['exam'] : null;
        $noteRat   = $noteData['rat'] !== '' ? (float)$noteData['rat'] : null;

        // Validation
        foreach ([$noteCC, $noteExam, $noteRat] as $n) {
            if ($n !== null && ($n < 0 || $n > 20)) {
                $errors++;
                continue 2;
            }
        }

        try {
            // UPSERT
            $stmt = $db->prepare("
                INSERT INTO notes (student_id, matiere_id, annee_scolaire, semestre, note_cc, note_examen, note_rattrapage)
                VALUES (?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    note_cc = VALUES(note_cc),
                    note_examen = VALUES(note_examen),
                    note_rattrapage = VALUES(note_rattrapage)
            ");
            $stmt->execute([$studentId, $matiereId, ANNEE_SCOLAIRE_ACTIVE, $semestre, $noteCC, $noteExam, $noteRat]);
            $savedCount++;
        } catch (PDOException $e) {
            $errors++;
        }
    }

    logActivity('SAVE_NOTES', 'notes', $matiereId, "Classe:$classeId, Sem:$semestre, Sauvegardé:$savedCount");
    if ($errors) setFlash('warning', "$savedCount notes sauvegardées, $errors erreurs.");
    else setFlash('success', "$savedCount notes sauvegardées avec succès.");

    header("Location: {$_SERVER['PHP_SELF']}?classe=$classeId&matiere=$matiereId&semestre=$semestre");
    exit;
}

$pageTitle = 'Gestion des Notes';
$pageKey   = 'grades';
require_once __DIR__ . '/../../views/layouts/main.php';

$mentionColors = [
    'Très Bien'  => 'success',
    'Bien'       => 'primary',
    'Assez Bien' => 'info',
    'Passable'   => 'warning',
    'Insuffisant'=> 'danger',
];
?>

<?= renderFlash() ?>

<!-- Filtres -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-600">Semestre</label>
                <select name="semestre" class="form-select" onchange="this.form.submit()">
                    <option value="1" <?= $semestre===1?'selected':'' ?>>1er Semestre</option>
                    <option value="2" <?= $semestre===2?'selected':'' ?>>2ème Semestre</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Classe</label>
                <select name="classe" class="form-select" onchange="this.form.submit()">
                    <option value="">Sélectionner une classe...</option>
                    <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $classeId===$c['id']?'selected':'' ?>><?= htmlspecialchars($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Matière</label>
                <select name="matiere" class="form-select" <?= empty($matieres)?'disabled':'' ?>>
                    <option value="">Sélectionner une matière...</option>
                    <?php foreach ($matieres as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $matiereId===$m['id']?'selected':'' ?>><?= htmlspecialchars($m['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100">OK</button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($stats)): ?>
<!-- Stats de la matière -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:700;color:#2563eb"><?= $stats['moyenne'] ?></div>
            <div style="font-size:0.75rem;color:#64748b">Moyenne /20</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:700;color:#059669"><?= $stats['max'] ?></div>
            <div style="font-size:0.75rem;color:#64748b">Note max</div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:700;color:#ef4444"><?= $stats['min'] ?></div>
            <div style="font-size:0.75rem;color:#64748b">Note min</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:700;color:#059669"><?= $stats['admis'] ?>/<?= $stats['total'] ?></div>
            <div style="font-size:0.75rem;color:#64748b">Admis</div>
        </div>
    </div>
    <div class="col-12 col-md-3">
        <div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:700;color:#8b5cf6"><?= $stats['taux_reussite'] ?>%</div>
            <div style="font-size:0.75rem;color:#64748b">Taux de réussite</div>
            <div class="progress mt-2" style="height:6px">
                <div class="progress-bar bg-success" style="width:<?= $stats['taux_reussite'] ?>%"></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Table notes -->
<?php if ($classeId && $matiereId): ?>
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="card-title">📝 Saisie des Notes — <?= count($notes) ?> étudiants</span>
        <div class="d-flex gap-2">
            <span class="badge bg-light text-secondary border">CC: 40% | Examen: 60%</span>
            <a href="<?= BASE_URL ?>controllers/export.php?type=notes&classe=<?= $classeId ?>&matiere=<?= $matiereId ?>&semestre=<?= $semestre ?>"
               class="btn btn-sm btn-outline-success rounded-pill">
                <i class="bi bi-file-earmark-excel me-1"></i>Export
            </a>
        </div>
    </div>
    <div class="card-body p-0">
        <form method="POST">
            <input type="hidden" name="save_notes" value="1">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:40px">#</th>
                            <th>Étudiant</th>
                            <th style="width:120px">CC (/20)</th>
                            <th style="width:120px">Examen (/20)</th>
                            <th style="width:130px">Rattrapage (/20)</th>
                            <th style="width:100px">Finale</th>
                            <th style="width:110px">Mention</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notes as $i => $n): ?>
                        <tr>
                            <td class="text-muted" style="font-size:0.8rem"><?= $i+1 ?></td>
                            <td>
                                <div class="fw-600" style="font-size:0.88rem"><?= htmlspecialchars($n['prenom'].' '.$n['nom']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($n['matricule']) ?></small>
                            </td>
                            <td>
                                <input type="number" name="notes[<?= $n['student_id'] ?>][cc]"
                                       class="form-control form-control-sm note-input"
                                       value="<?= $n['note_cc'] ?? '' ?>"
                                       min="0" max="20" step="0.25" placeholder="—"
                                       onchange="calcFinale(this, <?= $n['student_id'] ?>)">
                            </td>
                            <td>
                                <input type="number" name="notes[<?= $n['student_id'] ?>][exam]"
                                       class="form-control form-control-sm note-input"
                                       value="<?= $n['note_examen'] ?? '' ?>"
                                       min="0" max="20" step="0.25" placeholder="—"
                                       onchange="calcFinale(this, <?= $n['student_id'] ?>)">
                            </td>
                            <td>
                                <input type="number" name="notes[<?= $n['student_id'] ?>][rat]"
                                       class="form-control form-control-sm"
                                       value="<?= $n['note_rattrapage'] ?? '' ?>"
                                       min="0" max="20" step="0.25" placeholder="—"
                                       style="border-color:#f59e0b">
                            </td>
                            <td>
                                <span class="fw-700 note-finale-<?= $n['student_id'] ?>"
                                      style="font-size:1rem;color:<?= $n['note_finale'] !== null ? ($n['note_finale'] >= 10 ? '#059669' : '#ef4444') : '#94a3b8' ?>">
                                    <?= $n['note_finale'] !== null ? $n['note_finale'] . '/20' : '—' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($n['mention']): $m = getMention((float)$n['note_finale']); ?>
                                <span class="badge bg-<?= $m['class'] ?>-subtle text-<?= $m['class'] ?> rounded-pill" style="font-size:0.72rem">
                                    <?= $n['mention'] ?>
                                </span>
                                <?php else: ?>
                                <span class="text-muted">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="p-3 border-top d-flex justify-content-end gap-2">
                <button type="button" onclick="history.back()" class="btn btn-light rounded-pill px-4">Annuler</button>
                <button type="submit" class="btn btn-success rounded-pill px-5">
                    <i class="bi bi-save me-1"></i>Enregistrer toutes les notes
                </button>
            </div>
        </form>
    </div>
</div>
<?php elseif ($classeId): ?>
<div class="alert alert-info rounded-3">
    <i class="bi bi-info-circle me-2"></i>Veuillez sélectionner une matière pour afficher les notes.
</div>
<?php else: ?>
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-bar-chart-fill text-muted" style="font-size:3rem"></i>
        <h5 class="mt-3 text-muted">Sélectionnez une classe et une matière</h5>
        <p class="text-muted">pour saisir ou consulter les notes.</p>
    </div>
</div>
<?php endif; ?>

<?php
$extraJS = <<<JS
<script>
function calcFinale(input, studentId) {
    const row = input.closest('tr');
    const inputs = row.querySelectorAll('.note-input');
    const cc   = parseFloat(inputs[0].value);
    const exam = parseFloat(inputs[1].value);
    const span = row.querySelector('.note-finale-' + studentId);
    if (!isNaN(cc) && !isNaN(exam)) {
        const finale = (cc * 0.4 + exam * 0.6).toFixed(2);
        span.textContent = finale + '/20';
        span.style.color = parseFloat(finale) >= 10 ? '#059669' : '#ef4444';
    }
}
</script>
JS;
?>
<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
