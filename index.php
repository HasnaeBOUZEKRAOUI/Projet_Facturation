<?php
require "db.php";

// Récupération statistiques
try {

    // Total clients
    $totalClients = $pdo->query("SELECT COUNT(*) FROM client")->fetchColumn();

    // Total articles
    $totalArticles = $pdo->query("SELECT COUNT(*) FROM article")->fetchColumn();

    // Total factures
    $totalFactures = $pdo->query("SELECT COUNT(*) FROM facture")->fetchColumn();

    // Factures réglées
    $facturesReglees = $pdo->query("SELECT COUNT(*) FROM facture WHERE statut='réglée'")->fetchColumn();

    // Factures non réglées
    $facturesNonReglees = $pdo->query("SELECT COUNT(*) FROM facture WHERE statut='non réglée'")->fetchColumn();

    // Dernières factures
    $stmt = $pdo->prepare("SELECT f.idFacture, f.numFacture, f.dateFacture, f.statut, 
                                c.nom AS client, 
                                (SELECT SUM(l.quantite * l.prixVente) 
                                    FROM ligneFacture l WHERE l.idFacture = f.idFacture) AS montant
                            FROM facture f 
                            JOIN client c ON c.idClient = f.idClient
                            ORDER BY f.dateFacture DESC 
                            LIMIT 5
    ");

    $stmt->execute();
    $lastFactures = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    echo "Erreur SQL : " . $e->getMessage();
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>

    <link rel="stylesheet" href="bootstrap-5.3.6/css/bootstrap.min.css">
    <link rel="stylesheet" href="bootstrap-5.3.6/icons/bootstrap-icons.css">


    <style>
        .card {
            border-radius: 14px;
        }
        .card-icon {
            font-size: 2.3rem;
            opacity: .7;
        }
    </style>
</head>

<body>


    <?php include "navbar.php"; ?>

    <div class="flex-grow-1 p-4">

        <h2><i class="bi bi-speedometer2"></i> Tableau de bord</h2>
        <hr>

        <!-- STATISTIQUES -->
        <div class="row g-4">

            <div class="col-md-4">
                <div class="card shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Clients</h5>
                            <h3><?= $totalClients ?></h3>
                        </div>
                        <i class="bi bi-people card-icon"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Articles</h5>
                            <h3><?= $totalArticles ?></h3>
                        </div>
                        <i class="bi bi-box-seam card-icon"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card shadow-sm p-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h5>Factures</h5>
                            <h3><?= $totalFactures ?></h3>
                        </div>
                        <i class="bi bi-receipt card-icon"></i>
                    </div>
                </div>
            </div>

        </div>

       

        <!-- DERNIÈRES FACTURES -->
        <div class="card shadow-sm mt-4">
            <div class="card-header">
                <h5><i class="bi bi-clock-history"></i> Dernières factures</h5>
            </div>

            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Montant</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lastFactures as $f): ?>
                    <tr>
                        <td><?= $f['numFacture'] ?></td>
                        <td><?= $f['client'] ?></td>
                        <td><?= $f['dateFacture'] ?></td>
                        <td><?= number_format($f['montant'], 2) ?> MAD</td>
                        <td>
                            <?php if ($f['statut'] === "réglée"): ?>
                                <span class="badge bg-success">Réglée</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Non réglée</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        </div>

    </div>
</div>

</body>
</html>
