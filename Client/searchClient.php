<?php
require '../db.php';

$term = isset($_GET['term']) ? $_GET['term'] : '';

$sql = "SELECT idClient, nom 
        FROM client 
        WHERE nom LIKE :term 
        ORDER BY nom ASC LIMIT 10";

$stmt = $pdo->prepare($sql);
$t = "%$term%";
$stmt->bindParam(':term', $t, PDO::PARAM_STR);
$stmt->execute();

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
