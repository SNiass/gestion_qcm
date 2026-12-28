
<?php
session_start();
require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"]);
    $mot_de_passe = $_POST["mot_de_passe"];

    $stmt = $pdo->prepare(
        "SELECT * FROM participants WHERE email = ?"
    );
    $stmt->execute([$email]);

    $participant = $stmt->fetch();

    if ($participant && password_verify($mot_de_passe, $participant["mot_de_passe"])) {

        session_regenerate_id(true);

        $_SESSION["participant_id"] = $participant["id"];
        $_SESSION["participant_nom"] =
            $participant["prenom"] . " " . $participant["nom"];

        header("Location: participant/accueil.php");
        exit;

    } else {
        $message = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Connexion participant</title>
<style>
body {
    font-family: Arial;
    background: #f1f4f9;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
form {
    background: white;
    padding: 30px;
    width: 350px;
    border-radius: 12px;
    box-shadow: 0 4px 15px #ccc;
}
input, button {
    width: 100%;
    padding: 12px;
    margin: 8px 0;
    box-sizing: border-box;
}
button {
    background: #135bec;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 6px;
}
h2 { text-align: center; }
.message { text-align: center; color: red; }
</style>
</head>
<body>

<form method="POST">
    <h2>Connexion</h2>

    <p class="message">
        <?= htmlspecialchars($message) ?>
    </p>

    <input type="email" name="email" placeholder="Adresse e-mail" required>

    <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>

    <button type="submit">Se connecter</button>

    <p>Pas encore inscrit ?
        <a href="inscription.php">Créer un compte</a>
    </p>
</form>

</body>
</html>
