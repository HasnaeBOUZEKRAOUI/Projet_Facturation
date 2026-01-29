<?php
ob_start();

require '../db.php';


$idFacture = isset($_REQUEST['idFacture']) ? $_REQUEST['idFacture'] : null;

if (!$idFacture) {
   
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <title>اختيار الفاتورة</title>
        <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
    </head>
   
    <body class="">
       <?php include "../navbar.php"; ?>
        <div class="container mt-5">
            <div class="card shadow-sm mx-auto" style="max-width: 500px;">
                <div class="card-header bg-primary text-white">Générer une Facture PDF</div>
                <div class="card-body">
                    <form method="GET" action="PDFFactureArabe.php">
                        <select name="idFacture" class="form-select mb-3" required>
                            <option value="">Choisir un client / facture...</option>
                            <?php
                            $res = $pdo->query("SELECT f.idFacture, f.numFacture, c.nom 
                                               FROM facture f JOIN client c ON f.idClient = c.idClient");
                            while($row = $res->fetch()) {
                                echo "<option value='{$row['idFacture']}'>{$row['nom']} - {$row['numFacture']}</option>";
                            }
                            ?>
                        </select>
                        <button type="submit" class="btn btn-success w-100">Visualiser le PDF</button>
                    </form>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit; 
}

// --- GÉNÉRATION DU PDF (Si ID présent) ---

// On nettoie le tampon AVANT de charger TCPDF pour être sûr qu'aucun espace n'a fuité
if (ob_get_length()) ob_end_clean();

require_once('../TCPDF-main/tcpdf.php');

// Récupération des données
$sql = "SELECT f.numFacture, f.dateFacture, c.nom AS client_nom, c.adresse, c.email, c.telephone
        FROM facture f JOIN client c ON f.idClient = c.idClient
        WHERE f.idFacture = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $idFacture]);
$facture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$facture) die('الفاتورة غير موجودة');

$sqlLignes = "SELECT a.designation, l.prixVente, quantite, l.prixVente * quantite AS montant
              FROM ligneFacture l JOIN article a ON l.idArticle = a.idArticle
              WHERE idFacture = :id";
$stmt = $pdo->prepare($sqlLignes);
$stmt->execute(['id' => $idFacture]);
$lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = array_sum(array_column($lignes, 'montant'));

// Création du PDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->setRTL(true);
$pdf->SetFont('dejavusans', '', 12);
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

$html = '<h2 style="text-align:center;">فاتورة</h2>
    <table cellpadding="5">
        <tr>
            <td width="50%"><strong>هوية الشركة</strong><br>رقم الفاتورة : '.$facture['numFacture'].'<br>التاريخ : '.$facture['dateFacture'].'</td>
            <td width="50%" style="border:1px solid #000;"><strong>معلومات الزبون</strong><br>'.$facture['client_nom'].'<br>'.$facture['adresse'].'</td>
        </tr>
    </table><br><br>
    <table border="1" cellpadding="6">
        <thead>
            <tr style="background-color:#f0f0f0;"><th width="40%">البيان</th><th width="20%">السعر</th><th width="20%">الكمية</th><th width="20%">المبلغ</th></tr>
        </thead>
        <tbody>';
foreach ($lignes as $l) {
    $html .= '<tr><td>'.$l['designation'].'</td><td>'.number_format($l['prixVente'],2).'</td><td>'.$l['quantite'].'</td><td>'.number_format($l['montant'],2).'</td></tr>';
}
$html .= '<tr><td colspan="3" align="right"><strong>المبلغ الإجمالي</strong></td><td><strong>'.number_format($total,2).' درهم</strong></td></tr></tbody></table>';

$pdf->writeHTML($html, true, false, true, false, '');

// Sortie du PDF
$pdf->Output('facture_'.$facture['numFacture'].'.pdf', 'I');
exit;