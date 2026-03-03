<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
requireLogin();
// Export basique CSV
$type = $_GET['type'] ?? '';
$db = Database::getInstance()->getConnection();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_'.$type.'_'.date('Y-m-d').'.csv"');
$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8
if ($type === 'students') {
    fputcsv($out, ['Matricule','Nom','Prénom','Sexe','Classe','Téléphone','Email'], ';');
    $rows = $db->query("SELECT s.matricule, s.nom, s.prenom, s.sexe, c.nom, s.telephone, s.email FROM students s LEFT JOIN classes c ON c.id=s.classe_id WHERE s.is_active=1 ORDER BY s.nom")->fetchAll();
    foreach ($rows as $r) fputcsv($out, $r, ';');
} elseif ($type === 'payments') {
    fputcsv($out, ['N°Reçu','Étudiant','Montant','Type','Mode','Date'], ';');
    $rows = $db->query("SELECT p.numero_recu, CONCAT(s.prenom,' ',s.nom), p.montant, p.type_paiement, p.mode_paiement, p.date_paiement FROM payments p JOIN enrollments e ON e.id=p.enrollment_id JOIN students s ON s.id=e.student_id ORDER BY p.date_paiement DESC")->fetchAll();
    foreach ($rows as $r) fputcsv($out, $r, ';');
}
fclose($out);
