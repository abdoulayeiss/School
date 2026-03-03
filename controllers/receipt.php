<?php
/**
 * Générateur de Reçu de Paiement — Imprimable
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
requireLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); die('Reçu introuvable.'); }

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT p.*, CONCAT(s.prenom,' ',s.nom) AS etudiant,
           s.matricule, s.telephone, s.email,
           c.nom AS classe, f.nom AS filiere,
           e.montant_du, e.montant_paye, e.solde,
           CONCAT(u.prenom,' ',u.nom) AS saisi_par
    FROM payments p
    JOIN enrollments e ON e.id = p.enrollment_id
    JOIN students s ON s.id = e.student_id
    JOIN classes c ON c.id = e.classe_id
    JOIN filieres f ON f.id = c.filiere_id
    LEFT JOIN users u ON u.id = p.created_by
    WHERE p.id = ?
");
$stmt->execute([$id]);
$p = $stmt->fetch();
if (!$p) { http_response_code(404); die('Reçu introuvable.'); }

$montantEnLettres = function(float $n): string {
    // Conversion simple - en production utiliser une librairie
    return number_format($n, 0, ',', ' ') . ' francs CFA';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu <?= htmlspecialchars($p['numero_recu']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        body { background: #f1f5f9; }

        .receipt-container {
            max-width: 680px;
            margin: 2rem auto;
            background: #fff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 30px rgba(0,0,0,0.12);
        }

        .receipt-header {
            background: linear-gradient(135deg, #1e293b, #334155);
            color: #fff;
            padding: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .school-name { font-size: 1.3rem; font-weight: 700; margin-bottom: 0.2rem; }
        .school-sub  { font-size: 0.82rem; opacity: 0.7; }

        .recu-label {
            background: #2563eb;
            border-radius: 10px;
            padding: 0.6rem 1.2rem;
            text-align: right;
        }
        .recu-label .label { font-size: 0.7rem; opacity: 0.8; letter-spacing: 0.1em; text-transform: uppercase; }
        .recu-label .number { font-size: 1rem; font-weight: 700; }

        .receipt-body { padding: 2rem; }

        .amount-box {
            background: linear-gradient(135deg, #059669, #047857);
            color: #fff;
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .amount-box .label { font-size: 0.82rem; opacity: 0.85; }
        .amount-box .value { font-size: 2.2rem; font-weight: 700; }
        .amount-box .letters { font-size: 0.8rem; opacity: 0.9; margin-top: 0.3rem; font-style: italic; }

        .info-section { margin-bottom: 1.5rem; }
        .info-title {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #94a3b8;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 0.4rem;
            margin-bottom: 0.8rem;
        }
        .info-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 0.9rem; }
        .info-row .lbl { color: #64748b; }
        .info-row .val { font-weight: 600; color: #1e293b; text-align: right; }

        .solde-box {
            border: 2px solid <?= $p['solde'] > 0 ? '#ef4444' : '#059669' ?>;
            border-radius: 12px;
            padding: 1rem;
            background: <?= $p['solde'] > 0 ? '#fef2f2' : '#f0fdf4' ?>;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .solde-box .solde-label { font-size: 0.85rem; color: #475569; font-weight: 600; }
        .solde-box .solde-value { font-size: 1.2rem; font-weight: 700; color: <?= $p['solde'] > 0 ? '#ef4444' : '#059669' ?>; }

        .receipt-footer {
            background: #f8fafc;
            padding: 1.2rem 2rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.82rem;
            color: #64748b;
        }

        .signature-box {
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 2.5rem 2rem 0.8rem;
            margin-top: 1.5rem;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        .print-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 50px;
            padding: 12px 24px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(37,99,235,0.4);
            font-size: 0.9rem;
        }

        @media print {
            body { background: #fff; }
            .receipt-container { box-shadow: none; margin: 0; border-radius: 0; }
            .print-btn, .no-print { display: none !important; }
        }
    </style>
</head>
<body>

<div class="receipt-container">
    <!-- En-tête -->
    <div class="receipt-header">
        <div>
            <div class="school-name">🎓 <?= APP_NAME ?></div>
            <div class="school-sub">Établissement d'Enseignement Supérieur</div>
            <div class="school-sub mt-1">Année scolaire : <?= ANNEE_SCOLAIRE_ACTIVE ?></div>
        </div>
        <div class="recu-label">
            <div class="label">N° Reçu</div>
            <div class="number"><?= htmlspecialchars($p['numero_recu']) ?></div>
        </div>
    </div>

    <!-- Corps -->
    <div class="receipt-body">
        <!-- Montant -->
        <div class="amount-box">
            <div class="label">MONTANT PAYÉ</div>
            <div class="value"><?= formatMontant($p['montant']) ?></div>
            <div class="letters"><?= $montantEnLettres($p['montant']) ?></div>
        </div>

        <!-- Infos étudiant -->
        <div class="info-section">
            <div class="info-title">Informations de l'Étudiant</div>
            <div class="info-row">
                <span class="lbl">Nom complet</span>
                <span class="val"><?= htmlspecialchars($p['etudiant']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Matricule</span>
                <span class="val"><code><?= htmlspecialchars($p['matricule']) ?></code></span>
            </div>
            <div class="info-row">
                <span class="lbl">Classe</span>
                <span class="val"><?= htmlspecialchars($p['classe']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Filière</span>
                <span class="val"><?= htmlspecialchars($p['filiere']) ?></span>
            </div>
        </div>

        <!-- Infos paiement -->
        <div class="info-section">
            <div class="info-title">Détails du Paiement</div>
            <div class="info-row">
                <span class="lbl">Type de paiement</span>
                <span class="val"><?= ucfirst($p['type_paiement']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Mode de paiement</span>
                <span class="val"><?= ucfirst(str_replace('_', ' ', $p['mode_paiement'])) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Date du paiement</span>
                <span class="val"><?= formatDate($p['date_paiement']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Total dû</span>
                <span class="val"><?= formatMontant($p['montant_du']) ?></span>
            </div>
            <div class="info-row">
                <span class="lbl">Total payé (cumulé)</span>
                <span class="val text-success"><?= formatMontant($p['montant_paye']) ?></span>
            </div>
            <?php if ($p['remarque']): ?>
            <div class="info-row">
                <span class="lbl">Remarque</span>
                <span class="val"><?= htmlspecialchars($p['remarque']) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Solde restant -->
        <div class="solde-box">
            <span class="solde-label">
                <?= $p['solde'] > 0 ? '⚠️ Reste à payer' : '✅ Solde soldé' ?>
            </span>
            <span class="solde-value"><?= formatMontant($p['solde']) ?></span>
        </div>

        <!-- Signature -->
        <div class="row">
            <div class="col-6">
                <div class="signature-box">Signature de l'Étudiant</div>
            </div>
            <div class="col-6">
                <div class="signature-box">Cachet & Signature Administration</div>
            </div>
        </div>
    </div>

    <!-- Pied -->
    <div class="receipt-footer">
        <span>Saisi par: <strong><?= htmlspecialchars($p['saisi_par'] ?? 'Système') ?></strong></span>
        <span>Le <?= date('d/m/Y à H:i', strtotime($p['created_at'])) ?></span>
        <span style="color:#94a3b8">© <?= APP_NAME ?></span>
    </div>
</div>

<button class="print-btn no-print" onclick="window.print()">
    🖨️ Imprimer le Reçu
</button>

<script>
// Auto-print optionnel
// window.onload = () => window.print();
</script>
</body>
</html>
