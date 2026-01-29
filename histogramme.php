<?php
require('fpdf.php');

require "db.php";


// 2. RECUPERATION DES DONNEES (Articles les plus vendus en CA)
// On calcule la somme (quantité * prixVente) de la table lignefacture
$sql = "SELECT a.designation, SUM(lf.quantite * lf.prixVente) as total_ventes
        FROM lignefacture lf
        JOIN article a ON lf.idArticle = a.idArticle
        GROUP BY a.idArticle, a.designation
        ORDER BY total_ventes DESC
        LIMIT 7"; 

$stmt = $pdo->query($sql);
$data = $stmt->fetchAll();

// Extraction des labels et valeurs pour faciliter le traitement
$labels = [];
$values = [];
foreach ($data as $row) {
    // On raccourcit un peu les noms trop longs pour l'affichage
    $labels[] = substr($row['designation'], 0, 20); 
    $values[] = $row['total_ventes'];
}

// 3. CLASSE FPDF PERSONNALISÉE POUR LES GRAPHIQUES
class PDF_Graph extends FPDF {
    
    function Header() {
        $this->SetFont('Arial', 'B', 15);
        $this->Cell(0, 10, 'ANALYSE DES VENTES (TD2)', 0, 1, 'C');
        $this->Ln(10);
    }

    // Fonction pour dessiner l'histogramme
    function DrawHistogram($tabData, $w, $h, $x, $y) {
        $this->SetXY($x, $y);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell($w, 10, 'Histogramme des Ventes (Chiffre d\'Affaires)', 1, 1, 'C');
        
        $hautZone=50;
        $largeZona=100;
        $valMax=max($tabData);
        $echelle=$hauteZone/$count($tabData);
        $largeBt=$largeZone/$echelle;


        // Dessin des barres
        for ($i = 0; $i < count(); $i++) {
            $hauteZone            
            // Couleur gris foncé pour les barres
            $this->SetFillColor(100, 100, 100); 
            $this->Rect($currentX, $bottomY - $barHeight, $barWidth - 5, $barHeight, 'F');
            
            // Valeur au dessus
            $this->SetXY($currentX, $bottomY - $barHeight - 5);
            $this->Cell($barWidth - 5, 5, number_format($value, 0, ',', ' '), 0, 0, 'C');

            // Légende (Nom produit) en bas (simple rotation simulée par saut de ligne si besoin)
            // Pour faire simple ici on écrit horizontalement tout petit
            $this->SetXY($currentX, $bottomY + 2);
            $this->MultiCell($barWidth - 5, 3, $labels[$i], 0, 'C');

            $currentX += $barWidth;
        }
    }

    // Fonction pour dessiner la courbe
    function DrawLineGraph($labels, $values, $w, $h, $x, $y) {
        $this->SetXY($x, $y);
        $this->SetFont('Arial', 'B', 12);
        $this->Cell($w, 10, 'Courbe d\'evolution (Total des Ventes)', 1, 1, 'C');

        $maxVal = max($values);
        $count = count($values);
        $stepX = ($w - 20) / ($count - 1);
        $chartHeight = $h - 40;
        
        // Cadre
        $this->Rect($x, $y+15, $w, $h);

        $startX = $x + 10;
        $bottomY = $y + 15 + $chartHeight;

        $prevX = 0;
        $prevY = 0;

        $this->SetDrawColor(0, 0, 0); // Noir pour la ligne
        $this->SetLineWidth(0.5);

        for ($i = 0; $i < $count; $i++) {
            $value = $values[$i];
            $pointHeight = ($value / $maxVal) * ($chartHeight - 20);
            
            $currentX = $startX + ($i * $stepX);
            $currentY = $bottomY - $pointHeight;

            // Dessiner un point
            $this->Rect($currentX - 1, $currentY - 1, 2, 2, 'DF');

            // Tracer la ligne vers le point précédent
            if ($i > 0) {
                $this->Line($prevX, $prevY, $currentX, $currentY);
            }

            // Labels
            $this->SetFont('Arial', '', 7);
            $this->SetXY($currentX - 10, $bottomY + 2);
            // On affiche juste un index ou le début du nom pour ne pas chevaucher sur la courbe
            $this->Text($currentX - 5, $bottomY + 5, substr($labels[$i], 0, 8).'...');
            
            // Valeur
            $this->Text($currentX - 5, $currentY - 3, number_format($value, 0, ',', ' '));

            $prevX = $currentX;
            $prevY = $currentY;
        }
    }
}

// 4. GÉNÉRATION DU PDF
$pdf = new PDF_Graph();
$pdf->AddPage();

// Vérification s'il y a des données
if (count($data) > 0) {
    // Histogramme en haut
    $pdf->DrawHistogram($labels, $values, 190, 100, 10, 30);

    // Courbe en bas
    $pdf->DrawLineGraph($labels, $values, 190, 100, 10, 140);
} else {
    $pdf->Cell(0, 10, 'Aucune donnée trouvée dans la table lignefacture.', 1, 1, 'C');
}

$pdf->Output();
?>