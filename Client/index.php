<?php
require '../db.php'; // Connexion à la base de données

// --- 1. PARAMÈTRES DE PAGINATION ---
$clientsParPage = 10; // Définir le nombre d'éléments par page

// Récupérer le numéro de page actuel (par défaut à 1)
$pageActuelle = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($pageActuelle < 1) {
    $pageActuelle = 1;
}

$offset = ($pageActuelle - 1) * $clientsParPage;

$clients = [];
$nombreTotalClients = 0;
$nombreTotalPages = 1;

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE , PDO::ERRMODE_EXCEPTION);

    // --- 2. CALCULER LE NOMBRE TOTAL DE CLIENTS ---
    $sqlCount = "SELECT COUNT(idClient) FROM Client";
    $nombreTotalClients = $pdo->query($sqlCount)->fetchColumn();
    $nombreTotalPages = ceil($nombreTotalClients / $clientsParPage);

    // Si la page demandée est au-delà du nombre total de pages, revenir à la dernière
    if ($pageActuelle > $nombreTotalPages && $nombreTotalPages > 0) {
        $pageActuelle = $nombreTotalPages;
        $offset = ($pageActuelle - 1) * $clientsParPage;
    }


    // --- 3. REQUÊTE POUR SÉLECTIONNER LES CLIENTS DE LA PAGE ACTUELLE ---
    $sql = "SELECT idClient, nom, email, telephone, adresse 
            FROM client 
            ORDER BY idClient ASC
            LIMIT :limit OFFSET :offset"; 
    
    $stmt = $pdo->prepare($sql);
    
    // Liaison des paramètres LIMIT et OFFSET (IMPORTANT pour la sécurité et l'intégrité)
    $stmt->bindParam(':limit', $clientsParPage, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    
    $stmt->execute();

    // Récupérer les résultats pour la page
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    // Gestion des erreurs
    echo "<div class='alert alert-danger' role='alert'>Erreur de base de données : " . $e->getMessage() . "</div>";
    exit; 
}
// --- SUPPRESSION D'UN CLIENT ---
if (isset($_GET['delete_id']) && is_numeric($_GET['delete_id'])) {
  $deleteId = (int)$_GET['delete_id'];

  try {
      $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

      // Optionnel : vérifier si le client existe
      $stmt = $pdo->prepare("SELECT * FROM client WHERE idClient = ?");
      $stmt->execute([$deleteId]);
      $client = $stmt->fetch(PDO::FETCH_ASSOC);

      if ($client) {
          // Supprimer le client
          $stmtDelete = $pdo->prepare("DELETE FROM client WHERE idClient = ?");
          $stmtDelete->execute([$deleteId]);
          $message = "Client '{$client['nom']}' supprimé avec succès !";
      } else {
          $message = "Client introuvable.";
      }

  } catch (PDOException $e) {
      $message = "Erreur lors de la suppression : " . $e->getMessage();
  }
}


?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Liste des Clients</title>

  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
  <style>
    /* Style pour le bouton "Détail" s'il n'existe pas dans votre thème Bootstrap */
    .btn-detail {
        color: #fff;
        background-color: #0d6efd; /* Bleu primaire */
        border-color: #0d6efd;
    }
  </style>
  
</head>
<body>
<?php include '../navbar.php'; ?>

  <div class="flex-grow-1 p-4">
  <?php if (!empty($message)): ?>
<div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2><i class="bi bi-people"></i> Liste des Clients</h2>
     

      <a href="create.php" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Ajouter un client
      </a>
    </div>

    <table class="table table-striped table-bordered">
      <thead class="table-dark">
        <tr>
          <th>ID</th>
          <th>Nom</th>
          <th>Email</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($clients) > 0): ?>
          <?php foreach ($clients as $client): ?>
            <tr>
              <td><?= htmlspecialchars($client['idClient']) ?></td>
              <td><?= htmlspecialchars($client['nom']) ?></td>
              <td><?= htmlspecialchars($client['email']) ?></td>
              <td class="text-center" style="width:300px;">
                <a href="show.php?id=<?= $client['idClient'] ?>" class="btn btn-sm btn-detail" title="Voir les détails">
                  <i class="bi bi-eye"></i> Voir
                </a>
                <a href="edit.php?id=<?= $client['idClient'] ?>" class="btn btn-sm btn-warning" title="Modifier">
                  <i class="bi bi-pencil-square"></i> Edit
                </a>
                <a href="index.php?delete_id=<?= $client['idClient'] ?>" 
                  class="btn btn-sm btn-danger" 
                  onclick="return confirm('Supprimer le client <?= htmlspecialchars($client['nom']) ?> ?')" 
                  title="Supprimer">
                  <i class="bi bi-trash"></i> Del
                </a>
                <a href="createFacture.php?id=<?= $client['idClient']?>" class="btn btn-primary">
                  <i class="bn bn-file-earmark-plus"></i> Ajouter facture
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="4" class="text-center">
              **Aucun client trouvé.**
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($nombreTotalPages > 1): // Afficher la pagination si plus d'une page ?>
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
        Page **<?= $pageActuelle ?>** sur **<?= $nombreTotalPages ?>** (<?= $nombreTotalClients ?> clients au total)
    </div>
    <?php endif; ?>

  </div>
</div>


</body>
</html>