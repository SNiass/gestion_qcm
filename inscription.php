
<?php
require_once 'config/database.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom"] ?? "");
    $prenom = trim($_POST["prenom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    if (empty($nom) || empty($prenom) ||
        empty($email) || empty($mot_de_passe)) {

        $message = "Veuillez remplir tous les champs.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Adresse email invalide.";

    } elseif (strlen($mot_de_passe) < 6) {

        $message = "Le mot de passe doit contenir au moins 6 caractères.";

    } else {

        $verif = $pdo->prepare(
            "SELECT id FROM participants WHERE email = ?"
        );
        $verif->execute([$email]);

        if ($verif->fetch()) {

            $message = "Cette adresse email existe déjà.";

        } else {

            $hash = password_hash(
                $mot_de_passe,
                PASSWORD_DEFAULT
            );

            $sql = $pdo->prepare(
                "INSERT INTO participants
                (nom, prenom, email, mot_de_passe)
                VALUES (?, ?, ?, ?)"
            );

            $sql->execute([
                $nom,
                $prenom,
                $email,
                $hash
            ]);

            header("Location: connexion.php?inscription=success");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Inscription - Gestion QCM</title>
</head>
<body>

<h2>Créer un compte participant</h2>

<p style="color:red;">
    <?= htmlspecialchars($message) ?>
</p>

<form method="POST">

    <label>Nom</label><br>
    <input type="text" name="nom" required><br><br>

    <label>Prénom</label><br>
    <input type="text" name="prenom" required><br><br>

    <label>Email</label><br>
    <input type="email" name="email" required><br><br>

    <label>Mot de passe</label><br>
    <input type="password" name="mot_de_passe"
           minlength="6" required><br><br>

    <button type="submit">S'inscrire</button>

</form>

<p>Déjà inscrit ?
    <a href="connexion.php">Se connecter</a>
</p>

</body>
</html>
