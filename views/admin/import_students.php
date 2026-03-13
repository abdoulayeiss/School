<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';
requireRole('admin', 'pedagogie');

$db = Database::getInstance()->getConnection();

// ── Charger les classes disponibles ──────────────────────────────
$classes = $db->query("
    SELECT c.id, c.code, c.nom, f.niveau AS filiere_niveau, c.annee_scolaire
    FROM classes c
    JOIN filieres f ON f.id = c.filiere_id
    ORDER BY c.annee_scolaire DESC, f.niveau, c.nom
")->fetchAll(PDO::FETCH_ASSOC);

$classesJson = json_encode($classes, JSON_UNESCAPED_UNICODE);

// ── GET : export Excel (JSON pour SheetJS) ────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    header('Content-Type: application/json; charset=utf-8');
    $rows = $db->query("
        SELECT s.matricule,
               s.prenom, s.nom, s.sexe,
               DATE_FORMAT(s.date_naissance,'%d/%m/%Y') AS date_naissance,
               COALESCE(s.lieu_naissance,'')  AS lieu_naissance,
               COALESCE(s.nationalite,'')     AS nationalite,
               COALESCE(s.telephone,'')       AS telephone,
               COALESCE(s.email,'')           AS email,
               COALESCE(s.cni,'')             AS cni,
               COALESCE(s.adresse_permanente,'') AS adresse,
               COALESCE(s.ville,'')           AS ville,
               s.type_cours,
               COALESCE(s.niveau_etude,'')    AS niveau_etude,
               COALESCE(c.code,'')            AS classe_code,
               COALESCE(c.nom,'')             AS classe_nom,
               COALESCE(s.annee_scolaire,'')  AS annee_scolaire
        FROM students s
        LEFT JOIN classes c ON c.id = s.classe_id
        WHERE s.is_active = 1
        ORDER BY s.annee_scolaire DESC, s.nom, s.prenom
    ")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── POST : import JSON ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import_json') {
    header('Content-Type: application/json; charset=utf-8');

    $rows      = json_decode($_POST['rows'] ?? '[]', true);
    $annee     = sanitize($_POST['annee_scolaire'] ?? ANNEE_SCOLAIRE_ACTIVE);
    $classeId  = (int)($_POST['classe_id'] ?? 0) ?: null;

    if (!is_array($rows) || empty($rows)) {
        echo json_encode(['ok' => false, 'msg' => 'Aucune donnée reçue.']);
        exit;
    }

    $inserted = $skipped = $errors = 0;
    $details  = [];

    $stmtCheck = $db->prepare("SELECT id FROM students WHERE LOWER(TRIM(nom))=LOWER(TRIM(?)) AND LOWER(TRIM(prenom))=LOWER(TRIM(?)) LIMIT 1");

    foreach ($rows as $i => $r) {
        $prenom = trim($r['prenom'] ?? '');
        $nom    = trim($r['nom']    ?? '');
        if (!$prenom || !$nom) { $skipped++; continue; }

        // doublon ?
        $stmtCheck->execute([$nom, $prenom]);
        if ($stmtCheck->fetchColumn()) {
            $details[] = ['ligne' => $i + 2, 'nom' => "$prenom $nom", 'statut' => 'ignoré (existe déjà)'];
            $skipped++;
            continue;
        }

        // Matricule auto
        $maxId     = (int)$db->query("SELECT COALESCE(MAX(id),0) FROM students")->fetchColumn();
        $matricule = 'ISDB-' . date('Y') . '-' . str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);

        $sexe      = strtoupper(trim($r['sexe'] ?? 'M'));
        if (!in_array($sexe, ['M','F'])) $sexe = 'M';
        $typeCours = strtolower(trim($r['type_cours'] ?? 'jour'));
        if (!in_array($typeCours, ['jour','soir'])) $typeCours = 'jour';

        // Date naissance : accepte DD/MM/YYYY ou YYYY-MM-DD
        $dn = trim($r['date_naissance'] ?? '');
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $dn, $m)) {
            $dn = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dn)) $dn = null;

        // Classe : prendre celle passée en global ou celle dans la ligne
        $rowClasse = $classeId;
        if (!$rowClasse && !empty($r['classe_code'])) {
            $sc = $db->prepare("SELECT id FROM classes WHERE LOWER(code)=LOWER(?) LIMIT 1");
            $sc->execute([trim($r['classe_code'])]);
            $rowClasse = $sc->fetchColumn() ?: null;
        }

        try {
            $db->prepare("
                INSERT INTO students
                    (matricule, nom, prenom, sexe, date_naissance, lieu_naissance,
                     nationalite, telephone, email, cni, adresse_permanente, ville,
                     type_cours, niveau_etude, classe_id, annee_scolaire, is_active)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)
            ")->execute([
                $matricule,
                $nom, $prenom, $sexe, $dn,
                trim($r['lieu_naissance']   ?? ''),
                trim($r['nationalite']      ?? 'Sénégalaise'),
                trim($r['telephone']        ?? ''),
                trim($r['email']            ?? ''),
                trim($r['cni']              ?? ''),
                trim($r['adresse']          ?? ''),
                trim($r['ville']            ?? ''),
                $typeCours,
                trim($r['niveau_etude']     ?? ''),
                $rowClasse,
                $annee,
            ]);
            $inserted++;
            $details[] = ['ligne' => $i + 2, 'nom' => "$prenom $nom", 'statut' => 'importé', 'matricule' => $matricule];
        } catch (Exception $e) {
            $errors++;
            $details[] = ['ligne' => $i + 2, 'nom' => "$prenom $nom", 'statut' => 'erreur: ' . $e->getMessage()];
        }
    }

    echo json_encode(['ok' => true, 'inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors, 'details' => $details]);
    exit;
}

// ── Template CSV download ─────────────────────────────────────────
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="modele_import_etudiants.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
    fputcsv($out, ['Prénom','Nom','Sexe (M/F)','Date naissance (JJ/MM/AAAA)','Lieu naissance',
                   'Nationalité','Téléphone','Email','CNI','Adresse','Ville',
                   'Type cours (jour/soir)','Niveau étude','Code classe'], ';');
    // Exemples
    fputcsv($out, ['Fatou','Diallo','F','15/03/2002','Dakar','Sénégalaise','771234567','fatou@email.com','123456789','Parcelles Unité 6','Dakar','jour','Terminale','L1-TL-2526'], ';');
    fputcsv($out, ['Mamadou','Ndiaye','M','22/07/2001','Thiès','Sénégalaise','785432100','','','','Thiès','soir','Licence 1','M1-CF-2526'], ';');
    fclose($out);
    exit;
}

