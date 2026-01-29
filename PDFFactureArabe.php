<?php
ob_start();
require_once('TCPDF-main/tcpdf.php');
require 'db.php';


$idFacture =2;


$sql = "SELECT f.numFacture, f.dateFacture,
               c.nom AS client_nom, c.adresse, c.email, c.telephone
        FROM facture f
        JOIN client c ON f.idClient = c.idClient
        WHERE f.idFacture = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $idFacture]);
$facture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$facture) {
    die('الفاتورة غير موجودة');
}

$sqlLignes = "SELECT a.designation, l.prixVente, quantite,
                     l.prixVente * quantite AS montant
              FROM ligneFacture l
              JOIN article a ON l.idArticle = a.idArticle
              WHERE idFacture = :id";

$stmt = $pdo->prepare($sqlLignes);
$stmt->execute(['id' => $idFacture]);
$lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = array_sum(array_column($lignes, 'montant'));


$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Configuration arabe
$pdf->setRTL(true);
$pdf->SetFont('dejavusans', '', 12);
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

$html = '<h2 style="text-align:center;">فاتورة</h2>
    <table cellpadding="5">
    <tr>
        <td width="50%">
            <strong>هوية الشركة</strong><br>
            رقم الفاتورة : '.$facture['numFacture'].'<br>
            التاريخ : '.$facture['dateFacture'].'
        </td>

        <td width="50%" style="border:1px solid #000;">
            <strong>معلومات الزبون</strong><br>
            '.$facture['client_nom'].'<br>
            '.$facture['adresse'].'<br>
            '.$facture['email'].'<br>
            '.$facture['telephone'].'
        </td>
    </tr>
    </table>

    <br><br>

    <table border="1" cellpadding="6">
        <thead>
            <tr style="background-color:#f0f0f0;">
                <th width="40%">البيان</th>
                <th width="20%">السعر</th>
                <th width="20%">الكمية</th>
                <th width="20%">المبلغ</th>
            </tr>
        </thead>
    <tbody>';

    foreach ($lignes as $l) {
        $html .= '
        <tr>
            <td>'.$l['designation'].'</td>
            <td>'.number_format($l['prixVente'],2).' درهم</td>
            <td>'.$l['quantite'].'</td>
            <td>'.number_format($l['montant'],2).' درهم</td>
        </tr>';
    }

    $html .= '
        <tr>
            <td colspan="3" align="right"><strong>المبلغ الإجمالي</strong></td>
            <td><strong>'.number_format($total,2).' درهم</strong></td>
        </tr>
        </tbody>
    </table>';

$pdf->writeHTML($html, true, false, true, false, '');
ob_end_clean();

$pdf->Output('facture_'.$facture['numFacture'].'.pdf', 'I');
