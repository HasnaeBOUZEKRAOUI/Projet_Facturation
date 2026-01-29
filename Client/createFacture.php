<?php
// Démarrer la session en tout premier lieu
session_start(); 
require '../db.php'; // Connexion à la base de données
$message = "";

// -----------------------------------------------------------
// --- 1. Gestion des lignes de facture via SESSION
// -----------------------------------------------------------
if (!isset($_SESSION['lignes_facture'])) {
    $_SESSION['lignes_facture'] = [];
}

if (isset($_GET['action']) && $_GET['action'] === 'supprimer_ligne' && isset($_GET['index'])) {
    $index = (int)$_GET['index'];
    if (isset($_SESSION['lignes_facture'][$index])) {
        unset($_SESSION['lignes_facture'][$index]);
        $_SESSION['lignes_facture'] = array_values($_SESSION['lignes_facture']);
    }
    header('Location: ' . basename(__FILE__) . '?id=' . $_GET['id']);
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'ajouter_ligne') {
    $idArticle = $_POST['idArticle_add'] ;
    $quantite = $_POST['quantite_add'] ;
    $prixVente = $_POST['prixVente_add'] ;

    if ($idArticle && is_numeric($quantite) && $quantite > 0 && is_numeric($prixVente) && $prixVente >= 0) {
        
        $stmt_art = $pdo->prepare("SELECT designation FROM article WHERE idArticle = ?");
        $stmt_art->execute([$idArticle]);
        $art = $stmt_art->fetch(PDO::FETCH_ASSOC);

        if ($art) {
            $ligne = [
                'idArticle' => (int)$idArticle,
                'designation' => $art['designation'],
                'quantite' => (int)$quantite,
                'prixVente' => (float)$prixVente,
            ];
            $_SESSION['lignes_facture'][] = $ligne; 
        } else {
             $message = "<div class='alert alert-danger'>Article sélectionné invalide.</div>";
        }
        
    } else {
        $message = "<div class='alert alert-warning'>Veuillez remplir correctement tous les champs d'ajout.</div>";
    }

    header('Location: ' . basename(__FILE__) . '?id=' . $_GET['id']);
    exit;
}
// -----------------------------------------------------------


// Vérification de l'ID client et récupération des articles (inchangé)
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit;
}
$idClient = $_GET['id'];

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $pdo->query("SELECT idArticle, designation, prixVente FROM article ORDER BY designation ASC");
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    exit;
}

// Génération du numéro de facture (inchangé)
$annee =date('Y');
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
    $counter = 1; 
}

$counter = str_pad($counter, 4, '0', STR_PAD_LEFT);
$numeroFacture = "FAC-$annee-$counter";