$pageTitle = "Import Étudiants";
$pageKey   = 'import_students';
require_once __DIR__ . '/../../views/layouts/main.php';
?>

<div class="container-fluid py-4">

  <!-- En-tête -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
      <h4 class="fw-700 mb-1"><i class="bi bi-file-earmark-spreadsheet-fill me-2 text-success"></i>Import d'étudiants — Excel / CSV</h4>
      <p class="text-muted small mb-0">Importez une liste d'étudiants depuis un fichier Excel (.xlsx, .xls) ou CSV.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="students.php?add=1" class="btn btn-primary rounded-pill px-4 fw-600">
        <i class="bi bi-person-plus-fill me-2"></i>Inscrire un étudiant
      </a>
      <button class="btn btn-success rounded-pill px-4 fw-600" onclick="exportExcel(this)">
        <i class="bi bi-file-earmark-excel-fill me-2"></i>Télécharger Excel étudiants
      </button>
      <a href="?template=1" class="btn btn-outline-secondary rounded-pill px-4">
        <i class="bi bi-download me-2"></i>Modèle CSV
      </a>
    </div>
  </div>

  <!-- Étape 1 : Upload -->
  <div class="card border-0 shadow-sm mb-4" id="stepUpload">
    <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
      <span class="badge bg-primary rounded-pill me-2">1</span>
      <strong>Choisir le fichier Excel ou CSV</strong>
    </div>
    <div class="card-body">
      <div id="dropZone" class="border border-2 border-dashed rounded-3 p-5 text-center"
           style="border-color:#cbd5e1!important;cursor:pointer;background:#f8fafc;transition:.2s"
           ondragover="event.preventDefault();this.style.borderColor='#2563eb';this.style.background='#eff6ff'"
           ondragleave="this.style.borderColor='#cbd5e1';this.style.background='#f8fafc'"
           ondrop="handleDrop(event)">
        <i class="bi bi-cloud-upload" style="font-size:2.5rem;color:#94a3b8"></i>
        <p class="mt-2 mb-1 fw-600 text-secondary">Glissez-déposez votre fichier ici</p>
        <p class="text-muted small mb-3">ou</p>
        <label class="btn btn-primary px-4">
          <i class="bi bi-folder2-open me-2"></i>Parcourir
          <input type="file" id="fileInput" accept=".xlsx,.xls,.csv,.ods" class="d-none">
        </label>
        <p class="text-muted small mt-3 mb-0">Formats acceptés : .xlsx, .xls, .csv</p>
      </div>
      <div id="fileInfo" class="d-none alert alert-success mt-3 mb-0 py-2 d-flex align-items-center gap-2">
        <i class="bi bi-file-earmark-check-fill fs-5"></i>
        <span id="fileInfoText"></span>
        <button type="button" class="btn btn-sm btn-outline-danger ms-auto rounded-pill" onclick="resetFile()">
          <i class="bi bi-x me-1"></i>Changer
        </button>
      </div>
    </div>
  </div>

  <!-- Étape 2 : Mapper colonnes -->
  <div class="card border-0 shadow-sm mb-4 d-none" id="stepMap">
    <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
      <span class="badge bg-primary rounded-pill me-2">2</span>
      <strong>Associer les colonnes</strong>
      <span class="text-muted small ms-2">— faites correspondre les colonnes de votre fichier aux champs de l'application</span>
    </div>
    <div class="card-body">
      <div id="mapGrid" class="row g-3"></div>
    </div>
  </div>

  <!-- Étape 3 : Options + Aperçu -->
  <div class="card border-0 shadow-sm mb-4 d-none" id="stepPreview">
    <div class="card-header bg-white border-bottom-0 pt-3 pb-2 d-flex align-items-center gap-3">
      <div><span class="badge bg-primary rounded-pill me-2">3</span><strong>Aperçu & Options d'import</strong></div>
      <span class="badge bg-secondary rounded-pill ms-auto" id="rowCountBadge">0 lignes</span>
    </div>
    <div class="card-body">

      <!-- Options globales -->
      <div class="row g-3 mb-4 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-600">Année scolaire</label>
          <select id="optAnnee" class="form-select">
            <?php
            $annees = $db->query("SELECT DISTINCT annee_scolaire FROM classes ORDER BY annee_scolaire DESC")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($annees as $a): ?>
              <option value="<?= htmlspecialchars($a) ?>" <?= $a === ANNEE_SCOLAIRE_ACTIVE ? 'selected' : '' ?>>
                <?= htmlspecialchars($a) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-5">
          <label class="form-label small fw-600">Assigner à une classe <span class="text-muted fw-400">(optionnel — remplace la colonne "Code classe")</span></label>
          <select id="optClasse" class="form-select">
            <option value="">— Pas d'assignation globale —</option>
            <?php
            $anneeGroupe = '';
            foreach ($classes as $cl):
                if ($cl['annee_scolaire'] !== $anneeGroupe) {
                    if ($anneeGroupe) echo '</optgroup>';
                    echo '<optgroup label="Année ' . htmlspecialchars($cl['annee_scolaire']) . '">';
                    $anneeGroupe = $cl['annee_scolaire'];
                }
            ?>
              <option value="<?= $cl['id'] ?>"><?= htmlspecialchars($cl['nom']) ?></option>
            <?php endforeach;
            if ($anneeGroupe) echo '</optgroup>'; ?>
          </select>
        </div>
        <div class="col-md-3">
          <button class="btn btn-success w-100 fw-600" id="btnImport" onclick="doImport()">
            <i class="bi bi-upload me-2"></i>Importer <span id="btnCount"></span>
          </button>
        </div>
      </div>

      <!-- Table aperçu -->
      <div class="table-responsive" style="max-height:400px;overflow-y:auto">
        <table class="table table-sm table-hover align-middle" id="previewTable">
          <thead class="table-light sticky-top"><tr id="previewHead"></tr></thead>
          <tbody id="previewBody"></tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Étape 4 : Résultats -->
  <div class="card border-0 shadow-sm d-none" id="stepResult">
    <div class="card-header bg-white border-bottom-0 pt-3 pb-2">
      <span class="badge bg-success rounded-pill me-2">✓</span>
      <strong>Résultats de l'import</strong>
    </div>
    <div class="card-body">
      <div class="row g-3 mb-4" id="resultStats"></div>
      <div class="table-responsive" style="max-height:350px;overflow-y:auto">
        <table class="table table-sm table-hover align-middle">
          <thead class="table-light sticky-top">
            <tr><th>Ligne</th><th>Étudiant</th><th>Matricule</th><th>Statut</th></tr>
          </thead>
          <tbody id="resultBody"></tbody>
        </table>
      </div>
      <button class="btn btn-outline-primary mt-3 rounded-pill px-4" onclick="location.reload()">
        <i class="bi bi-arrow-repeat me-2"></i>Nouvel import
      </button>
      <a href="students.php" class="btn btn-primary mt-3 ms-2 rounded-pill px-4">
        <i class="bi bi-people-fill me-2"></i>Voir les étudiants
      </a>
    </div>
  </div>

