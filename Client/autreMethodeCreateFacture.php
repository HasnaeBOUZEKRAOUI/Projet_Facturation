<?php
require '../db.php'; // Connexion à la base de données
$message = "";
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header('Location: index.php'); // Redirection si l'ID est manquant ou invalide
  exit;
}
$idClient = $_GET['id'];

// --- Récupération des clients et des articles existants ---
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $articles = $pdo->query("SELECT idArticle, designation, prixVente FROM article ORDER BY designation ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    echo "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    exit;
}

$annee = date('Y');

        // Chercher la dernière facture de l'année
        $stmtf = $pdo->prepare("
            SELECT numFacture 
            FROM Facture 
            WHERE YEAR(dateFacture) = ? 
            ORDER BY idFacture DESC 
            LIMIT 1
        ");
        $stmtf->execute([$annee]);
        $last = $stmtf->fetch(PDO::FETCH_ASSOC);

        if ($last && !empty($last['numFacture'])) {
          $parts = explode('-', $last['numFacture']);
          $counter = (int)$parts[2] + 1;
      } else {
          $counter = 1; // première facture de l'année
      }


        // Formater 1 -> 0001
        $counter = str_pad($counter, 4, '0', STR_PAD_LEFT);

     $numeroFacture="FAC-$annee-$counter";

// --- Traitement du formulaire ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dateFacture = $_POST['dateFacture'];
    $statut = $_POST['statut'];
    $articlesChoisis = $_POST['articles'];
    $quantites = $_POST['quantite'];
    $prixVente = $_POST['prixVente'];
    
    if ($idClient && !empty($articlesChoisis)) {
        try {
            $pdo->beginTransaction();

            //  Insertion de la facture
            $sql = "INSERT INTO facture (dateFacture, statut,numFacture) VALUES (:dateFacture, :statut,:numFacture)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':dateFacture' => $dateFacture,
                ':statut' => $statut,
                ':numFacture'=>$numeroFacture
            ]);
            $idFacture = $pdo->lastInsertId();

            // 2️ Insertion des lignes de facture
            $sqlLigne = "INSERT INTO ligneFacture (idFacture, idArticle, quantite,prixVente) VALUES (:idFacture, :idArticle, :quantite,:prixVente)";
            $stmtLigne = $pdo->prepare($sqlLigne);
            foreach ($articlesChoisis as $index => $idArticle) {
                $qte = isset($quantites[$index]) && is_numeric($quantites[$index]) ? (int)$quantites[$index] : 1;
                $pv = isset($prixVente[$index]) && is_numeric($prixVente[$index]) ? (float)$prixVente[$index] : 0.0;
                $stmtLigne->execute([
                    ':idFacture' => $idFacture,
                    ':idArticle' => $idArticle,
                    ':quantite' => $qte,
                    ':prixVente'=>$pv
                ]);
            }

            $pdo->commit();
            $message = "<div class='alert alert-success'>Facture ajoutée avec succès !</div>";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "<div class='alert alert-danger'>Erreur : " . $e->getMessage() .$e->getLine().$e->getFile(). "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Veuillez sélectionner un client et au moins un article.</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nouvelle Facture</title>
  <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
  <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
  <script>
  // Ajouter dynamiquement des lignes d'articles
  function ajouterArticle() {
      const selectArticle = document.querySelector('#modele-article').cloneNode(true);
      selectArticle.classList.remove('d-none');
      document.querySelector('#articles-container').appendChild(selectArticle);
  }

  function supprimerArticle(btn) {
      btn.closest('.article-row').remove();
  }
  </script>
</head>
<body>

<?php include '../navbar.php'; ?>


  <!-- ===== Contenu principal ===== -->
  <div class="flex-grow-1 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2><i class="bi bi-file-earmark-plus"></i> Nouvelle Facture</h2>
      <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
    </div>

    <?= $message ?>

    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">Informations de la facture</div>
      <div class="card-body">
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Numero de facture :</label><?= $numeroFacture?><br>
            <label class="form-label">Client numero  :  </label><?= $idClient?>
              
          </div>

          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label">Date de facture</label>
              <input type="date" name="dateFacture" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Statut</label>
              <select name="statut" class="form-select">
                <option value="non réglée" selected>Non réglée</option>
                <option value="réglée">Réglée</option>
              </select>
            </div>
          </div>

          <hr>
          <h5><i class="bi bi-box"></i> Articles</h5>

          <div id="articles-container">
          <div id="modele-article" class="article-row d-flex gap-2 mb-2">
          <select name="articles[]" class="form-select" required>
                <option value="">-- Article --</option>
                <?php foreach ($articles as $article): ?>
                  <option value="<?= $article['idArticle'] ?>">
                    <?= htmlspecialchars($article['designation']) ?> (<?= $article['prixVente'] ?> MAD)
                  </option>
                <?php endforeach; ?>
              </select>
              <input type="number" name="quantite[]" class="form-control" min="1" placeholder="Quantité" required>
              <input type="number" name="prixVente[]" class="form-control"  placeholder="Prix de Vente" required>

              <button type="button" class="btn btn-danger" onclick="supprimerArticle(this)"><i class="bi bi-trash">Supprimer</i></button>
            </div>
          </div>

          <div class="mt-3">
            <button type="button" class="btn btn-outline-primary" onclick="ajouterArticle()">
              <i class="bi bi-plus-circle"></i> Ajouter un article
            </button>
          </div>

          <div class="text-end mt-4">
            <button type="submit" class="btn btn-success"><i class="bi bi-save"> Enregistrer la facture</i></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

</body>
</html>
