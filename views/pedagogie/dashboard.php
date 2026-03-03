<?php
$pageTitle = 'Tableau de Bord — Pédagogie';
$pageKey   = 'dashboard';
require_once __DIR__ . '/../../views/layouts/main.php';

$db = Database::getInstance()->getConnection();

$stats = $db->query("SELECT * FROM v_dashboard_stats")->fetch();
$nbClasses = $db->query("SELECT COUNT(*) FROM classes WHERE annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'")->fetchColumn();

// Emploi du temps du jour
$jourActuel = date('l');
$joursMap   = ['Monday'=>'Lundi','Tuesday'=>'Mardi','Wednesday'=>'Mercredi','Thursday'=>'Jeudi','Friday'=>'Vendredi','Saturday'=>'Samedi'];
$jourFR     = $joursMap[$jourActuel] ?? 'Lundi';
$semestre   = (int)($_GET['semestre'] ?? 1);
$jourSel    = $_GET['jour'] ?? $jourFR;

$emploiStmt = $db->prepare("
    SELECT edt.*, m.libelle AS matiere, CONCAT(t.prenom,' ',t.nom) AS professeur, c.nom AS classe
    FROM emploi_du_temps edt
    JOIN enseignements en ON en.id = edt.enseignement_id
    JOIN matieres m ON m.id = en.matiere_id
    JOIN teachers t ON t.id = en.teacher_id
    JOIN classes c ON c.id = en.classe_id
    WHERE edt.jour = ? AND edt.semestre = ? AND edt.annee_scolaire = ?
    ORDER BY c.nom, edt.heure_debut
");
$emploiStmt->execute([$jourSel, $semestre, ANNEE_SCOLAIRE_ACTIVE]);
$emploiDuTemps = $emploiStmt->fetchAll();

// Stats notes récentes
$notesRecentes = $db->query("
    SELECT COUNT(*) AS total, AVG(note_finale) AS moyenne
    FROM notes WHERE annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "' AND note_finale IS NOT NULL
")->fetch();

$jours = ['Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
?>

<?= renderFlash() ?>

<!-- Bannière date & année académique -->
<?php
    $dateActuelle = new DateTime();
    $moisFR = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $dateFR = $jourFR . ' ' . $dateActuelle->format('j') . ' ' . $moisFR[(int)$dateActuelle->format('n') - 1] . ' ' . $dateActuelle->format('Y');
?>
<div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f,#2563eb);border:none">
    <div class="card-body py-3">
        <div class="row align-items-center">
            <div class="col-auto">
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;padding:10px 16px;display:inline-flex;align-items:center;gap:10px">
                    <i class="bi bi-calendar3" style="font-size:1.4rem;color:#fff"></i>
                    <div>
                        <div style="color:rgba(255,255,255,0.75);font-size:0.72rem;text-transform:uppercase;letter-spacing:.05em">Date du jour</div>
                        <div style="color:#fff;font-weight:700;font-size:1rem"><?= htmlspecialchars($dateFR) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-auto">
                <div style="background:rgba(255,255,255,0.15);border-radius:12px;padding:10px 16px;display:inline-flex;align-items:center;gap:10px">
                    <i class="bi bi-mortarboard-fill" style="font-size:1.4rem;color:#fbbf24"></i>
                    <div>
                        <div style="color:rgba(255,255,255,0.75);font-size:0.72rem;text-transform:uppercase;letter-spacing:.05em">Année Académique</div>
                        <div style="color:#fbbf24;font-weight:700;font-size:1rem"><?= ANNEE_SCOLAIRE_ACTIVE ?></div>
                    </div>
                </div>
            </div>
            <div class="col text-end d-none d-md-block">
                <span style="color:rgba(255,255,255,0.6);font-size:0.8rem"><?= APP_NAME ?></span>
            </div>
        </div>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-4 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['total_etudiants']) ?></div>
            <div class="stat-label">Total Étudiants</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-person-workspace"></i></div>
            <div class="stat-value"><?= number_format($stats['total_professeurs']) ?></div>
            <div class="stat-label">Professeurs</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div class="icon-wrap"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['total_filieres']) ?></div>
            <div class="stat-label">Filières</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
            <div class="icon-wrap"><i class="bi bi-bar-chart-fill"></i></div>
            <div class="stat-value"><?= $notesRecentes['total'] > 0 ? round($notesRecentes['moyenne'], 1) . '/20' : 'N/A' ?></div>
            <div class="stat-label">Moyenne Générale</div>
        </div>
    </div>
</div>

<!-- Emploi du temps -->
<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="card-title">📅 Tableau De Bord (<?= htmlspecialchars($jourSel) ?>)</span>
        <form method="GET" class="d-flex gap-2">
            <select name="jour" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                <?php foreach ($jours as $j): ?>
                <option value="<?= $j ?>" <?= $jourSel === $j ? 'selected' : '' ?>><?= $j ?></option>
                <?php endforeach; ?>
            </select>
            <select name="semestre" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                <option value="1" <?= $semestre===1?'selected':'' ?>>1er Semestre</option>
                <option value="2" <?= $semestre===2?'selected':'' ?>>2ème Semestre</option>
            </select>
        </form>
    </div>
    <div class="card-body p-0">
        <?php if (empty($emploiDuTemps)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-calendar-x" style="font-size:2.5rem"></i>
            <p class="mt-2">Aucun cours planifié pour <?= htmlspecialchars($jourSel) ?></p>
            <a href="<?= BASE_URL ?>views/pedagogie/schedule.php" class="btn btn-sm btn-primary rounded-pill">
                <i class="bi bi-plus me-1"></i>Ajouter des cours
            </a>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Horaire</th>
                        <th>Matière</th>
                        <th>Classe</th>
                        <th>Professeur</th>
                        <th>Salle</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($emploiDuTemps as $c): ?>
                    <tr>
                        <td><span class="badge bg-success-subtle text-success rounded-pill">
                            <?= substr($c['heure_debut'],0,5) ?> – <?= substr($c['heure_fin'],0,5) ?>
                        </span></td>
                        <td class="fw-600"><?= htmlspecialchars($c['matiere']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($c['classe']) ?></span></td>
                        <td><?= htmlspecialchars($c['professeur']) ?></td>
                        <td><?= htmlspecialchars($c['salle'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Raccourcis modules -->
<div class="row g-3">
    <?php
    $shortcuts = [
        ['url' => BASE_URL.'views/pedagogie/students.php', 'icon' => 'person-badge-fill', 'label' => 'Étudiants', 'color' => '#2563eb', 'desc' => 'Gérer les étudiants'],
        ['url' => BASE_URL.'views/pedagogie/teachers.php', 'icon' => 'person-fill', 'label' => 'Professeurs', 'color' => '#059669', 'desc' => 'Gérer les enseignants'],
        ['url' => BASE_URL.'views/pedagogie/grades.php', 'icon' => 'bar-chart-fill', 'label' => 'Notes', 'color' => '#8b5cf6', 'desc' => 'Saisir les notes'],
        ['url' => BASE_URL.'views/pedagogie/schedule.php', 'icon' => 'calendar3-fill', 'label' => 'Emploi du temps', 'color' => '#f59e0b', 'desc' => 'Gérer les emplois du temps'],
        ['url' => BASE_URL.'views/pedagogie/classes.php', 'icon' => 'mortarboard-fill', 'label' => 'Classes', 'color' => '#ef4444', 'desc' => 'Gérer les promotions'],
        ['url' => BASE_URL.'views/pedagogie/departments.php', 'icon' => 'building-fill', 'label' => 'Filières', 'color' => '#0891b2', 'desc' => 'Départements & Filières'],
    ];
    foreach ($shortcuts as $s):
    ?>
    <div class="col-6 col-md-4 col-lg-2">
        <a href="<?= $s['url'] ?>" style="text-decoration:none">
            <div class="card text-center p-3 h-100" style="border-radius:16px;transition:transform 0.2s;cursor:pointer" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='none'">
                <div style="width:52px;height:52px;background:<?= $s['color'] ?>22;color:<?= $s['color'] ?>;border-radius:14px;display:flex;align-items:center;justify-content:center;font-size:1.3rem;margin:0 auto 0.8rem">
                    <i class="bi bi-<?= $s['icon'] ?>"></i>
                </div>
                <div style="font-weight:700;font-size:0.88rem;color:#1e293b"><?= $s['label'] ?></div>
                <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px"><?= $s['desc'] ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