</div>

<!-- SheetJS local -->
<script src="<?= BASE_URL ?>assets/js/xlsx.full.min.js"></script>
<script>
// ── Vérification SheetJS ──────────────────────────────────────────
if (typeof XLSX === 'undefined') {
  document.getElementById('dropZone').innerHTML =
    '<div class="alert alert-danger mb-0"><i class="bi bi-exclamation-triangle-fill me-2"></i>'
    + '<strong>Erreur :</strong> La librairie SheetJS n\'a pas pu se charger. '
    + 'Vérifiez que le fichier <code>assets/js/xlsx.full.min.js</code> existe.</div>';
}

// ── Champs cibles ─────────────────────────────────────────────────
var FIELDS = [
  { key: 'prenom',         label: 'Prénom',                   required: true  },
  { key: 'nom',            label: 'Nom',                      required: true  },
  { key: 'sexe',           label: 'Sexe (M/F)',               required: false },
  { key: 'date_naissance', label: 'Date naissance',           required: false },
  { key: 'lieu_naissance', label: 'Lieu de naissance',        required: false },
  { key: 'nationalite',    label: 'Nationalité',              required: false },
  { key: 'telephone',      label: 'Téléphone',                required: false },
  { key: 'email',          label: 'Email',                    required: false },
  { key: 'cni',            label: 'CNI',                      required: false },
  { key: 'adresse',        label: 'Adresse',                  required: false },
  { key: 'ville',          label: 'Ville',                    required: false },
  { key: 'type_cours',     label: 'Type cours (jour/soir)',   required: false },
  { key: 'niveau_etude',   label: 'Niveau étude',             required: false },
  { key: 'classe_code',    label: 'Code classe',              required: false },
];

