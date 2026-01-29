<?php
require '../db.php'; 

// Vérifie si l'ID du client est passé dans l'URL et est valide
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php'); // Redirection si l'ID est manquant ou invalide
    exit;
}

$idClient = $_GET['id'];
$client = null; // Variable pour stocker les données du client

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Requête pour récuperer toutes les donnes du client spécifique
    $sql = "SELECT idClient, nom, email, telephone, adresse FROM client WHERE idClient = :id";
    $stmt = $pdo->prepare($sql);
    
    $stmt->bindParam(':id', $idClient);
    $stmt->execute();
    
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

// requete desfactures par client
    $sqlF = "SELECT 
                f.idFacture,
                f.numFacture,
                f.dateFacture,
                f.statut,
                SUM(l.quantite * l.prixVente) AS montant
            FROM facture f
            LEFT JOIN ligneFacture l ON l.idFacture = f.idFacture
            WHERE f.idClient ='$idClient' AND f.statut='non réglée'
            GROUP BY f.idFacture, f.numFacture, f.dateFacture, f.statut
            ORDER BY f.dateFacture DESC;
           ";
    $stmtF=$pdo->prepare($sqlF);
    $stmtF->execute();

    $factures = $stmtF->fetchAll(PDO::FETCH_ASSOC);
    // Si aucun client n'est trouvé, rediriger
    if (!$client) {
        header('Location: index.php');
        exit;
    }

} catch (PDOException $e) {
    echo "<div class='alert alert-danger' role='alert'>Erreur de base de données : " . $e->getMessage() . "</div>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Liste des Articles</title>
  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>

<?php include '../navbar.php'; ?>
<div class="flex-grow-1 p-4">

<form action="regler_factures.php" method="POST">
<table class="table table-striped table-bordered align-middle">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Montant</th>
            <th>Date</th>
            <th>Régler</th>
        </tr>
    </thead>

    <h2>Règlement rapide</h2><br>

    <tbody>
    <?php if (!empty($factures)): ?>
        <?php foreach ($factures as $facture): ?>
            <tr>
                <td><?= $facture['numFacture'] ?></td>
                <td><?= number_format($facture['montant'], 2, '.', ' ') ?> MAD</td>
                <td><?= $facture['dateFacture'] ?></td>

                <td class="text-center">
                    <input type="checkbox" name="factures[]" value="<?= $facture['idFacture'] ?>">
                    <input type="hidden" name="idClient" value="<?= $idClient ?>">
                </td>

            </tr>
        <?php endforeach; ?>
    <?php else: ?>
        <tr>
            <td colspan="4" class="text-center">
                Aucune facture à régler.
            </td>
        </tr>
    <?php endif; ?>
    </tbody>
</table>

<?php if (!empty($factures)): ?>
    <div class="text-end">
        <button type="submit" class="btn btn-success">
            <i class="bi bi-check-circle"></i> Valider le règlement
        </button>
    </div>
<?php endif; ?>
</form>
</div>

</body>