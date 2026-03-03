<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireLogin();

$db = Database::getInstance()->getConnection();

// ══ TRAITEMENT POST ══════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if (in_array($action, ['add_fa', 'edit_fa'])) {
        $code     = strtoupper(sanitize($_POST['code'] ?? ''));
        $intitule = sanitize($_POST['intitule'] ?? '');
        $desc     = sanitize($_POST['description'] ?? '');
        $duree    = (int)($_POST['duree_jours'] ?? 0) ?: null;
        $cout     = !empty($_POST['cout']) ? (float)$_POST['cout'] : null;
        if (empty($code) || empty($intitule)) {
            setFlash('danger', 'Code et intitulé requis.');
        } else {
            try {
                if ($action === 'add_fa') {
                    $db->prepare("INSERT INTO formations_accelerees (code,intitule,description,duree_jours,cout,is_active) VALUES (?,?,?,?,?,1)")
                       ->execute([$code, $intitule, $desc, $duree, $cout]);
                    logActivity('ADD_FA', 'formations_accelerees', $db->lastInsertId());
                    setFlash('success', "Formation « {$intitule} » ajoutée.");
                } else {
                    $id = (int)$_POST['id'];
                    $db->prepare("UPDATE formations_accelerees SET code=?,intitule=?,description=?,duree_jours=?,cout=? WHERE id=?")
                       ->execute([$code, $intitule, $desc, $duree, $cout, $id]);
                    logActivity('EDIT_FA', 'formations_accelerees', $id);
                    setFlash('success', "Formation « {$intitule} » modifiée.");
                }
            } catch (PDOException $e) {
                setFlash('danger', 'Erreur : ' . ($e->getCode() == 23000 ? 'Ce code existe déjà.' : $e->getMessage()));
            }
        }
    } elseif ($action === 'delete_fa') {
        $id = (int)$_POST['id'];
        $db->prepare("DELETE FROM formations_accelerees WHERE id=?")->execute([$id]);
        logActivity('DELETE_FA', 'formations_accelerees', $id);
        setFlash('success', 'Formation supprimée.');
    } elseif ($action === 'toggle_fa') {
        $id = (int)$_POST['id'];
        $db->prepare("UPDATE formations_accelerees SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        setFlash('success', 'Statut mis à jour.');
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// ══ DONNÉES ══════════════════════════════════════════════════════════════════
$formations = $db->query("SELECT * FROM formations_accelerees ORDER BY is_active DESC, code")->fetchAll();
$nbTotal    = count($formations);
$nbActives  = count(array_filter($formations, fn($f) => $f['is_active']));

$pageTitle = 'Formations Accélérées';
$pageKey   = 'formations';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<?= renderFlash() ?>

<!-- ══ BANNIÈRE ══════════════════════════════════════════════════════════════ -->
<div class="card mb-4" style="background:linear-gradient(135deg,#064e3b 0%,#059669 60%,#10b981 100%);border:none;border-radius:16px;overflow:hidden">
    <div class="card-body py-4 px-4">
        <div class="row align-items-center g-3">
            <div class="col">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= BASE_URL ?>IMG/ACC.jpg"
                         style="width:54px;height:54px;border-radius:14px;object-fit:cover;border:2px solid rgba(255,255,255,.3);flex-shrink:0">
                    <div>
                        <h4 class="text-white fw-bold mb-0"><i class="bi bi-lightning-charge-fill me-2"></i>Formations Accélérées</h4>
                        <span style="color:rgba(255,255,255,.75);font-size:0.82rem">Diplômes qualifiants professionnels &mdash; ISDB</span>
                    </div>
                </div>
            </div>
            <div class="col-auto d-flex gap-3 flex-wrap">
                <?php foreach ([
                    [$nbTotal,   'Total',   '#fff'],
                    [$nbActives, 'Actives', '#6ee7b7'],
                ] as [$val, $lab, $col]): ?>
                <div class="text-center" style="background:rgba(255,255,255,.12);border-radius:12px;padding:10px 18px;min-width:70px">
                    <div style="color:<?= $col ?>;font-weight:700;font-size:1.5rem"><?= $val ?></div>
                    <div style="color:rgba(255,255,255,.7);font-size:0.7rem;text-transform:uppercase;letter-spacing:.05em"><?= $lab ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- ══ BARRE ACTIONS ════════════════════════════════════════════════════════ -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <span class="text-muted" style="font-size:0.88rem"><?= $nbTotal ?> formation(s) enregistrée(s)</span>
    <button class="btn text-white fw-semibold rounded-pill px-4" style="background:linear-gradient(135deg,#064e3b,#059669)"
            data-bs-toggle="modal" data-bs-target="#modalFA" onclick="resetFaModal()">
        <i class="bi bi-plus-circle-fill me-2"></i>Nouvelle Formation
    </button>
</div>

<!-- ══ TABLEAU ══════════════════════════════════════════════════════════════ -->
<div class="card shadow-sm" style="border:none;border-radius:16px;overflow:hidden">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead style="background:#f0fdf4">
                    <tr>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600;padding:14px 16px">CODE</th>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600">INTITULÉ</th>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600">DURÉE</th>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600">COÛT</th>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600">STATUT</th>
                        <th style="font-size:0.78rem;color:#059669;font-weight:600;width:110px">ACTIONS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($formations as $fa): ?>
                    <tr style="border-bottom:1px solid #f0fdf4;<?= $fa['is_active'] ? '' : 'opacity:.55' ?>">
                        <td style="padding:14px 16px">
                            <code style="background:#d1fae5;color:#065f46;padding:3px 8px;border-radius:6px;font-weight:700"><?= htmlspecialchars($fa['code']) ?></code>
                        </td>
                        <td>
                            <div class="fw-semibold" style="font-size:0.9rem;color:#1e293b"><?= htmlspecialchars($fa['intitule']) ?></div>
                            <?php if (!empty($fa['description'])): ?>
                            <div style="font-size:0.75rem;color:#94a3b8;margin-top:2px"><?= htmlspecialchars(mb_substr($fa['description'],0,70)) ?><?= mb_strlen($fa['description'])>70?'...':'' ?></div>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.85rem;color:#475569"><?= $fa['duree_jours'] ? $fa['duree_jours'] . ' jours' : '—' ?></td>
                        <td style="font-size:0.85rem;color:#475569"><?= $fa['cout'] ? number_format($fa['cout'], 0, ',', ' ') . ' FCFA' : '—' ?></td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="toggle_fa">
                                <input type="hidden" name="id" value="<?= $fa['id'] ?>">
                                <button type="submit" class="badge rounded-pill border-0"
                                        style="background:<?= $fa['is_active'] ? '#dcfce7' : '#f1f5f9' ?>;color:<?= $fa['is_active'] ? '#166534' : '#64748b' ?>;padding:5px 12px;cursor:pointer;font-size:0.75rem">
                                    <i class="bi <?= $fa['is_active'] ? 'bi-check-circle-fill' : 'bi-pause-circle' ?> me-1"></i><?= $fa['is_active'] ? 'Active' : 'Inactive' ?>
                                </button>
                            </form>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button class="btn btn-sm rounded-3"
                                        style="background:#d1fae5;color:#059669;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center"
                                        onclick='editFa(<?= json_encode($fa) ?>)'>
                                    <i class="bi bi-pencil-fill" style="font-size:0.78rem"></i>
                                </button>
                                <form method="POST" onsubmit="return confirm('Supprimer « <?= htmlspecialchars(addslashes($fa['intitule'])) ?> » ?')">
                                    <input type="hidden" name="action" value="delete_fa">
                                    <input type="hidden" name="id" value="<?= $fa['id'] ?>">
                                    <button class="btn btn-sm rounded-3" style="background:#fef2f2;color:#dc2626;border:none;width:34px;height:34px;display:flex;align-items:center;justify-content:center">
                                        <i class="bi bi-trash-fill" style="font-size:0.78rem"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($formations)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">
                        <i class="bi bi-lightning-charge" style="font-size:2.5rem;color:#6ee7b7"></i>
                        <p class="mt-2 mb-0">Aucune formation accélérée enregistrée.</p>
                    </td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ══ MODAL ═════════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="modalFA" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border:none;border-radius:20px;overflow:hidden">
            <div id="faModalHeader" style="background:linear-gradient(135deg,#064e3b,#059669);padding:20px 24px">
                <div class="d-flex align-items-center justify-content-between">
                    <h5 id="faModalTitle" class="text-white fw-bold mb-0"><i class="bi bi-plus-circle me-2"></i>Nouvelle Formation Accélérée</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <form method="POST">
                    <input type="hidden" name="action" id="faAction" value="add_fa">
                    <input type="hidden" name="id"     id="faId">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Code * <small class="text-muted">(ex: FA-SBI)</small></label>
                            <input type="text" name="code" id="faCode" class="form-control" style="border-radius:10px;font-family:monospace;font-weight:700;text-transform:uppercase" required placeholder="FA-SBI" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Intitulé *</label>
                            <input type="text" name="intitule" id="faIntitule" class="form-control" style="border-radius:10px" required placeholder="Ex: Secrétariat Bureautique Informatique">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Description</label>
                            <textarea name="description" id="faDesc" class="form-control" style="border-radius:10px" rows="3" placeholder="Contenu, compétences visées, diplôme obtenu..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Durée (jours)</label>
                            <input type="number" name="duree_jours" id="faDuree" class="form-control" style="border-radius:10px" min="1" placeholder="Ex: 90">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" style="font-size:0.85rem">Coût (FCFA)</label>
                            <input type="number" name="cout" id="faCout" class="form-control" style="border-radius:10px" min="0" step="1000" placeholder="Ex: 150000">
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-end mt-4">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn text-white fw-semibold rounded-pill px-5" style="background:linear-gradient(135deg,#064e3b,#059669)">
                            <i class="bi bi-check-circle-fill me-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
$formationsJson = json_encode(array_map(fn($f) => [
    'id'          => $f['id'],
    'code'        => $f['code'],
    'intitule'    => $f['intitule'],
    'description' => $f['description'] ?? '',
    'duree_jours' => $f['duree_jours'],
    'cout'        => $f['cout'],
], $formations));

$extraJS = <<<JS
<script>
const formations = {$formationsJson};

function resetFaModal() {
    document.getElementById('faAction').value = 'add_fa';
    document.getElementById('faId').value = '';
    document.getElementById('faModalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Nouvelle Formation Accélérée';
    document.getElementById('faModalHeader').style.background = 'linear-gradient(135deg,#064e3b,#059669)';
    ['faCode','faIntitule','faDesc','faDuree','faCout'].forEach(id => {
        const el = document.getElementById(id); if (el) el.value = '';
    });
}

function editFa(fa) {
    document.getElementById('faAction').value   = 'edit_fa';
    document.getElementById('faId').value       = fa.id;
    document.getElementById('faModalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Modifier : ' + fa.intitule;
    document.getElementById('faModalHeader').style.background = 'linear-gradient(135deg,#065f46,#047857)';
    document.getElementById('faCode').value     = fa.code;
    document.getElementById('faIntitule').value = fa.intitule;
    document.getElementById('faDesc').value     = fa.description || '';
    document.getElementById('faDuree').value    = fa.duree_jours || '';
    document.getElementById('faCout').value     = fa.cout || '';
    new bootstrap.Modal(document.getElementById('modalFA')).show();
}
</script>
JS;
?>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
