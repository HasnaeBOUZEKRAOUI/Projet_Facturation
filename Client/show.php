<?php
require '../db.php'; // Connexion à la base de données

// Vérifie si l'ID du client est passé dans l'URL et est valide
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php'); // Redirection si l'ID est manquant ou invalide
    exit;
}

$idClient = $_GET['id'];
$client = null; // Variable pour stocker les données du client

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Requête pour récupérer toutes les données du client spécifique
    $sql = "SELECT idClient, nom, email, telephone, adresse FROM client WHERE idClient = :id";
    $stmt = $pdo->prepare($sql);
    
    // Liaison du paramètre ID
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
WHERE f.idClient ='$idClient'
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
    <title>Détail du Client - <?= htmlspecialchars($client['nom']) ?></title>

    <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
    <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>


<?php include '../navbar.php'; ?>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-badge"></i> Détails du Client : <?= htmlspecialchars($client['nom']) ?></h2>
            <div>
                <a href="edit.php?id=<?= htmlspecialchars($client['idClient']) ?>" class="btn btn-warning me-2">
                    <i class="bi bi-pencil-square"></i> Modifier
                </a>
                <a href="index.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Retour à la liste
                </a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <dl class="row">
                    <dt class="col-sm-3">ID Client:</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($client['idClient']) ?></dd>

                    <dt class="col-sm-3">Nom:</dt>
                    <dd class="col-sm-9">**<?= htmlspecialchars($client['nom']) ?>**</dd>

                    <dt class="col-sm-3">Email:</dt>
                    <dd class="col-sm-9">
                        <a href="mailto:<?= htmlspecialchars($client['email']) ?>">
                            <?= htmlspecialchars($client['email']) ?>
                        </a>
                    </dd>

                    <dt class="col-sm-3">Téléphone:</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars($client['telephone']) ?></dd>

                    <dt class="col-sm-3">Adresse:</dt>
                    <dd class="col-sm-9">
                        
                            <?= htmlspecialchars($client['adresse']) ?>
                        
                    </dd>
                </dl>
            </div>
        </div>
        <table class="table table-striped table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
         
          <th>Date</th>
          <th>Statut</th>
          <th>Montant</th>

          <th>Actions</th>
        </tr>
      </thead><br>
      <h2>Liste des factures</h2><br>
      <tbody>
      <?php if (!empty($factures) && !empty($factures[0]['idFacture'])): ?>
        <?php foreach ($factures as $facture): ?>
            <tr>
            <td><?= $facture['numFacture'] ?></td>
            
            <td><?= $facture['dateFacture'] ?></td>
              <td>
                <?php if ($facture['statut']  === 'réglée'): ?>
                  <span class="badge bg-success">Réglée</span>
                <?php else: ?>
                  <span class="badge bg-danger">Non réglée</span>
                <?php endif; ?>
              </td>
              <td><?= $facture['montant'] ?></td>
              <td class="text-center" >
                <a href="../Client/voirFacture.php?id=<?= $facture['idFacture']?>" class="btn btn-sm btn-info">
                    <i class="bi bi-eye">voir</i>
                </a>
              </td>
        </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center">**Aucune facture trouvée pour la personne sélectionnée.**</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    </div>
</div>
</body>
</html>