<?php
require '../db.php'; // Connexion à la base de données

// --- 1. Pagination ---
$articlesParPage = 10;
$pageActuelle = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($pageActuelle < 1) $pageActuelle = 1;
$offset = ($pageActuelle - 1) * $articlesParPage;

$articles = [];
$nombreTotalArticles = 0;
$nombreTotalPages = 1;

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Compter le nombre total d'articles
    $sqlCount = "SELECT COUNT(idArticle) FROM article";
    $nombreTotalArticles = $pdo->query($sqlCount)->fetchColumn();
    $nombreTotalPages = ceil($nombreTotalArticles / $articlesParPage);

    if ($pageActuelle > $nombreTotalPages && $nombreTotalPages > 0) {
        $pageActuelle = $nombreTotalPages;
        $offset = ($pageActuelle - 1) * $articlesParPage;
    }

    // Sélectionner les articles
    $sql = "SELECT *
            FROM article 
            ORDER BY idArticle DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':limit', $articlesParPage, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
  <title>Liste des Articles</title>
  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>

<?php include '../navbar.php'; ?>

  <!-- ===== Contenu principal ===== -->
  <div class="flex-grow-1 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2><i class="bi bi-box"></i> Liste des Articles</h2>
    </div>

    <table class="table table-striped table-bordered align-middle">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Désignation</th>
          <th>Prix (DH)</th>
          <th>Quantité stock</th>
          <th>Quantité critique</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($articles) > 0): ?>
          <?php foreach ($articles as $article): ?>
            <tr>
              <td><?= htmlspecialchars($article['idArticle']) ?></td>
              <td><?= htmlspecialchars($article['designation']) ?></td>
              <td><?= htmlspecialchars($article['prixVente']) ?></td>
              <td><?=htmlspecialchars($article['qteStock'])?></td>
              <td><?=htmlspecialchars($article['qteCritique'])?></td>

            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center">**Aucun article trouvé.**</td></tr>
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
        Page **<?= $pageActuelle ?>** sur **<?= $nombreTotalPages ?>** (<?= $nombreTotalArticles ?> articles)
      </div>
    <?php endif; ?>
  </div>
</div>

</body>
</html>
