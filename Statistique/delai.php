<?php 
require "../db.php";

// --- PAGINATION ---
$ClientsParPage = 10;
$pageActuelle = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
if ($pageActuelle < 1) $pageActuelle = 1;
$offset = ($pageActuelle - 1) * $ClientsParPage;


try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ---- TOTAL CLIENTS EN RETARD ----
    $sqlCount = "SELECT COUNT(*) FROM (SELECT c.idClient
                  FROM client c
                  JOIN facture f ON f.idClient = c.idClient
                  WHERE f.statut = 'non réglée'
                    AND DATEDIFF(CURRENT_DATE, f.dateFacture) >= 30
                  GROUP BY c.idClient
              ) AS retardClients
          ";

    $nombreTotalClients = $pdo->query($sqlCount)->fetchColumn();
    $nombreTotalPages = ceil($nombreTotalClients / $ClientsParPage);

    if ($pageActuelle > $nombreTotalPages && $nombreTotalPages > 0) {
        $pageActuelle = $nombreTotalPages;
        $offset = ($pageActuelle - 1) * $ClientsParPage;
    }

    // ---- LISTE DES CLIENTS AVEC MONTANT DÛ ----
    $sql = "SELECT  c.idClient,c.nom,
            COUNT(DISTINCT f.idFacture) AS factures_retard,
            SUM(l.quantite * l.prixVente) AS montant_du,
            MAX(DATEDIFF(CURRENT_DATE, f.dateFacture)) AS retard_max

            FROM client c
            JOIN facture f ON f.idClient = c.idClient
            JOIN ligneFacture l ON l.idFacture = f.idFacture
            WHERE f.statut = 'non réglée'
              AND DATEDIFF(CURRENT_DATE, f.dateFacture) >= 10
            GROUP BY c.idClient, c.nom
            ORDER BY montant_du DESC
            LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':limit', $ClientsParPage, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $listeClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    echo "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Clients en retard de paiement</title>
  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>

<?php include '../navbar.php'; ?>

<div class="flex-grow-1 p-4">

    <h2><i class="bi bi-exclamation-triangle text-danger"></i> Clients en retard de paiement</h2>
    <p class="text-muted">Liste des clients ayant des factures non réglées depuis plus de <strong>30 jours</strong>.</p>

    <table class="table table-striped table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>Factures en retard</th>
          <th>Montant dû (MAD)</th>
          <th>Retard max (jours)</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($listeClients): ?>
          <?php foreach ($listeClients as $client): ?>
            <tr>
              <td><?= $client['idClient'] ?></td>
              <td><a href="reglement.php?id=<?= $client['idClient'] ?>"><?= htmlspecialchars($client['nom']) ?></a></td>
              <td><?= $client['factures_retard'] ?></td>
              <td><strong class="text-danger"><?= number_format($client['montant_du'], 2, '.', ' ') ?></strong></td>
              <td><?= $client['retard_max'] ?> jours</td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center">Aucun client en retard.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- PAGINATION -->
    <?php if ($nombreTotalPages > 1): ?>
      <div class="d-flex justify-content-center mt-4">
        <nav>
          <ul class="pagination">
            <li class="page-item <?= ($pageActuelle <= 1) ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $pageActuelle - 1 ?>">Précédent</a>
            </li>

            <?php for ($i = 1; $i <= $nombreTotalPages; $i++): ?>
              <li class="page-item <?= ($i == $pageActuelle) ? 'active' : '' ?>">
                <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>

            <li class="page-item <?= ($pageActuelle >= $nombreTotalPages) ? 'disabled' : '' ?>">
              <a class="page-link" href="?page=<?= $pageActuelle + 1 ?>">Suivant</a>
            </li>
          </ul>
        </nav>
      </div>
    <?php endif; ?>

</div>

</body>
</html>
