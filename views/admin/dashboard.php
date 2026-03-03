<?php
$pageTitle = 'Tableau de Bord';
$pageKey   = 'dashboard';
require_once __DIR__ . '/../../views/layouts/main.php';

// Stats globales
$db = Database::getInstance()->getConnection();
$stats = $db->query("SELECT * FROM v_dashboard_stats")->fetch();

// Tableau de bord hebdomadaire - emploi du temps du jour
$jourActuel = date('l');
$joursMap   = ['Monday'=>'Lundi','Tuesday'=>'Mardi','Wednesday'=>'Mercredi','Thursday'=>'Jeudi','Friday'=>'Vendredi','Saturday'=>'Samedi'];
$jourFR     = $joursMap[$jourActuel] ?? 'Lundi';

$semestre = isset($_GET['semestre']) ? (int)$_GET['semestre'] : 1;
$jourSel  = isset($_GET['jour']) ? $_GET['jour'] : $jourFR;

$emploi = $db->prepare("
    SELECT edt.*, m.libelle AS matiere, CONCAT(t.prenom,' ',t.nom) AS professeur,
           c.nom AS classe
    FROM emploi_du_temps edt
    JOIN enseignements en ON en.id = edt.enseignement_id
    JOIN matieres m ON m.id = en.matiere_id
    JOIN teachers t ON t.id = en.teacher_id
    JOIN classes c ON c.id = en.classe_id
    WHERE edt.jour = ? AND edt.semestre = ? AND edt.annee_scolaire = ?
    ORDER BY edt.heure_debut
");
$emploi->execute([$jourSel, $semestre, ANNEE_SCOLAIRE_ACTIVE]);
$emploiDuTemps = $emploi->fetchAll();

// Derniers inscrits
$derniers = $db->prepare("
    SELECT s.*, c.nom AS classe FROM students s
    LEFT JOIN classes c ON c.id = s.classe_id
    WHERE s.is_active = 1
    ORDER BY s.created_at DESC LIMIT 5
");
$derniers->execute();
$derniersEtudiants = $derniers->fetchAll();

// Paiements récents
$paiements = $db->query("
    SELECT p.*, CONCAT(s.nom,' ',s.prenom) AS etudiant
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN students s ON s.id = e.student_id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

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
        <div class="stat-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8)">
            <div class="icon-wrap"><i class="bi bi-people-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['total_etudiants']) ?></div>
            <div class="stat-label">Total Étudiants</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#f59e0b,#d97706)">
            <div class="icon-wrap"><i class="bi bi-person-plus-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['nouveaux_inscrits']) ?></div>
            <div class="stat-label">Nouveaux Inscrits</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#8b5cf6,#6d28d9)">
            <div class="icon-wrap"><i class="bi bi-mortarboard-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['total_filieres']) ?></div>
            <div class="stat-label">Nombre de Filières</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card" style="background:linear-gradient(135deg,#ef4444,#dc2626)">
            <div class="icon-wrap"><i class="bi bi-person-workspace"></i></div>
            <div class="stat-value"><?= number_format($stats['total_professeurs']) ?></div>
            <div class="stat-label">Professeurs</div>
        </div>
    </div>
</div>

<!-- Ligne 2 stats -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="stat-card" style="background:linear-gradient(135deg,#059669,#047857)">
            <div class="icon-wrap"><i class="bi bi-cash-stack"></i></div>
            <div class="stat-value"><?= number_format($stats['total_recettes_annee'] / 1000, 0) ?>K</div>
            <div class="stat-label">Recettes (FCFA) — <?= date('Y') ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card" style="background:linear-gradient(135deg,#0891b2,#0e7490)">
            <div class="icon-wrap"><i class="bi bi-diagram-3-fill"></i></div>
            <div class="stat-value"><?= number_format($stats['total_classes']) ?></div>
            <div class="stat-label">Classes Actives</div>
        </div>
    </div>
    <div class="col-md-4">
        <a href="<?= BASE_URL ?>views/admin/logs.php" style="text-decoration:none">
        <div class="stat-card" style="background:linear-gradient(135deg,#475569,#334155)">
            <div class="icon-wrap"><i class="bi bi-shield-check-fill"></i></div>
            <div class="stat-value">✓</div>
            <div class="stat-label">Système Opérationnel</div>
        </div>
        </a>
    </div>
</div>

<!-- Tableau de bord + Récents -->
<div class="row g-4 mb-4">
    <!-- Emploi du temps du jour -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="card-title">📅 Tableau De Bord</span>
                <div class="d-flex gap-2">
                    <form method="GET" class="d-flex gap-2 align-items-center">
                        <select name="jour" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                            <?php foreach ($jours as $j): ?>
                                <option value="<?= $j ?>" <?= $jourSel === $j ? 'selected' : '' ?>><?= $j ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="semestre" class="form-select form-select-sm" style="width:130px" onchange="this.form.submit()">
                            <option value="1" <?= $semestre === 1 ? 'selected' : '' ?>>1er Semestre</option>
                            <option value="2" <?= $semestre === 2 ? 'selected' : '' ?>>2ème Semestre</option>
                        </select>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($emploiDuTemps)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-calendar-x" style="font-size:2rem"></i>
                        <p class="mt-2 mb-0">Aucun cours planifié pour <?= htmlspecialchars($jourSel) ?></p>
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
                                <td><span class="badge bg-primary-subtle text-primary rounded-pill">
                                    <?= substr($c['heure_debut'],0,5) ?> - <?= substr($c['heure_fin'],0,5) ?>
                                </span></td>
                                <td class="fw-500"><?= htmlspecialchars($c['matiere']) ?></td>
                                <td><?= htmlspecialchars($c['classe']) ?></td>
                                <td><?= htmlspecialchars($c['professeur']) ?></td>
                                <td><?= htmlspecialchars($c['salle'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Derniers étudiants inscrits -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span class="card-title">👩‍🎓 Derniers Inscrits</span>
                <a href="<?= BASE_URL ?>views/admin/students.php" class="btn btn-sm btn-outline-secondary rounded-pill">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <?php foreach ($derniersEtudiants as $s): ?>
                <div class="d-flex align-items-center gap-3 p-3 border-bottom">
                    <div class="user-avatar" style="width:38px;height:38px;background:#e0f2fe;color:#0284c7;font-size:0.85rem;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0">
                        <?= strtoupper(substr($s['prenom'],0,1).substr($s['nom'],0,1)) ?>
                    </div>
                    <div class="flex-grow-1 min-width-0">
                        <div class="fw-600 text-truncate" style="font-size:0.88rem"><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></div>
                        <div style="font-size:0.75rem;color:#64748b"><?= htmlspecialchars($s['classe'] ?? 'Non affecté') ?></div>
                    </div>
                    <span class="badge bg-success-subtle text-success rounded-pill" style="font-size:0.7rem">Actif</span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Paiements récents -->
<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <span class="card-title">💰 Paiements Récents</span>
        <a href="<?= BASE_URL ?>views/admin/payments.php" class="btn btn-sm btn-outline-secondary rounded-pill">Voir tout</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>N° Reçu</th>
                        <th>Étudiant</th>
                        <th>Montant</th>
                        <th>Type</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($paiements)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucun paiement enregistré</td></tr>
                    <?php else: ?>
                    <?php foreach ($paiements as $p): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($p['numero_recu']) ?></code></td>
                        <td><?= htmlspecialchars($p['etudiant']) ?></td>
                        <td class="fw-600 text-success"><?= formatMontant($p['montant']) ?></td>
                        <td><span class="badge bg-info-subtle text-info"><?= ucfirst($p['type_paiement']) ?></span></td>
                        <td><?= formatDate($p['date_paiement']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
