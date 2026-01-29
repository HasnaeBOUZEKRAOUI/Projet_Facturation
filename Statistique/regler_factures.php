<?php
require '../db.php';

if (!isset($_POST['factures']) || empty($_POST['factures'])) {
    header("Location: ../Client/show.php?id=" . $_POST['idClient']);
    exit;
}

$factures = $_POST['factures'];
$idClient = $_POST['idClient'];

try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sql = "UPDATE facture SET statut = 'réglée' WHERE idFacture = :id";
    $stmt = $pdo->prepare($sql);

    foreach ($factures as $idFacture) {
        $stmt->execute([':id' => $idFacture]);
    }

    header("Location: ../Client/show.php?id=$idClient&success=1");
    exit;

} catch (PDOException $e) {
    echo "Erreur : " . $e->getMessage();
}