var _headers = [];   // en-têtes du fichier
var _rawData  = [];  // tableau de tableaux (toutes les lignes hors en-tête)
var _mapping  = {};  // { fieldKey: colIndex }

// ── Drag-drop ─────────────────────────────────────────────────────
function handleDrop(e) {
  e.preventDefault();
  document.getElementById('dropZone').style.borderColor = '#cbd5e1';
  document.getElementById('dropZone').style.background  = '#f8fafc';
  var f = e.dataTransfer.files[0];
  if (f) handleFile(f);
}

// ── Affichage d'erreur visible ────────────────────────────────────
function showErr(msg) {
  var z = document.getElementById('dropZone');
  z.insertAdjacentHTML('beforeend',
    '<div class="alert alert-danger mt-3 mb-0 py-2" id="errBox"><i class="bi bi-exclamation-triangle-fill me-2"></i>' + msg + '</div>');
}
function clearErr() {
  var b = document.getElementById('errBox'); if (b) b.remove();
}

// ── Lecture fichier ───────────────────────────────────────────────
function handleFile(file) {
  clearErr();
  if (!file) { console.warn('handleFile: aucun fichier'); return; }

  console.log('Fichier sélectionné :', file.name, file.size, 'bytes');

  var ext = file.name.split('.').pop().toLowerCase();
  if (['xlsx','xls','csv'].indexOf(ext) === -1) {
    showErr('Format non supporté : <strong>' + ext + '</strong>. Utilisez .xlsx, .xls ou .csv');
    return;
  }

  var fiText = document.getElementById('fileInfoText');
  var fiDiv  = document.getElementById('fileInfo');
  if (fiText) fiText.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' Ko)';
  if (fiDiv)  fiDiv.classList.remove('d-none');

  var reader = new FileReader();

  reader.onerror = function() {
    showErr('Impossible de lire le fichier. Réessayez.');
  };

  reader.onload = function(e) {
    try {
      console.log('Fichier lu, parsing avec SheetJS...');
      var data = new Uint8Array(e.target.result);
      var wb   = XLSX.read(data, { type: 'array', cellDates: false, raw: false });
      var ws   = wb.Sheets[wb.SheetNames[0]];
      var json = XLSX.utils.sheet_to_json(ws, { header: 1, raw: false, defval: '' });

      console.log('Lignes brutes :', json.length);

      if (!json || json.length < 2) {
        showErr('Le fichier semble vide ou ne contient qu\'une seule ligne (en-tête manquant ?).');
        return;
      }

      _headers = json[0].map(function(h) { return String(h || '').trim(); });
      _rawData  = json.slice(1).filter(function(r) {
        return r.some(function(c) { return c !== '' && c !== null && c !== undefined; });
      });

      console.log('En-têtes :', _headers);
      console.log('Lignes de données :', _rawData.length);

      if (_rawData.length === 0) {
        showErr('Aucune ligne de données trouvée après l\'en-tête.');
        return;
      }

      buildMapping();
      buildPreview();
    } catch(err) {
      console.error('Erreur parsing :', err);
      showErr('Erreur lors de la lecture du fichier : <strong>' + err.message + '</strong>');
    }
  };

  reader.readAsArrayBuffer(file);
}

