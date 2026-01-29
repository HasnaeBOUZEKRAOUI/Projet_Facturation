<?php
require '../db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$idFacture = $_GET['id'];

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer les infos de la facture et du client
    $sql = "SELECT f.idFacture, f.numFacture, f.dateFacture, f.statut,
                   c.nom AS client_nom, c.adresse AS client_adresse, c.email AS client_email,
                    c.telephone AS client_telephone
            FROM facture f
            JOIN client c ON f.idClient = c.idClient
            WHERE f.idFacture = :id";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idFacture]);
    $facture = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$facture) {
        echo "Facture introuvable.";
        exit;
    }

    // Récupérer les lignes de la facture
    $sqlLignes = "SELECT a.designation, prixVente, quantite, (prixVente * quantite) AS montant
                  FROM ligneFacture
                  NATURAL JOIN article a
                  WHERE idFacture = :id";

    $stmtLignes = $pdo->prepare($sqlLignes);
    $stmtLignes->execute([':id' => $idFacture]);
    $lignes = $stmtLignes->fetchAll(PDO::FETCH_ASSOC);

    // Calculer le montant total
    $montantGlobal = array_sum(array_column($lignes, 'montant'));

} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage().$e->getLine();
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Facture N°<?= htmlspecialchars($facture['numFacture']) ?></title>
<link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
<style>
    .facture-box { border: 1px solid #000; padding: 20px; margin: 20px auto; max-width: 800px; }
    .facture-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
    .client-box { border: 1px solid #000; padding: 10px; width: 250px; }
    table th, table td { border: 1px solid #000 !important; }
    table { width: 100%; }
</style>
</head>
<body>
<?php include '../navbar.php'; ?>

<div class="container">
    <div class="facture-box">
        <div class="facture-header">
            <div>
                <p><strong>Identité société</strong></p>
                <p>Facture N°: <?= htmlspecialchars($facture['numFacture']) ?></p>
                <p>Date: <?= htmlspecialchars($facture['dateFacture']) ?></p>
            </div>
            <div class="client-box">
                <strong>Données du client</strong><br>
                <?= htmlspecialchars($facture['client_nom']) ?><br>
                <?= htmlspecialchars($facture['client_adresse']) ?><br>
                <?= htmlspecialchars($facture['client_email']) ?><br>
                <?= htmlspecialchars($facture['client_telephone']) ?>
            </div>
        </div>

        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Désignation</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lignes as $ligne): ?>
                <tr>
                    <td><?= htmlspecialchars($ligne['designation']) ?></td>
                    <td><?= number_format($ligne['prixVente'],2,'.',' ') ?> MAD</td>
                    <td><?= $ligne['quantite'] ?></td>
                    <td><?= number_format($ligne['montant'],2,'.',' ') ?> MAD</td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="3" class="text-end"><strong>Montant global</strong></td>
                    <td><strong><?= number_format($montantGlobal,2,'.',' ') ?> MAD</strong></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
