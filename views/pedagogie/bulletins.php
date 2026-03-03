<?php
$pageTitle = 'Bulletins de Notes';
$pageKey   = 'bulletins';
require_once __DIR__ . '/../../views/layouts/main.php';

$db = Database::getInstance()->getConnection();

// filtres
$classeRaw = $_GET['classe'] ?? '';
$isFa      = str_starts_with($classeRaw, 'fa_');
$classeId  = $isFa ? 0 : (int)$classeRaw;
$faId      = $isFa ? (int)substr($classeRaw, 3) : 0;
$studentId = (int)($_GET['student'] ?? 0);

$classes = $db->query("
    SELECT c.id, c.nom, f.niveau AS filiere_type
    FROM classes c
    LEFT JOIN filieres f ON f.id = c.filiere_id
    WHERE c.annee_scolaire='" . ANNEE_SCOLAIRE_ACTIVE . "'
    ORDER BY FIELD(f.niveau,'BTS','CAP','Licence','Master'), c.nom
")->fetchAll(PDO::FETCH_ASSOC);

$faList = $db->query("SELECT id, code, intitule FROM formations_accelerees WHERE is_active=1 ORDER BY code")->fetchAll(PDO::FETCH_ASSOC);

$students = [];
if ($isFa && $faId) {
    $stmt = $db->prepare("SELECT id, matricule, nom, prenom FROM students WHERE formation_id = ? AND is_active = 1 ORDER BY nom, prenom");
    $stmt->execute([$faId]);
    $students = $stmt->fetchAll();
} elseif ($classeId) {
    $stmt = $db->prepare("SELECT id, matricule, nom, prenom FROM students WHERE classe_id = ? AND is_active = 1 ORDER BY nom, prenom");
    $stmt->execute([$classeId]);
    $students = $stmt->fetchAll();
}

$notes = [];
$avg = 0;
$pass = false;
if ($studentId) {
    $stmt = $db->prepare(
        "SELECT m.libelle AS matiere, n.semestre, n.note_cc, n.note_examen, n.note_rattrapage, n.note_finale, n.mention
         FROM notes n
         JOIN matieres m ON m.id = n.matiere_id
         WHERE n.student_id = ? AND n.annee_scolaire = ?");
    $stmt->execute([$studentId, ANNEE_SCOLAIRE_ACTIVE]);
    $notes = $stmt->fetchAll();

    $finals = array_filter(array_column($notes, 'note_finale'), fn($v) => $v !== null);
    if (!empty($finals)) {
        $avg = round(array_sum($finals) / count($finals), 2);
        // simple règle : moyenne >= 10 et aucune note finale < 10
        $pass = $avg >= 10 && min($finals) >= 10;
    }
}

// helper pour afficher nom étudiant selon id
function getStudentName($db, $id) {
    $stmt = $db->prepare("SELECT CONCAT(nom,' ',prenom) FROM students WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetchColumn() ?: '';
}
?>

<?= renderFlash() ?>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-600">Classe</label>
                <select name="classe" class="form-select" onchange="this.form.submit()">
                    <option value="">Sélectionner...</option>
                    <?php
                    // Grouper les classes par type
                    $classesByType = [];
                    foreach ($classes as $c) $classesByType[$c['filiere_type'] ?: 'Autre'][] = $c;
                    foreach ($classesByType as $type => $list):
                    ?>
                    <optgroup label="── <?= $type ?> ──">
                        <?php foreach ($list as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (!$isFa && $classeId === (int)$c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nom']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                    <?php if (!empty($faList)): ?>
                    <optgroup label="── Formations Accélérées ──">
                        <?php foreach ($faList as $fa): ?>
                        <option value="fa_<?= $fa['id'] ?>" <?= ($isFa && $faId === (int)$fa['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($fa['code'] . ' — ' . $fa['intitule']) ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-600">Étudiant</label>
                <select name="student" class="form-select" <?= empty($students) ? 'disabled' : '' ?> onchange="this.form.submit()">
                    <option value="">Sélectionner...</option>
                    <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $studentId === (int)$s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['nom'] . ' ' . $s['prenom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>
    </div>
</div>

<?php if ($studentId && !empty($notes)): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span class="card-title">Bulletin de <?= htmlspecialchars(getStudentName($db, $studentId)) ?></span>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimer</button>
    </div>
    <div class="card-body">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Matière</th>
                    <th>Semestre</th>
                    <th>CC</th>
                    <th>Examen</th>
                    <th>Rattrapage</th>
                    <th>Finale</th>
                    <th>Mention</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($notes as $n): ?>
                <tr>
                    <td><?= htmlspecialchars($n['matiere']) ?></td>
                    <td><?= $n['semestre'] ?></td>
                    <td><?= $n['note_cc'] ?? '-' ?></td>
                    <td><?= $n['note_examen'] ?? '-' ?></td>
                    <td><?= $n['note_rattrapage'] ?? '-' ?></td>
                    <td><?= $n['note_finale'] ?? '-' ?></td>
                    <td><?= $n['mention'] ?? '-' ?></td>
                    <td><?= isset($n['note_finale']) && $n['note_finale'] >= 10 ? '<span class="badge bg-success">OK</span>' : '<span class="badge bg-danger">--</span>' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="text-end">Moyenne générale</th>
                    <th colspan="2"><?= $avg ?>/20</th>
                </tr>
                <tr>
                    <th colspan="5" class="text-end">Statut</th>
                    <th colspan="2"><?= $pass ? '<span class="badge bg-success">Admis</span>' : '<span class="badge bg-danger">Non admis</span>' ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php elseif ($studentId): ?>
    <div class="alert alert-warning">Aucune note disponible pour cet étudiant.</div>
<?php endif; ?>