function resetFile() {
  _headers = []; _rawData = []; _mapping = {};
  var fi = document.getElementById('fileInput'); if (fi) fi.value = '';
  var fd = document.getElementById('fileInfo');  if (fd) fd.classList.add('d-none');
  document.getElementById('stepMap').classList.add('d-none');
  document.getElementById('stepPreview').classList.add('d-none');
}

// ── Auto-mapping ──────────────────────────────────────────────────
var SYNONYMS = {
  prenom:         ['prénom','prenom','first name','firstname','first_name'],
  nom:            ['nom','name','last name','lastname','nom de famille'],
  sexe:           ['sexe','genre','sex','gender'],
  date_naissance: ['date naissance','date_naissance','naissance','dob','date de naissance','né(e) le','né le'],
  lieu_naissance: ['lieu naissance','lieu_naissance','lieu de naissance'],
  nationalite:    ['nationalité','nationalite','nationality'],
  telephone:      ['téléphone','telephone','tel','phone','portable','mobile'],
  email:          ['email','e-mail','mail','courriel'],
  cni:            ['cni','carte nationale','identité','piece identite','pièce identité'],
  adresse:        ['adresse','adresse permanente','address'],
  ville:          ['ville','city'],
  type_cours:     ['type cours','type_cours','cours','jour/soir'],
  niveau_etude:   ['niveau','niveau etude','niveau_etude','niveau d\'etude','niveau d\'étude'],
  classe_code:    ['classe','code classe','classe_code','code_classe','filiere','filière'],
};

function buildMapping() {
  _mapping = {};
  FIELDS.forEach(function(f) {
    var synonyms = SYNONYMS[f.key] || [f.key];
    _headers.forEach(function(h, idx) {
      var hl = h.toLowerCase().trim();
      if (synonyms.some(function(s) { return hl === s || hl.includes(s); })) {
        if (_mapping[f.key] === undefined) _mapping[f.key] = idx;
      }
    });
  });

  var grid = document.getElementById('mapGrid');
  grid.innerHTML = '';
  FIELDS.forEach(function(f) {
    var current = _mapping[f.key];
    var html = '<div class="col-md-4 col-lg-3">'
      + '<label class="form-label small fw-600">' + f.label + (f.required ? ' <span class="text-danger">*</span>' : '') + '</label>'
      + '<select class="form-select form-select-sm" data-field="' + f.key + '" onchange="onMapChange(this)">'
      + '<option value="">— ignorer —</option>';
    _headers.forEach(function(h, i) {
      html += '<option value="' + i + '"' + (current === i ? ' selected' : '') + '>' + h + '</option>';
    });
    html += '</select></div>';
    grid.insertAdjacentHTML('beforeend', html);
  });

  document.getElementById('stepMap').classList.remove('d-none');
}