// -----------------------------------------------------------
// --- 2. Traitement du formulaire de VALIDATION FINALE
// -----------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'valider_facture') {
    
    $dateFacture = $_POST['dateFacture'];
    $statut = $_POST['statut'];
    $lignesFacture = $_SESSION['lignes_facture']; // Utilisation des données de SESSION pour l'insertion DB

    if ($idClient && !empty($lignesFacture)) {
        try {
            $pdo->beginTransaction();

            // 1️ Insertion de la facture
            $sql = "INSERT INTO facture (idClient, dateFacture, statut, numFacture) VALUES (:idClient, :dateFacture, :statut, :numFacture)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':idClient' => $idClient, 
                ':dateFacture' => $dateFacture,
                ':statut' => $statut,
                ':numFacture' => $numeroFacture
            ]);
            $idFacture = $pdo->lastInsertId();

            // 2️ Insertion des lignes de facture depuis la session
            $sqlLigne = "INSERT INTO ligneFacture (idFacture, idArticle, quantite, prixVente) VALUES (:idFacture, :idArticle, :quantite, :prixVente)";
            $stmtLigne = $pdo->prepare($sqlLigne);

            foreach ($lignesFacture as $ligne) {
                $stmtLigne->execute([
                    ':idFacture' => $idFacture,
                    ':idArticle' => $ligne['idArticle'],
                    ':quantite' => $ligne['quantite'],
                    ':prixVente' => $ligne['prixVente']
                ]);
            }
            // 3 Mise à jour du stock pour chaque article vendue
            $sqlStock = "UPDATE article 
                        SET qteStock = qteStock - :quantite 
                        WHERE idArticle = :idArticle";
            $stmtStock = $pdo->prepare($sqlStock);

            foreach ($lignesFacture as $ligne) {
                // Vérifier d'abord si la quantité demandée ne dépasse pas le stock
                $checkStock = $pdo->prepare("SELECT qteStock FROM article WHERE idArticle = ?");
                $checkStock->execute([$ligne['idArticle']]);
                $articleStock = $checkStock->fetchColumn();

                if ($articleStock < $ligne['quantite']) {
                    // Annule toute la transaction si le stock est insuffisant
                    throw new PDOException("Stock insuffisant pour l'article ID {$ligne['idArticle']} !");
                }

                // Met à jour le stock si tous est bonnn
                $stmtStock->execute([
                    ':quantite' => $ligne['quantite'],
                    ':idArticle' => $ligne['idArticle']
                ]);
            }

            $pdo->commit();
            $message = "<div class='alert alert-success'>Facture **$numeroFacture** ajoutée avec succès !</div>";
            
            // CRUCIAL : Vider le tableau de session après l'enregistrement en base de données
            unset($_SESSION['lignes_facture']); 
            $message_success = "La facture  **$idFacture** a été enregistré avec succès.";

            header('location: index.php?success='.$message_success);
           
            echo "<div class='alert alert-success' role='alert'>$message_success</div>";

        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "<div class='alert alert-danger'>Erreur lors de l'enregistrement: " . $e->getMessage() . "</div>";
        }
    } else {
        $message = "<div class='alert alert-warning'>Veuillez ajouter au moins un article à la facture avant de valider.</div>";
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
    <style>
        .input-inline { width: 150px; }
    </style>
    <script>
        
        
        /** Calcule et affiche le total au pied du tableau, et active/désactive le bouton Valider */
        function calculerTotal() {
            // Le total est calculé par PHP à chaque rechargement. Cette fonction s'assure juste
            // que le bouton de validation est géré correctement côté client.
            const btnValider = document.querySelector('button[form="form-facture"]');
            const lignesCount = document.querySelectorAll('#articles-tbody tr').length;
            btnValider.disabled = lignesCount === 0;
        }

        document.addEventListener('DOMContentLoaded', calculerTotal);
    </script>
</head>
<body>
<?php include '../navbar.php'; ?>


    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="bi bi-file-earmark-plus"></i> Nouvelle Facture</h2>
            <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
        </div>

        <?= $message ?>

        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">Informations de la facture</div>
            <div class="card-body">
                
                <form method="post" id="form-facture"> 
                    <input type="hidden" name="action" value="valider_facture">
                    
                    <div class="mb-3">
                        <label class="form-label">Numéro de facture :</label> **<?= $numeroFacture ?>**<br>
                        <label class="form-label">Client numéro :</label> **<?= $idClient ?>**
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Date de facture</label>
                            <input type="date" name="dateFacture" class="form-control" value="<?=date('Y-m-d')?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Statut</label>
                            <select name="statut" class="form-select">
                                <option value="non réglée" selected>Non réglée</option>
                                <option value="réglée">Réglée</option>
                            </select>
                        </div>
                    </div>
                </form> 


                <hr>
                <h5><i class="bi bi-box"></i> Ajouter un article</h5>
                <form method="post" class="d-flex gap-2 mb-3 align-items-end p-3 border rounded bg-light">
                    <input type="hidden" name="action" value="ajouter_ligne">
                    
                    <div class="flex-grow-1">
                        <label class="form-label small mb-0">Article</label>
                        <select id="idArticle_add" name="idArticle_add" class="form-select"  required>
                            <option value="">-- Sélectionner l'Article --</option>
                            <?php foreach ($articles as $article): ?>
                                <option value="<?= $article['idArticle'] ?>">
                    <?= htmlspecialchars($article['designation']) ?> (<?= $article['prixVente'] ?> MAD)
                  </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="input-inline">
                        <label class="form-label small mb-0">Quantité</label>
                        <input type="number" id="quantite_add" name="quantite_add" class="form-control" min="1" value="1" required>
                    </div>

                    <div class="input-inline">
                        <label class="form-label small mb-0">Prix Vente (MAD)</label>
                        <input type="number" id="prixVente_add" name="prixVente_add" class="form-control" step="0.01" min="0" value="0.00" required>
                    </div>
                    
                    <div>
                         <button type="submit" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Ajouter
                        </button>
                    </div>
                </form> 

                <hr>
                <h5><i class="bi bi-list-ul"></i> Lignes de Facture (Tableau des sessions)</h5>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th style="width: 80px;">ID Article</th>
                                <th>Désignation</th>
                                <th style="width: 150px;" class="text-end">Prix Vente</th>
                                <th style="width: 100px;" class="text-center">Qté</th>
                                <th style="width: 100px;" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="articles-tbody">
                            <?php $totalFacture = 0; ?>
                            <?php foreach ($_SESSION['lignes_facture'] as $index => $ligne): 
                                $totalLigne = $ligne['quantite'] * $ligne['prixVente'];
                                $totalFacture += $totalLigne;
                            ?>
                            <tr>
                                <td><?= $ligne['idArticle'] ?></td>
                                <td><?= htmlspecialchars($ligne['designation']) ?></td>
                                <td class="text-end"><?= number_format($ligne['prixVente'], 2) ?> MAD</td>
                                <td class="text-center"><?= $ligne['quantite'] ?></td>
                                
                                <td class="text-center">
                                    <a href="<?= basename(__FILE__) ?>?id=<?= $idClient ?>&action=supprimer_ligne&index=<?= $index ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette ligne ?')">
                                        <i class="bi bi-trash">Del</i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end bg-light">**Total Facture :**</th>
                                <th colspan="2" class="text-end bg-light"><strong id="total-facture"><?= number_format($totalFacture, 2) ?> MAD</strong></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" form="form-facture" class="btn btn-success btn-lg" disabled>
                        <i class="bi bi-check-circle"></i> **Valider et Enregistrer la facture**
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="../bootstrap-5.3.6/js/bootstrap.bundle.min.js"></script>
</body>
</html>