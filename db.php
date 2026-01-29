
<?php
  $server = "localhost";
  $user = "root";
  $password = "";
  $db = "AppFacturation"; 
  $dsn = "mysql:host=$server;dbname=$db;charset=utf8";
  
  // Options PDO recommandées
  $options = [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     
      PDO::ATTR_EMULATE_PREPARES   => false,
  ];
  
  try {
      $pdo = new PDO($dsn, $user, $password, $options);
      // echo "Connexion réussie !"; // (Pour le test)
  } catch (\PDOException $e) {
      echo "Échec de la connexion à la base de données : " . $e->getMessage();
      exit();
  }
?>