function onMapChange(sel) {
  var field = sel.dataset.field;
  var val   = sel.value;
  if (val === '') delete _mapping[field];
  else _mapping[field] = parseInt(val);
  buildPreview();
}

// ── Aperçu ────────────────────────────────────────────────────────
function buildPreview() {
  var mappedFields = FIELDS.filter(function(f) { return _mapping[f.key] !== undefined; });
  var head = document.getElementById('previewHead');
  var body = document.getElementById('previewBody');

  head.innerHTML = '<th class="text-muted" style="width:40px">#</th>'
    + mappedFields.map(function(f) { return '<th>' + f.label + '</th>'; }).join('');

  body.innerHTML = '';
  var max = Math.min(_rawData.length, 50);
  for (var i = 0; i < max; i++) {
    var row = _rawData[i];
    var prenom = row[_mapping['prenom']] || '';
    var nom    = row[_mapping['nom']]    || '';
    var tr = '<tr' + (!prenom || !nom ? ' class="table-warning"' : '') + '>'
      + '<td class="text-muted small">' + (i + 2) + '</td>'
      + mappedFields.map(function(f) {
          var v = (_mapping[f.key] !== undefined) ? (row[_mapping[f.key]] || '') : '';
          return '<td class="small">' + String(v).replace(/</g,'&lt;') + '</td>';
        }).join('')
      + '</tr>';
    body.insertAdjacentHTML('beforeend', tr);
  }
  if (_rawData.length > 50) {
    body.insertAdjacentHTML('beforeend', '<tr><td colspan="' + (mappedFields.length + 1) + '" class="text-center text-muted small">… ' + (_rawData.length - 50) + ' lignes supplémentaires non affichées</td></tr>');
  }

  document.getElementById('rowCountBadge').textContent = _rawData.length + ' lignes';
  document.getElementById('btnCount').textContent = '(' + _rawData.length + ')';
  document.getElementById('stepPreview').classList.remove('d-none');
}

// ── Import ────────────────────────────────────────────────────────
function doImport() {
  if (_mapping['prenom'] === undefined) { alert('La colonne "Prénom" est obligatoire. Vérifiez le mapping.'); return; }
  if (_mapping['nom']    === undefined) { alert('La colonne "Nom" est obligatoire. Vérifiez le mapping.'); return; }

  var rows = _rawData.map(function(row) {
    var obj = {};
    FIELDS.forEach(function(f) {
      if (_mapping[f.key] !== undefined) {
        var val = row[_mapping[f.key]];
        obj[f.key] = (val === undefined || val === null) ? '' : String(val).trim();
      }
    });
    return obj;
  });

  console.log('Import de', rows.length, 'lignes...');

  var btn = document.getElementById('btnImport');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Import en cours…';

  var fd = new FormData();
  fd.append('action',         'import_json');
  fd.append('rows',           JSON.stringify(rows));
  fd.append('annee_scolaire', document.getElementById('optAnnee').value);
  fd.append('classe_id',      document.getElementById('optClasse').value);

  // URL sans paramètres GET pour éviter les conflits
  var url = window.location.pathname;

  fetch(url, { method: 'POST', body: fd })
    .then(function(r) {
      console.log('Réponse HTTP :', r.status);
      return r.text();
    })
    .then(function(text) {
      console.log('Réponse brute :', text.substring(0, 300));
      var res;
      try { res = JSON.parse(text); }
      catch(e) { throw new Error('Réponse invalide du serveur : ' + text.substring(0, 200)); }
      if (!res.ok) { alert('Erreur serveur : ' + res.msg); return; }
      showResults(res);
    })
    .catch(function(err) {
      console.error('Erreur import :', err);
      alert('Erreur : ' + err.message);
    })
    .finally(function() {
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-upload me-2"></i>Importer (' + _rawData.length + ')';
    });
}

