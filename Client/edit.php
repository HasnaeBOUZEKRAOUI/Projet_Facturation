<?php
require '../db.php'; // Inclure la connexion à la base de données

// Vérifie si l'ID du client est passé dans l'URL et est valide
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php'); // Redirection si l'ID est manquant ou invalide
    exit;
}

$idClient = $_GET['id'];
$client = []; // Tableau pour stocker les données du client

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Requête pour récupérer les données du client spécifique
    $sql = "SELECT idClient, nom, email, telephone, adresse FROM client WHERE idClient = :idClient";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':idClient' => $idClient]);
    
    $client = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $nom = $_POST['nom'];
        $email = $_POST['email'];
        $telephone = $_POST['telephone'];
        $adresse = $_POST['adresse'];
        
    
        $update = $pdo->prepare("UPDATE client SET  nom=:nom, email=:email, telephone = :telephone, adresse = :adresse WHERE idClient = :idClient");

        if ($update->execute([':nom'=> $nom,':email' => $email,':telephone' => $telephone,':adresse' => $adresse,':idClient'=>$idClient])) {

        echo "<div class='alert alert-success'>L'étudiant a été modifié avec succès.</div>";
        echo "<script>setTimeout(() => window.location.href='index.php', 1000);</script>";
    
        } else {
        echo "<div class='alert alert-danger'>Erreur lors de la mise à jour :</div>";
        }
    
      
    }
    // Si aucun client n'est trouvé, rediriger
    if (!$client) {
        header('Location: index.php');
        exit;
    }

} catch (PDOException $e) {
    echo "<div class='alert alert-danger' role='alert'>Erreur de base de données : " . $e->getMessage() .$e->getLine(). "</div>";
    exit;
}

// Les données du client sont maintenant stockées dans la variable $client
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modifier le Client - <?= htmlspecialchars($client['nom']) ?></title>

    <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
    <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>

<?php include '../navbar.php'; ?>


    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-pencil-square"></i> Modifier le Client : <?= htmlspecialchars($client['nom']) ?></h2>
            
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="" method="POST"> 
                    
                    <input type="hidden" name="idClient" value="<?= htmlspecialchars($client['idClient']) ?>">

                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom du Client <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required 
                               value="<?= htmlspecialchars($client['nom']) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?= htmlspecialchars($client['email']) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" class="form-control" id="telephone" name="telephone" 
                               value="<?= htmlspecialchars($client['telephone']) ?>">
                    </div>

                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse Complète</label>
                        <textarea class="form-control" id="adresse" name="adresse" rows="3"><?= htmlspecialchars($client['adresse']) ?></textarea>
                    </div>

                    <div class="mt-4 pt-2 border-top">
                        <button type="submit" class="btn btn-warning me-2">
                            <i class="bi bi-save"></i> Mettre à jour le client
                        </button>
                        <a href="index.php" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
</body>
</html>