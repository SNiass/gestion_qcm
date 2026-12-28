
<?php
session_start();
require_once "../config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT * FROM administrateurs WHERE email = ?"
    );
    $stmt->execute([$email]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($mot_de_passe, $admin["mot_de_passe"])) {

        $_SESSION["admin_id"] = $admin["id"];
        $_SESSION["admin_nom"] = $admin["nom"];

        header("Location: accueil.php");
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
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion administrateur | Gestion QCM</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f1f5fb;
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 950px;
    min-height: 570px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: white;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 15px 50px rgba(20,43,82,.12);
}

/* PARTIE GAUCHE */
.presentation {
    background: linear-gradient(145deg, #142b52, #1d4ed8);
    color: white;
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 55px;
}

.logo-icon {
    background: rgba(255,255,255,.16);
    padding: 13px;
    border-radius: 12px;
    font-size: 25px;
}

.logo h2 {
    font-size: 21px;
}

.presentation h1 {
    font-size: 31px;
    line-height: 1.3;
    margin-bottom: 20px;
}

.presentation p {
    color: #dbeafe;
    font-size: 14px;
    line-height: 1.8;
}

.features {
    margin-top: 35px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
    font-size: 13px;
    color: #e5edff;
}

.feature span {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,.15);
    border-radius: 9px;
}

/* PARTIE DROITE */
.formulaire {
    padding: 65px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.formulaire h2 {
    font-size: 25px;
    color: #142b52;
    margin-bottom: 10px;
}

.sous-titre {
    font-size: 13px;
    color: #8491a5;
    margin-bottom: 35px;
    line-height: 1.6;
}

.champ {
    margin-bottom: 22px;
}

.champ label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #26334d;
    margin-bottom: 10px;
}

.champ input {
    width: 100%;
    padding: 15px;
    border: 1px solid #dce3ed;
    border-radius: 9px;
    outline: none;
    font-size: 13px;
    font-family: inherit;
    transition: .2s;
}

.champ input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.10);
}

button {
    width: 100%;
    padding: 15px;
    border: none;
    background: #2563eb;
    color: white;
    font-size: 14px;
    font-weight: 700;
    border-radius: 9px;
    cursor: pointer;
    transition: .2s;
    margin-top: 5px;
}

button:hover {
    background: #1d4ed8;
    transform: translateY(-2px);
}

.erreur {
    background: #fef2f2;
    color: #dc2626;
    padding: 13px;
    border-radius: 8px;
    font-size: 12px;
    margin-bottom: 20px;
    border: 1px solid #fecaca;
}

.footer {
    margin-top: 35px;
    text-align: center;
    color: #9aa5b5;
    font-size: 11px;
}

/* RESPONSIVE */
@media(max-width: 750px) {
    .container {
        grid-template-columns: 1fr;
    }

    .presentation {
        padding: 30px;
    }

    .presentation h1 {
        font-size: 24px;
    }

    .logo {
        margin-bottom: 25px;
    }

    .features {
        margin-top: 20px;
    }

    .formulaire {
        padding: 35px 25px;
    }
}
</style>
</head>

<body>

<div class="container">

    <section class="presentation">

        <div class="logo">
            <div class="logo-icon">📚</div>
            <h2>Gestion QCM</h2>
        </div>

        <h1>Bienvenue dans votre espace administrateur</h1>

        <p>
            Gérez facilement vos modules, créez vos évaluations
            et suivez les performances de vos participants
            depuis une seule plateforme.
        </p>

        <div class="features">

            <div class="feature">
                <span>📘</span>
                Gestion des modules
            </div>

            <div class="feature">
                <span>✏️</span>
                Création des questionnaires
            </div>

            <div class="feature">
                <span>📊</span>
                Suivi des résultats
            </div>

        </div>

    </section>

    <section class="formulaire">

        <h2>Connexion</h2>

        <p class="sous-titre">
            Connectez-vous pour accéder à votre tableau de bord.
        </p>

        <?php if ($message !== ""): ?>
            <div class="erreur">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="champ">
                <label for="email">Adresse email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="exemple@email.com"
                    required
                >
            </div>

            <div class="champ">
                <label for="mot_de_passe">Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    placeholder="Entrez votre mot de passe"
                    required
                >
            </div>

            <button type="submit">
                Se connecter →
            </button>

        </form>

        <div class="footer">
            © 2026 Gestion QCM — Tous droits réservés.
        </div>

    </section>

</div>

</body>
</html>