// ── Export Excel étudiants ────────────────────────────────────────
function exportExcel(btn) {
  var orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Chargement…';

  fetch('?export=excel')
    .then(function(r) { return r.json(); })
    .then(function(rows) {
      if (!rows.length) { alert('Aucun étudiant à exporter.'); return; }

      // En-têtes colonnes
      var headers = ['Matricule','Prénom','Nom','Sexe','Date naissance','Lieu naissance',
                     'Nationalité','Téléphone','Email','CNI','Adresse','Ville',
                     'Type cours','Niveau étude','Code classe','Classe','Année scolaire'];

      var wsData = [headers];
      rows.forEach(function(r) {
        wsData.push([
          r.matricule, r.prenom, r.nom, r.sexe, r.date_naissance, r.lieu_naissance,
          r.nationalite, r.telephone, r.email, r.cni, r.adresse, r.ville,
          r.type_cours, r.niveau_etude, r.classe_code, r.classe_nom, r.annee_scolaire
        ]);
      });

      var ws = XLSX.utils.aoa_to_sheet(wsData);

      // Largeurs colonnes
      ws['!cols'] = [10,14,14,6,14,16,14,13,22,12,20,12,10,14,14,30,12].map(function(w){ return {wch:w}; });

      // Style en-tête (gras) — support limité sans lib pro, mais fonctionne dans Excel
      headers.forEach(function(_, i) {
        var cell = ws[XLSX.utils.encode_cell({r:0, c:i})];
        if (cell) { cell.s = { font: { bold: true }, fill: { fgColor: { rgb: 'DBEAFE' } } }; }
      });

      var wb = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(wb, ws, 'Étudiants');

      var date = new Date();
      var fname = 'etudiants_ISDB_' + date.getFullYear()
                + String(date.getMonth()+1).padStart(2,'0')
                + String(date.getDate()).padStart(2,'0') + '.xlsx';

      XLSX.writeFile(wb, fname);
    })
    .catch(function(e) { alert('Erreur : ' + e); })
    .finally(function() { btn.disabled = false; btn.innerHTML = orig; });
}

// ── Initialisation ────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
  var inp = document.getElementById('fileInput');
  if (inp) {
    inp.addEventListener('change', function() {
      console.log('Input change:', this.files.length, 'fichier(s)');
      if (this.files.length > 0) handleFile(this.files[0]);
    });
  }
  console.log('Import prêt. XLSX disponible :', typeof XLSX !== 'undefined');
});

function showResults(res) {
  var stats = [
    { label: 'Importés',  val: res.inserted, color: 'success', icon: 'check-circle-fill' },
    { label: 'Ignorés',   val: res.skipped,  color: 'warning', icon: 'dash-circle-fill'  },
    { label: 'Erreurs',   val: res.errors,   color: 'danger',  icon: 'x-circle-fill'     },
  ];
  document.getElementById('resultStats').innerHTML = stats.map(function(s) {
    return '<div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3">'
      + '<i class="bi bi-' + s.icon + ' text-' + s.color + '" style="font-size:2rem"></i>'
      + '<div class="fs-3 fw-700 text-' + s.color + '">' + s.val + '</div>'
      + '<div class="text-muted small">' + s.label + '</div></div></div>';
  }).join('');

  var tbody = document.getElementById('resultBody');
  tbody.innerHTML = '';
  (res.details || []).forEach(function(d) {
    var ok = d.statut === 'importé';
    tbody.insertAdjacentHTML('beforeend',
      '<tr class="' + (ok ? '' : (d.statut.includes('ignore') ? 'table-warning' : 'table-danger')) + '">'
      + '<td class="small text-muted">' + d.ligne + '</td>'
      + '<td class="small fw-600">' + d.nom + '</td>'
      + '<td class="small text-muted">' + (d.matricule || '—') + '</td>'
      + '<td class="small"><span class="badge bg-' + (ok ? 'success' : (d.statut.includes('ignore') ? 'warning text-dark' : 'danger')) + ' rounded-pill">' + d.statut + '</span></td>'
      + '</tr>');
  });

  document.getElementById('stepResult').classList.remove('d-none');
  document.getElementById('stepResult').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php require_once __DIR__ . '/../../views/layouts/footer.php'; ?>
