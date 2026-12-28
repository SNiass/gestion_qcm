```php
<?php
require_once "../config/database.php";

$message = "";

$stmt = $pdo->query("SELECT COUNT(*) FROM administrateurs");
$nombre = (int) $stmt->fetchColumn();

if ($nombre > 0) {
    die("Un administrateur existe déjà. Création désactivée.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom = trim($_POST["nom"]);
    $email = trim($_POST["email"]);
    $mot_de_passe = $_POST["mot_de_passe"];

    if ($nom === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mot_de_passe) < 6) {
        $message = "Vérifie les informations. Le mot de passe doit avoir au moins 6 caractères.";
    } else {
        $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO administrateurs (nom, email, mot_de_passe)
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$nom, $email, $hash]);
            $message = "Administrateur créé avec succès !";
        } catch (PDOException $e) {
            $message = "Erreur : cet email existe peut-être déjà.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer administrateur</title>
</head>
<body>
    <h2>Créer le premier administrateur</h2>

    <p><?= htmlspecialchars($message) ?></p>

    <form method="POST">
        <label>Nom :</label><br>
        <input type="text" name="nom" required><br><br>

        <label>Email :</label><br>
        <input type="email" name="email" required><br><br>

        <label>Mot de passe :</label><br>
        <input type="password" name="mot_de_passe" required minlength="6"><br><br>

        <button type="submit">Créer l'administrateur</button>
    </form>
</body>
</html>
```