<?php 
require "../db.php";

// pagination
$ClientsParPage = 10;
$pageActuelle = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($pageActuelle - 1) * $ClientsParPage;

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // ===== COUNT filtré =====
    $sqlCount = "
        SELECT COUNT(*) 
        FROM (
            SELECT c.idClient
            FROM client c
            LEFT JOIN facture f ON f.idClient = c.idClient
            LEFT JOIN ligneFacture l ON l.idFacture = f.idFacture
            GROUP BY c.idClient
            HAVING SUM(l.quantite * l.prixVente) >= 5000
        ) AS t
    ";
    $nombreTotalClients = $pdo->query($sqlCount)->fetchColumn();
    $nombreTotalPages = max(1, ceil($nombreTotalClients / $ClientsParPage));

    if ($pageActuelle > $nombreTotalPages) {
        $pageActuelle = $nombreTotalPages;
        $offset = ($pageActuelle - 1) * $ClientsParPage;
    }

    // ===== Liste clients =====
    $sql = "SELECT 
            c.idClient,
            c.nom,
            COUNT(DISTINCT f.idFacture) AS nombre_factures,
            IFNULL(SUM(l.quantite * l.prixVente), 0) AS chiffre_affaire_client
        FROM client c
        LEFT JOIN facture f ON f.idClient = c.idClient
        LEFT JOIN ligneFacture l ON l.idFacture = f.idFacture
        GROUP BY c.idClient
        HAVING chiffre_affaire_client >= 5000
        ORDER BY chiffre_affaire_client DESC
        LIMIT :limit OFFSET :offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':limit', $ClientsParPage, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $listeClients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ===== CA global =====
    $CAglobal = $pdo->query("
        SELECT IFNULL(SUM(l.quantite * l.prixVente), 0)
        FROM ligneFacture l
    ")->fetchColumn();

} catch(PDOException $e) {
    echo "Erreur : " . $e->getMessage();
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


  <!-- ===== Contenu principal ===== -->
  <div class="flex-grow-1 p-4">
      <h2><i class="bi bi-box"></i> Liste des Clients</h2>
      <p class="text-muted">Liste des clients ayant un chiffre d'affaire  plus de <strong>5000 DH</strong>.</p>


    <table class="table table-striped table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID Client</th>
          <th>Nom </th>
          <th>Nombre Factures</th>
          <th>Chiffre d'affaire</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($listeClients) > 0): ?>
          <?php foreach ($listeClients as $listeClient): ?>
            <tr>
              <td><?= htmlspecialchars($listeClient['idClient']) ?></td>
             <td> <a href="../Client/show.php?id=<?= $listeClient['idClient'] ?>"><?= htmlspecialchars($listeClient['nom']) ?></a></td>
              <td><?= htmlspecialchars($listeClient['nombre_factures']) ?></td>
              <td><?= htmlspecialchars($listeClient['chiffre_affaire_client']) ?></td>

              
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center">**Aucun Client trouvé.**</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($nombreTotalPages > 1): ?>
      <div class="d-flex justify-content-center mt-4">
        <nav>
          <ul class="pagination">
            <li class="page-item <?= ($pageActuelle <= 1) ? 'disabled' : '' ?>">
              <a class="page-link" href="listeClient.php?page=<?= $pageActuelle - 1 ?>">Précédent</a>
            </li>
            <?php for ($i = 1; $i <= $nombreTotalPages; $i++): ?>
              <li class="page-item <?= ($i == $pageActuelle) ? 'active' : '' ?>">
                <a class="page-link" href="listeClient.php?page=<?= $i ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= ($pageActuelle >= $nombreTotalPages) ? 'disabled' : '' ?>">
              <a class="page-link" href="listeClient.php?page=<?= $pageActuelle + 1 ?>">Suivant</a>
            </li>
          </ul>
        </nav>
      </div>
      
      <div class="text-center text-muted mt-2">
        Page **<?= $pageActuelle ?>** sur **<?= $nombreTotalPages ?>** (<?= $nombreTotalClients ?> clients)
      </div>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
