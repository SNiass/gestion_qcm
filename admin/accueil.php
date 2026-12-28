
<?php
session_start();
require_once "../config/database.php";

// Vérifier si l'administrateur est connecté
if (!isset($_SESSION["admin_id"])) {
    header("Location: connexion.php");
    exit;
}

// Récupérer les statistiques
$nombre_modules = $pdo->query("SELECT COUNT(*) FROM modules")->fetchColumn();
$nombre_questions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$nombre_participants = $pdo->query("SELECT COUNT(*) FROM participants")->fetchColumn();
$nombre_tentatives = $pdo->query("SELECT COUNT(*) FROM tentatives")->fetchColumn();

$admin_nom = $_SESSION["admin_nom"] ?? "Administrateur";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tableau de bord | Gestion QCM</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    background: #f5f7fb;
    color: #26334d;
}

/* BARRE LATERALE */
.sidebar {
    position: fixed;
    width: 255px;
    height: 100vh;
    background: #142b52;
    padding: 28px 18px;
    color: white;
    overflow-y: auto;
}

.logo {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 10px;
    margin-bottom: 45px;
}

.logo-icon {
    background: #2563eb;
    padding: 11px;
    border-radius: 10px;
    font-size: 20px;
}

.logo h2 {
    font-size: 19px;
}

.logo span {
    color: #8fb4ff;
}

.menu-title {
    font-size: 11px;
    color: #91a4c4;
    text-transform: uppercase;
    margin: 25px 12px 12px;
    letter-spacing: 1px;
}

.sidebar a {
    display: flex;
    align-items: center;
    gap: 13px;
    color: #cbd5e1;
    padding: 14px 13px;
    margin-bottom: 7px;
    text-decoration: none;
    border-radius: 9px;
    font-size: 14px;
    transition: .2s;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2563eb;
    color: white;
}

.sidebar .logout {
    position: absolute;
    bottom: 25px;
    left: 18px;
    right: 18px;
    background: #263e63;
}

/* CONTENU */
.main {
    margin-left: 255px;
    padding: 30px 38px;
}

/* ENTETE */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
}

.topbar h2 {
    font-size: 23px;
    color: #142b52;
}

.admin {
    display: flex;
    align-items: center;
    gap: 12px;
    background: white;
    padding: 9px 16px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.04);
}

.avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #dbeafe;
    color: #2563eb;
    display: flex;
    justify-content: center;
    align-items: center;
    font-weight: 800;
}

/* BIENVENUE */
.welcome {
    background: linear-gradient(120deg, #1d4ed8, #2563eb, #4385f5);
    color: white;
    padding: 35px;
    border-radius: 18px;
    margin-bottom: 30px;
    box-shadow: 0 8px 25px rgba(37,99,235,.18);
}

.welcome h1 {
    font-size: 27px;
    margin-bottom: 12px;
}

.welcome p {
    color: #e2eaff;
    font-size: 14px;
    line-height: 1.7;
}

/* STATISTIQUES */
.section-title {
    margin-bottom: 20px;
    font-size: 19px;
    color: #142b52;
}

.cartes {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.carte {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,.035);
    border: 1px solid #edf0f5;
    transition: .2s;
}

.carte:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0,0,0,.07);
}

.carte-icon {
    width: 45px;
    height: 45px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 12px;
    font-size: 21px;
    margin-bottom: 18px;
}

