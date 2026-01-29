<?php
require "../db.php";

// --- 1 Pagination ---
$articlesParPage = 10;
$pageActuelle = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($pageActuelle < 1) $pageActuelle = 1;
$offset = ($pageActuelle - 1) * $articlesParPage;

// --- 2 Compter total des factures ---
$sqlCount = "SELECT COUNT(*) AS total FROM Facture";
$totalResult = $pdo->query($sqlCount)->fetch();
$nombreTotalFactures = $totalResult['total'] ?? 0;
$nombreTotalPages = ceil($nombreTotalFactures / $articlesParPage);

// --- 3 Requête principale avec LIMIT ---
$sql = "SELECT f.numFacture, f.dateFacture, c.nom, c.adresse
    FROM Facture f
    JOIN ligneFacture l ON l.idFacture = f.idFacture
    JOIN Client c ON c.idClient = f.idClient
    GROUP BY f.idFacture
    ORDER BY f.dateFacture DESC
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $articlesParPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Liste des Factures</title>

  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>

<?php include '../navbar.php'; ?>

<div class="flex-grow-1 p-4">

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-receipt"></i> Liste des Factures</h2>
  </div>

  <table class="table table-striped table-bordered align-middle">
    <thead class="table-dark">
      <tr>
        <th>ID Facture</th>
        <th>Client</th>
        <th>Adresse</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody>

    <?php if ($result): ?>
      <?php foreach ($result as $facture): ?>
        <tr>
          <td><?= htmlspecialchars($facture['numFacture']) ?></td>
          <td><?= htmlspecialchars($facture['nom']) ?></td>
          <td><?= htmlspecialchars($facture['adresse']) ?></td>
          <td><?= htmlspecialchars($facture['dateFacture']) ?></td>
        </tr>
      <?php endforeach; ?>

    <?php else: ?>
      <tr><td colspan="4" class="text-center">Aucune facture trouvée.</td></tr>
    <?php endif; ?>

    </tbody>
  </table>

  <!-- Pagination -->
  <?php if ($nombreTotalPages > 1): ?>
  <div class="d-flex justify-content-center mt-4">
    <nav>
      <ul class="pagination">

        <li class="page-item <?= ($pageActuelle <= 1) ? 'disabled' : '' ?>">
          <a class="page-link" href="index.php?page=<?= $pageActuelle - 1 ?>">Précédent</a>
        </li>

        <?php for ($i = 1; $i <= $nombreTotalPages; $i++): ?>
          <li class="page-item <?= ($i == $pageActuelle) ? 'active' : '' ?>">
            <a class="page-link" href="index.php?page=<?= $i ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>

        <li class="page-item <?= ($pageActuelle >= $nombreTotalPages) ? 'disabled' : '' ?>">
          <a class="page-link" href="index.php?page=<?= $pageActuelle + 1 ?>">Suivant</a>
        </li>

      </ul>
    </nav>
  </div>

  <div class="text-center text-muted mt-2">
    Page <b><?= $pageActuelle ?></b> sur <b><?= $nombreTotalPages ?></b>  
    (<?= $nombreTotalFactures ?> factures)
  </div>
  <?php endif; ?>

</div>

</body>
</html>
