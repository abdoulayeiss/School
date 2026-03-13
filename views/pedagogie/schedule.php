<?php
$pageTitle = "Emplois du Temps";
$pageKey   = "schedule";
require_once __DIR__ . '/../../views/layouts/main.php';
require_once __DIR__ . '/../../config/database.php';
$db = Database::getInstance()->getConnection();
$departements = $db->query("SELECT id,nom FROM departements ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
$filieres     = $db->query("SELECT id,nom,departement_id FROM filieres ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);
echo renderFlash();
?>

<style>
/* ── Toolbar écran ── */
.edt-toolbar{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 18px;margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.edt-toolbar label{font-size:.75rem;font-weight:600;color:#374151;display:block;margin-bottom:3px}
.edt-toolbar input,.edt-toolbar select{font-size:.82rem;border-radius:6px;border:1px solid #d1d5db;padding:5px 10px;height:32px}

/* ── Feuille emploi du temps ── */
#edt-sheet{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:20px;max-width:960px;margin:0 auto}

/* ── En-tête établissement ── */
.edt-hdr-tbl{width:100%;border-collapse:collapse;border:1.5px solid #1e3a5f;margin-bottom:12px}
.edt-hdr-tbl td{border:none;padding:3px 8px;font-size:.78rem;vertical-align:middle}
.edt-hdr-tbl .lbl{font-weight:600;color:#374151;font-size:.74rem;width:22%;background:#fff}
.edt-logo-cell{border-right:2px solid #1e3a5f !important;text-align:center;padding:8px 10px !important;width:130px}
.edt-badge-cell{border-left:2px solid #1e3a5f !important;text-align:center;padding:8px 12px !important;width:150px;background:#1e3a5f;color:#fff}
.edt-badge-title{font-size:.9rem;font-weight:800;line-height:1.3}
.edt-badge-sub{font-size:.75rem;font-weight:600;margin-top:4px;opacity:.9}

/* ── Champs info filière ── */
.edt-info{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 16px;margin-bottom:14px;display:grid;grid-template-columns:repeat(3,1fr);gap:8px 20px}
.edt-info-field label{font-size:.7rem;font-weight:600;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;display:block;margin-bottom:2px}
.edt-info-field .val{font-size:.82rem;color:#1e293b;font-weight:600;border-bottom:1px dashed #cbd5e1;padding-bottom:2px;min-height:20px;cursor:text}
.edt-info-field .val:focus{outline:none;border-bottom:1.5px solid #3b82f6;background:#eff6ff}
.edt-info-field .val:empty::before{content:attr(data-ph);color:#cbd5e1;font-weight:400}

/* ── Grille ── */
.edt-wrap{overflow-x:auto}
.edt-table{border-collapse:collapse;width:100%;min-width:600px}
.edt-table thead th{background:#1e3a5f;color:#fff;padding:9px 8px;font-size:.78rem;font-weight:600;text-align:center;border:1px solid #16325a;min-width:110px}
.edt-table thead th.th-time{width:88px;min-width:88px;background:#16325a;font-size:.72rem}
.edt-table thead th[contenteditable]:focus{outline:2px solid #60a5fa;background:#1e4a7f}
.edt-table td.td-time{background:#f1f5f9;font-weight:700;font-size:.72rem;color:#374151;text-align:center;padding:5px 4px;border:1px solid #e2e8f0;white-space:nowrap}
.edt-table td.td-time[contenteditable]:focus{outline:2px solid #3b82f6;background:#e0f2fe}
.edt-table td.td-cell{border:1px solid #e2e8f0;vertical-align:top;padding:5px 6px;height:68px;font-size:.74rem;color:#1e293b;transition:background .12s;line-height:1.4}
.edt-table td.td-cell:empty::before{content:attr(data-ph);color:#d1d5db;font-size:.7rem}
.edt-table td.td-cell:focus{outline:2px solid #3b82f6;background:#eff6ff}
.edt-table td.td-cell:hover:not(:focus){background:#f8fafc}
.edt-table tbody tr:nth-child(even) td.td-cell{background:#fafafa}
td.td-del,th.th-del{width:26px;min-width:26px;border:1px solid #e2e8f0;text-align:center;padding:0;background:#fff}
.btn-del-row{background:none;border:none;color:#fca5a5;cursor:pointer;font-size:.9rem;padding:0 3px}
.btn-del-row:hover{color:#ef4444}

@media print{
    .edt-toolbar,.edt-actions,#sidebar,#topbar,td.td-del,th.th-del{display:none!important}
    #edt-sheet{border:none;padding:0;max-width:100%}
    .edt-hdr-tbl thead th,.edt-badge-cell{background:#1e3a5f!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .edt-table thead th{background:#1e3a5f!important;color:#fff!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .edt-table td.td-time{background:#f1f5f9!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .edt-info{background:#f8fafc!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    .edt-table td.td-cell:empty::before,.edt-info-field .val:empty::before{content:''}
    .edt-wrap{overflow:visible!important}
}
</style>

<!-- Actions écran -->
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0" style="color:#1e3a5f;font-weight:700"><i class="bi bi-calendar3-week me-2"></i>Emplois du Temps</h4>
    <div class="edt-actions d-flex gap-2">
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Imprimer
        </button>
        <button class="btn btn-sm" style="background:#1e3a5f;color:#fff" onclick="exportPDF()">
            <i class="bi bi-file-earmark-pdf me-1"></i>PDF
        </button>
    </div>
</div>

<!-- Barre outils (écran uniquement) -->
<div class="edt-toolbar">
    <div>
        <label>Département</label>
        <select id="sel-dept" onchange="filterFilieres()" style="width:200px">
            <option value="">— Sélectionner —</option>
            <?php foreach($departements as $d): ?>
            <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Filière</label>
        <select id="sel-filiere" onchange="syncFiliere()" style="width:220px">
            <option value="">— Sélectionner —</option>
            <?php foreach($filieres as $f): ?>
            <option value="<?= $f['id'] ?>" data-dept="<?= $f['departement_id'] ?>" data-nom="<?= htmlspecialchars($f['nom']) ?>"><?= htmlspecialchars($f['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label>Semestre</label>
        <select id="sel-sem" onchange="syncSem()" style="width:130px">
            <option value="Semestre 1">Semestre 1</option>
            <option value="Semestre 2">Semestre 2</option>
        </select>
    </div>
    <div>
        <label>Année scolaire</label>
        <select id="sel-annee" onchange="syncAnnee()" style="width:120px">
            <option value="2024-2025">2024-2025</option>
            <option value="2025-2026" selected>2025-2026</option>
        </select>
    </div>
    <div class="ms-auto">
        <label>&nbsp;</label>
        <button class="btn btn-sm btn-outline-primary" onclick="addRow()" style="height:32px">
            <i class="bi bi-plus-circle me-1"></i>Ajouter créneau
        </button>
    </div>
</div>

<!-- ═══════════════ FEUILLE EDT (imprimable) ═══════════════ -->
<div id="edt-sheet">

    <!-- En-tête établissement -->
    <table class="edt-hdr-tbl">
        <tr>
            <td class="edt-logo-cell" rowspan="4">
                <img src="/school_app/IMG/Logo officiel.jpg" alt="ISDB"
                     style="height:50px;object-fit:contain;display:block;margin:0 auto 3px">
                <div style="font-size:.58rem;font-weight:800;color:#1e3a5f;text-transform:uppercase;line-height:1.2">
                    Institut Supérieur<br>Dakar Banlieue
                </div>
                <div style="font-size:.5rem;color:#6b7280;margin-top:2px;line-height:1.4">
                    Agrément<br>
                    Arrêté N°007197/MESRI<br>
                    N°0091/AG/MESUCUR/DES/DFS
                </div>
            </td>
            <td class="lbl">Année académique :</td>
            <td id="hdr-annee" style="font-weight:600">2025-2026</td>
            <td class="edt-badge-cell" rowspan="4">
                <div class="edt-badge-title">Emploi du Temps</div>
                <div class="edt-badge-sub" id="hdr-sem-badge">Semestre 1</div>
            </td>
        </tr>
        <tr>
            <td class="lbl">Département :</td>
            <td id="hdr-dept">—</td>
        </tr>
        <tr>
            <td class="lbl">Filière :</td>
            <td id="hdr-filiere">—</td>
        </tr>
        <tr>
            <td class="lbl">Classe :</td>
            <td><span id="hdr-classe" contenteditable="true" spellcheck="false"
                      style="border-bottom:1px dashed #cbd5e1;padding-bottom:1px;cursor:text;min-width:80px;display:inline-block"
                      data-ph="ex: BTS 1">&#8203;</span></td>
        </tr>
    </table>

    <!-- Grille emploi du temps -->
    <div class="edt-wrap" id="edt-grid">
        <table class="edt-table" id="edt-tbl">
            <thead>
                <tr>
                    <th class="th-time">Horaire</th>
                    <th contenteditable="true" spellcheck="false">Lundi</th>
                    <th contenteditable="true" spellcheck="false">Mardi</th>
                    <th contenteditable="true" spellcheck="false">Mercredi</th>
                    <th contenteditable="true" spellcheck="false">Jeudi</th>
                    <th contenteditable="true" spellcheck="false">Vendredi</th>
                    <th contenteditable="true" spellcheck="false">Samedi</th>
                    <th class="th-del"></th>
                </tr>
            </thead>
            <tbody id="edt-body"></tbody>
        </table>
    </div>

</div><!-- fin edt-sheet -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
const ALL_FILIERES = <?= json_encode(array_values($filieres)) ?>;
const NCOLS = 6;

const defaultHoraires = ['08:00 – 10:00','10:00 – 12:00','14:00 – 16:00','16:00 – 18:00'];

function addRow(horaire) {
    const tbody = document.getElementById('edt-body');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td class="td-time" contenteditable="true" spellcheck="false">${horaire||''}</td>
        ${Array(NCOLS).fill(`<td class="td-cell" contenteditable="true" spellcheck="false" data-ph="Cliquer pour saisir…"></td>`).join('')}
        <td class="td-del"><button class="btn-del-row" title="Supprimer" onclick="delRow(this)">✕</button></td>`;
    tbody.appendChild(tr);
}

function delRow(btn) {
    if (!confirm('Supprimer ce créneau ?')) return;
    btn.closest('tr').remove();
}

/* Sync filtres → en-tête */
function filterFilieres() {
    const dept = document.getElementById('sel-dept').value;
    const sel  = document.getElementById('sel-filiere');
    [...sel.options].forEach(o => { if (!o.value) return; o.hidden = dept && o.dataset.dept !== dept; });
    sel.value = '';
    document.getElementById('hdr-filiere').textContent = '—';
}

function syncFiliere() {
    const sel = document.getElementById('sel-filiere');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('hdr-filiere').textContent = opt?.dataset?.nom || '—';
    // Sync dept
    const deptId = opt?.dataset?.dept;
    if (deptId) {
        const deptOpt = document.querySelector(`#sel-dept option[value="${deptId}"]`);
        document.getElementById('hdr-dept').textContent = deptOpt?.textContent || '—';
        document.getElementById('sel-dept').value = deptId;
    }
}

function syncSem() {
    const v = document.getElementById('sel-sem').value;
    document.getElementById('hdr-sem-badge').textContent = v;
}

function syncAnnee() {
    document.getElementById('hdr-annee').textContent = document.getElementById('sel-annee').value;
}

/* Export PDF */
function exportPDF() {
    const sheet = document.getElementById('edt-sheet');
    const filiere = document.getElementById('hdr-filiere').textContent || 'EDT';
    document.querySelectorAll('.td-del,.th-del').forEach(el => el.style.display = 'none');
    html2pdf().set({
        margin: [8,5,8,5],
        filename: filiere + '.pdf',
        image: {type:'jpeg', quality:.98},
        html2canvas: {scale:2, useCORS:true, scrollY:0},
        jsPDF: {unit:'mm', format:'a4', orientation:'landscape'}
    }).from(sheet).save().then(() => {
        document.querySelectorAll('.td-del,.th-del').forEach(el => el.style.display = '');
    });
}

// Init
defaultHoraires.forEach(h => addRow(h));
syncSem();
syncAnnee();
</script>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
