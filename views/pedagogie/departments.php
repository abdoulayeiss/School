<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('pedagogie', 'admin');

$db = Database::getInstance()->getConnection();

// ══ DONNÉES ══════════════════════════════════════════════════════════════════
$departements = $db->query("
    SELECT d.*, COUNT(f.id) AS nb_filieres
    FROM departements d
    LEFT JOIN filieres f ON f.departement_id = d.id
    WHERE d.code != 'FA'
    GROUP BY d.id ORDER BY d.code
")->fetchAll();

$filieres = $db->query("
    SELECT f.*, d.nom AS dept_nom, d.code AS dept_code,
           COUNT(c.id) AS nb_classes,
           (SELECT COUNT(*) FROM students s JOIN classes cl ON cl.id = s.classe_id
            WHERE cl.filiere_id = f.id AND s.is_active = 1
            AND cl.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "') AS nb_etudiants
    FROM filieres f
    JOIN departements d ON d.id = f.departement_id
    LEFT JOIN classes c ON c.filiere_id = f.id AND c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "'
    WHERE d.code != 'FA'
    GROUP BY f.id ORDER BY d.code, f.niveau, f.nom
")->fetchAll();

$classes = $db->query("
    SELECT c.*, f.nom AS filiere_nom, f.code AS filiere_code, f.niveau AS filiere_niveau, f.id AS filiere_id,
           d.nom AS dept_nom, d.code AS dept_code,
           (SELECT COUNT(*) FROM students s WHERE s.classe_id = c.id AND s.is_active = 1) AS nb_etudiants
    FROM classes c
    JOIN filieres f ON f.id = c.filiere_id
    JOIN departements d ON d.id = f.departement_id
    WHERE c.annee_scolaire = '" . ANNEE_SCOLAIRE_ACTIVE . "' AND d.code != 'FA'
    ORDER BY d.code, f.nom, c.niveau, c.nom
")->fetchAll();

$nbDepts     = count($departements);
$nbFilieres  = count($filieres);
$nbClasses   = count($classes);
$nbEtudiants = array_sum(array_column($classes, 'nb_etudiants'));

// Regrouper les classes par filière
$classesByFiliere = [];
foreach ($classes as $c) {
    $classesByFiliere[$c['filiere_id']][] = $c;
}

// Couleurs niveau
function niveauMeta($niveau) {
    if (stripos($niveau, 'BTS') !== false)
        return ['bg' => '#fef3c7', 'color' => '#92400e', 'border' => '#f59e0b', 'icon' => 'bi-award'];
    if (stripos($niveau, 'Master') !== false)
        return ['bg' => '#ede9fe', 'color' => '#5b21b6', 'border' => '#7c3aed', 'icon' => 'bi-patch-star-fill'];
    if (stripos($niveau, 'CAP') !== false || stripos($niveau, 'BEP') !== false)
        return ['bg' => '#f0fdfa', 'color' => '#0f766e', 'border' => '#14b8a6', 'icon' => 'bi-tools'];
    if (stripos($niveau, 'Formation') !== false)
        return ['bg' => '#dcfce7', 'color' => '#166534', 'border' => '#16a34a', 'icon' => 'bi-lightning-fill'];
    return ['bg' => '#dbeafe', 'color' => '#1e40af', 'border' => '#2563eb', 'icon' => 'bi-book-fill'];
}

$pageTitle = 'Départements & Filières';
$pageKey   = 'departments';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE ══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1e3a5f 0%,#2563eb 55%,#dc2626 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <div style="background:rgba(255,255,255,0.15);border-radius:14px;width:54px;height:54px;display:flex;align-items:center;justify-content:center">
                        <i class="bi bi-diagram-3-fill" style="font-size:1.6rem;color:#fff"></i>
                    </div>
                    <div>
                        <h4 class="text-white fw-bold mb-0">Structure Académique</h4>
                        <span style="color:rgba(255,255,255,0.7);font-size:0.82rem">ISDB &mdash; Année <?= ANNEE_SCOLAIRE_ACTIVE ?></span>
                    </div>
                </div>
            </div>
            <div class="col-auto d-flex gap-3 flex-wrap">
                <?php foreach ([
                    [$nbDepts,    'Départements','#fff'],
                    [$nbFilieres, 'Filières',    '#86efac'],
                    [$nbClasses,  'Classes',     '#fbbf24'],
                    [$nbEtudiants,'Étudiants',   '#fca5a5'],
                ] as [$val, $lab, $col]): ?>
                <div class="text-center" style="background:rgba(255,255,255,0.12);border-radius:12px;padding:10px 18px;min-width:70px">
                    <div style="color:<?= $col ?>;font-weight:700;font-size:1.5rem"><?= $val ?></div>
                    <div style="color:rgba(255,255,255,0.7);font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em"><?= $lab ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══ VUE PAR DÉPARTEMENT (Accordéon hiérarchique) ════════════════════════ -->
<div class="accordion" id="accordeonDepts">
<?php foreach ($departements as $idx => $dept):
    $deptFilieres = array_filter($filieres, fn($f) => $f['departement_id'] == $dept['id']);
    $deptEtudiants = 0;
    $deptClasses   = 0;
    foreach ($deptFilieres as $f) {
        $deptEtudiants += $f['nb_etudiants'];
        $deptClasses   += $f['nb_classes'];
    }
    // Grouper filières du dept par niveau
    $parNiveau = [];
    foreach ($deptFilieres as $f) {
        $parNiveau[$f['niveau']][] = $f;
    }
?>
<div class="accordion-item mb-3 shadow-sm" style="border:none;border-radius:16px;overflow:hidden">

    <!-- En-tête département -->
    <div class="accordion-header">
        <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?>"
                type="button" data-bs-toggle="collapse"
                data-bs-target="#dept<?= $dept['id'] ?>"
                style="background:linear-gradient(135deg,#1e3a5f,#2563eb);color:#fff;border-radius:0;box-shadow:none;padding:18px 24px">
            <div class="d-flex align-items-center gap-3 flex-grow-1">
                <div style="background:rgba(255,255,255,0.2);border-radius:12px;width:48px;height:48px;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem;flex-shrink:0;letter-spacing:-.02em">
                    <?= htmlspecialchars($dept['code']) ?>
                </div>
                <div>
                    <div class="fw-bold" style="font-size:1rem"><?= htmlspecialchars($dept['nom']) ?></div>
                    <div style="font-size:0.78rem;color:rgba(255,255,255,0.75)">
                        <?= $dept['nb_filieres'] ?> filière<?= $dept['nb_filieres']!=1?'s':'' ?>
                        &middot; <?= $deptClasses ?> classe<?= $deptClasses!=1?'s':'' ?>
                        &middot; <?= $deptEtudiants ?> étudiant<?= $deptEtudiants!=1?'s':'' ?>
                    </div>
                </div>
                <!-- Badges niveaux -->
                <div class="ms-auto d-flex gap-2 flex-wrap">
                    <?php foreach (array_keys($parNiveau) as $niv): $nm = niveauMeta($niv); ?>
                    <span class="badge rounded-pill" style="background:rgba(255,255,255,0.2);color:#fff;font-size:0.72rem;padding:4px 10px">
                        <?= count($parNiveau[$niv]) ?> <?= htmlspecialchars(str_replace('Formation Accélérée','FA',$niv)) ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </button>
    </div>

    <!-- Corps accordéon -->
    <div id="dept<?= $dept['id'] ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#accordeonDepts">
        <div class="accordion-body p-0">
            <?php if (empty($deptFilieres)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-diagram-3" style="font-size:2rem;color:#cbd5e1"></i>
                <p class="mt-2 mb-0">Aucune filière dans ce département.</p>
            </div>
            <?php else: ?>

            <?php foreach ($parNiveau as $niv => $nFilières): $nm = niveauMeta($niv); ?>
            <!-- Groupe niveau -->
            <div style="border-bottom:2px solid #f1f5f9">
                <div class="px-4 py-3 d-flex align-items-center gap-2" style="background:#fafafa">
                    <i class="bi <?= $nm['icon'] ?>" style="color:<?= $nm['color'] ?>"></i>
                    <span style="font-weight:700;font-size:0.9rem;color:<?= $nm['color'] ?>"><?= htmlspecialchars($niv) ?></span>
                    <span class="badge rounded-pill ms-1" style="background:<?= $nm['bg'] ?>;color:<?= $nm['color'] ?>;border:1px solid <?= $nm['border'] ?>">
                        <?= count($nFilières) ?> filière<?= count($nFilières)>1?'s':'' ?>
                    </span>
                </div>

                <!-- Filières de ce niveau -->
                <div class="row g-0">
                    <?php foreach ($nFilières as $filiere):
                        $fClasses = $classesByFiliere[$filiere['id']] ?? [];
                    ?>
                    <div class="col-12 border-top" style="border-color:#f1f5f9 !important">
                        <div class="row align-items-start g-0">
                            <!-- Info filière -->
                            <div class="col-md-4 p-4" style="border-right:1px solid #f1f5f9">
                                <div class="d-flex align-items-start gap-3">
                                    <div style="background:<?= $nm['bg'] ?>;color:<?= $nm['color'] ?>;border:1px solid <?= $nm['border'] ?>;border-radius:10px;padding:6px 10px;font-size:0.78rem;font-weight:700;font-family:monospace;flex-shrink:0">
                                        <?= htmlspecialchars($filiere['code']) ?>
                                    </div>
                                    <div>
                                        <div class="fw-semibold" style="font-size:0.9rem;color:#1e293b"><?= htmlspecialchars($filiere['nom']) ?></div>
                                        <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px">
                                            <?= $filiere['duree'] ?> an<?= $filiere['duree']>1?'s':'' ?> de formation
                                        </div>
                                        <div class="mt-2 d-flex gap-2 flex-wrap">
                                            <span style="font-size:0.75rem;background:#eff6ff;color:#2563eb;border-radius:6px;padding:2px 8px">
                                                <i class="bi bi-mortarboard me-1"></i><?= $filiere['nb_classes'] ?> classe<?= $filiere['nb_classes']!=1?'s':'' ?>
                                            </span>
                                            <span style="font-size:0.75rem;background:#fef2f2;color:#dc2626;border-radius:6px;padding:2px 8px">
                                                <i class="bi bi-people me-1"></i><?= $filiere['nb_etudiants'] ?> étud.
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Classes de la filière -->
                            <div class="col-md-8 p-4">
                                <?php if (empty($fClasses)): ?>
                                <span class="text-muted" style="font-size:0.82rem;font-style:italic">Aucune classe cette année</span>
                                <?php else: ?>
                                <div class="d-flex flex-wrap gap-3">
                                    <?php foreach ($fClasses as $cl):
                                        $inscPct = $cl['capacite'] > 0 ? round($cl['nb_etudiants'] / $cl['capacite'] * 100) : 0;
                                        $barColor = $inscPct > 85 ? '#dc2626' : ($inscPct > 60 ? '#f59e0b' : '#2563eb');
                                        $niveauLabel = match($niv) {
                                            'BTS'    => 'BTS ' . $cl['niveau'],
                                            'Master' => 'M' . $cl['niveau'],
                                            'CAP'    => 'CAP ' . $cl['niveau'],
                                            default  => 'L' . $cl['niveau'],
                                        };
                                    ?>
                                    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:14px 18px;min-width:150px;box-shadow:0 1px 3px rgba(0,0,0,.05)">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill" style="background:<?= $nm['bg'] ?>;color:<?= $nm['color'] ?>;font-size:0.72rem"><?= $niveauLabel ?></span>
                                            <span style="font-size:0.7rem;color:#94a3b8"><?= htmlspecialchars($cl['code']) ?></span>
                                        </div>
                                        <div class="fw-semibold mb-2" style="font-size:0.82rem;color:#1e293b"><?= htmlspecialchars($cl['nom']) ?></div>
                                        <!-- Jauge remplissage -->
                                        <div style="height:5px;background:#e2e8f0;border-radius:10px;margin-bottom:4px">
                                            <div style="height:100%;width:<?= min(100,$inscPct) ?>%;background:<?= $barColor ?>;border-radius:10px"></div>
                                        </div>
                                        <div style="font-size:0.72rem;color:#64748b">
                                            <i class="bi bi-people me-1"></i><?= $cl['nb_etudiants'] ?> / <?= $cl['capacite'] ?> places
                                            <span style="float:right;color:<?= $barColor ?>;font-weight:600"><?= $inscPct ?>%</span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php if (empty($departements)): ?>
<div class="card text-center py-5" style="border:2px dashed #e2e8f0;border-radius:16px">
    <i class="bi bi-building-x" style="font-size:3rem;color:#cbd5e1"></i>
    <p class="mt-3 text-muted">Aucun département enregistré. Contactez l'administrateur.</p>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
