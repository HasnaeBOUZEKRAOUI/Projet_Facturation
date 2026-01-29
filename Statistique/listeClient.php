<?php 
require "../db.php";
// --- 1. PARAMÈTRES DE PAGINATION ---
$ClientsParPage = 10; // Définir le nombre d'éléments par page

// Récupérer le numéro de page actuel (par défaut à 1)
$pageActuelle = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($pageActuelle < 1) {
    $pageActuelle = 1;
}

$offset = ($pageActuelle - 1) * $ClientsParPage;

$clients = [];
$nombreTotalClients = 0;
$nombreTotalPages = 1;
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE , PDO::ERRMODE_EXCEPTION);
    $ClientsParPage = 10;

    $sqlCount = "SELECT COUNT(idClient) FROM Client";
    $nombreTotalClients = $pdo->query($sqlCount)->fetchColumn();
    $nombreTotalPages = ceil($nombreTotalClients / $ClientsParPage);
    
    if ($pageActuelle > $nombreTotalPages && $nombreTotalPages > 0) {
        $pageActuelle = $nombreTotalPages;
        $offset = ($pageActuelle - 1) * $ClientsParPage;
    }
    
    $sql = "SELECT c.idClient,
            c.nom,
            COUNT(DISTINCT f.idFacture) AS nombre_factures,
            IFNULL(SUM(l.quantite * l.prixVente), 0) AS chiffre_affaire_client,
            (SELECT IFNULL(SUM(lf.quantite * lf.prixVente), 0)
            FROM ligneFacture lf) AS chiffre_affaire_global
            FROM client c
            LEFT JOIN facture f ON f.idClient = c.idClient
            LEFT JOIN ligneFacture l ON l.idFacture = f.idFacture
            GROUP BY c.idClient, c.nom
            ORDER BY chiffre_affaire_client DESC
            LIMIT :limit OFFSET :offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':limit', $ClientsParPage, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $listeClients = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    } catch(PDOException $e) {
        // Gestion des erreurs
        echo "<div class='alert alert-danger' role='alert'>Erreur de base de données : " . $e->getMessage() .$e->getLine(). "</div>";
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


  <!-- ===== Contenu principal ===== -->
  <div class="flex-grow-1 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2><i class="bi bi-box"></i> Liste des Clients</h2>
    </div>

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
              <td><?= htmlspecialchars($listeClient['nom']) ?></td>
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
