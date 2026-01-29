<?php
require '../db.php'; 

if($_SERVER['REQUEST_METHOD']==='POST'){
    
    $nom = htmlspecialchars(trim($_POST['nom']));
    $email = htmlspecialchars(trim($_POST['email']));
    $telephone = htmlspecialchars(trim($_POST['telephone']));
    $adresse = htmlspecialchars(trim($_POST['adresse']));

   
    $sql = "INSERT INTO client (nom, email, telephone, adresse) VALUES (?, ?, ?, ?)"; 

    try {
        $stmt = $pdo->prepare($sql);
        
        $stmt->execute([$nom, $email, $telephone, $adresse]);
        
        $message_success = "Le client **$nom** a été enregistré avec succès.";

        
        header('location: index.php?success=' . urlencode($message_success));
        exit();
        
        echo "<div class='alert alert-success' role='alert'>$message_success</div>";

    } catch(PDOException $e) {
        $message_error = "Le client n'a pas pu être enregistré. Erreur : " . $e->getFile().$e->getLine();
        header('location: index.php?error=' . urlencode($message_error));
        exit();
        echo "<div class='alert alert-danger' role='alert'>$message_error</div>";

    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ajouter un Client</title>

    <link rel="stylesheet" href="../bootstrap-5.3.6/css/bootstrap.min.css">
    <link rel="stylesheet" href="../bootstrap-5.3.6/icons/bootstrap-icons.css">
</head>
<body>


<?php include '../navbar.php'; ?>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-person-plus"></i> Ajouter un Client</h2>
            <a href="index.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Retour à la liste
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <form action="" method="POST"> 
                    
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom du Client <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required placeholder="Ex: Dupont SARL">
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="Ex: contact@dupont.fr">
                    </div>

                    <div class="mb-3">
                        <label for="telephone" class="form-label">Téléphone</label>
                        <input type="tel" class="form-control" id="telephone" name="telephone" placeholder="Ex: 01 23 45 67 89">
                    </div>

                    <div class="mb-3">
                        <label for="adresse" class="form-label">Adresse Complète</label>
                        <textarea class="form-control" id="adresse" name="adresse" rows="3" placeholder="Ex: 10 Rue de la Paix, 75000 Paris"></textarea>
                    </div>

                    <div class="mt-4 pt-2 border-top">
                        <button type="submit" class="btn btn-success me-2">
                            <i class="bi bi-check-circle"></i> Enregistrer le client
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