<?php
// On définit les informations de connexion
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_chantiers');
define('DB_USER', 'root');       // utilisateur par défaut de XAMPP
define('DB_PASS', '');           // mot de passe vide par défaut dans XAMPP

function getConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
            DB_USER,
            DB_PASS
        );
        // Si erreur SQL → afficher l'erreur (utile en développement)
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["erreur" => "Connexion impossible : " . $e->getMessage()]);
        exit();
    }
}
?>