.bleu { background: #dbeafe; color: #2563eb; }
.violet { background: #ede9fe; color: #7c3aed; }
.vert { background: #dcfce7; color: #16a34a; }
.orange { background: #ffedd5; color: #ea580c; }

.carte p {
    color: #718096;
    font-size: 13px;
    margin-bottom: 10px;
}

.carte h2 {
    color: #142b52;
    font-size: 30px;
}

/* ACTIONS */
.actions {
    margin-top: 38px;
}

.actions-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.action {
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 14px;
    padding: 23px;
    text-decoration: none;
    color: #26334d;
    transition: .2s;
}

.action:hover {
    border-color: #2563eb;
    transform: translateY(-3px);
}

.action .action-icon {
    font-size: 25px;
    margin-bottom: 15px;
}

.action h3 {
    font-size: 15px;
    margin-bottom: 8px;
}

.action p {
    font-size: 12px;
    color: #8491a5;
    line-height: 1.6;
}

.footer {
    margin-top: 45px;
    padding: 20px 0;
    border-top: 1px solid #e5eaf1;
    color: #8b98aa;
    font-size: 12px;
    text-align: center;
}

/* RESPONSIVE */
@media(max-width: 1100px) {
    .cartes {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 750px) {
    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .sidebar .logout {
        position: static;
        margin-top: 20px;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

    .cartes,
    .actions-grid {
        grid-template-columns: 1fr;
    }

    .topbar {
        align-items: flex-start;
        gap: 15px;
        flex-direction: column;
    }

    .welcome h1 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">
        <div class="logo-icon">📚</div>
        <h2>Gestion <span>QCM</span></h2>
    </div>

    <p class="menu-title">Menu principal</p>

    <a href="accueil.php" class="active">
        <span>▦</span> Tableau de bord
    </a>

    <a href="modules.php">
        <span>📘</span> Gérer les modules
    </a>

    <a href="questions.php">
        <span>✏️</span> Ajouter des questions
    </a>

    <a href="importer_questions.php">
        <span>📥</span> Importer les questions
    </a>

    <a href="resultats.php">
        <span>📊</span> Consulter les résultats
    </a>

    <p class="menu-title">Compte</p>

    <a href="deconnexion.php" class="logout">
        <span>↪</span> Déconnexion
    </a>

</aside>

<main class="main">

    <div class="topbar">
        <h2>Tableau de bord</h2>

        <div class="admin">
            <div class="avatar">
                <?= strtoupper(substr($admin_nom, 0, 1)) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($admin_nom) ?></strong>
                <p style="font-size:11px;color:#8491a5;margin-top:3px;">
                    Administrateur
                </p>
            </div>
        </div>
    </div>

    <section class="welcome">
        <h1>Bienvenue <?= htmlspecialchars($admin_nom) ?> ! 👋</h1>
        <p>
            Heureux de vous retrouver dans votre espace administrateur.
            Gérez vos modules, vos questions et suivez les résultats
            des participants depuis votre tableau de bord.
        </p>
    </section>

    <h2 class="section-title">Vue générale</h2>

    <section class="cartes">

        <div class="carte">
            <div class="carte-icon bleu">📚</div>
            <p>Total des modules</p>
            <h2><?= $nombre_modules ?></h2>
        </div>

        <div class="carte">
            <div class="carte-icon violet">❓</div>
            <p>Total des questions</p>
            <h2><?= $nombre_questions ?></h2>
        </div>

        <div class="carte">
            <div class="carte-icon vert">👥</div>
            <p>Participants inscrits</p>
            <h2><?= $nombre_participants ?></h2>
        </div>

        <div class="carte">
            <div class="carte-icon orange">📝</div>
            <p>QCM effectués</p>
            <h2><?= $nombre_tentatives ?></h2>
        </div>

    </section>

    <section class="actions">

        <h2 class="section-title">Actions rapides</h2>

        <div class="actions-grid">

            <a href="modules.php" class="action">
                <div class="action-icon">📘</div>
                <h3>Gérer les modules</h3>
                <p>Créer, consulter et gérer les modules de formation.</p>
            </a>

            <a href="questions.php" class="action">
                <div class="action-icon">✏️</div>
                <h3>Ajouter des questions</h3>
                <p>Créer des questions et leurs quatre propositions.</p>
            </a>

            <a href="importer_questions.php" class="action">
                <div class="action-icon">📥</div>
                <h3>Importer les questions</h3>
                <p>Importer les questions et leurs quatre propositions pour un module choisi.</p>
            </a>

            <a href="resultats.php" class="action">
                <div class="action-icon">📊</div>
                <h3>Consulter les résultats</h3>
                <p>Suivre les notes et les performances des participants.</p>
            </a>

        </div>

    </section>

    <footer class="footer">
        © 2026 Gestion QCM — Plateforme de gestion des évaluations
    </footer>

</main>

</body>
</html>
