
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: connexion.php");
    exit;
}

$message = "";
$type_message = "";

// Ajouter un module
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter"])) {
    $nom = trim($_POST["nom"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($nom !== "") {
        $stmt = $pdo->prepare(
            "INSERT INTO modules (nom, description, administrateur_id)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $nom,
            $description,
            $_SESSION["admin_id"]
        ]);

        $message = "Module ajouté avec succès !";
        $type_message = "success";
    } else {
        $message = "Le nom du module est obligatoire.";
        $type_message = "error";
    }
}

// Supprimer un module
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["supprimer"])) {
    $id = (int) $_POST["supprimer"];

    $stmt = $pdo->prepare(
        "DELETE FROM modules WHERE id = ? AND administrateur_id = ?"
    );

    try {
        $stmt->execute([$id, $_SESSION["admin_id"]]);

        $message = $stmt->rowCount() > 0
            ? "Module supprimé avec succès."
            : "Impossible de supprimer ce module.";

        $type_message = $stmt->rowCount() > 0 ? "success" : "error";

    } catch (PDOException $e) {
        $message = "Impossible de supprimer ce module car il contient des questions ou des tentatives.";
        $type_message = "error";
    }
}

// Récupérer les modules
$stmt = $pdo->prepare(
    "SELECT * FROM modules
     WHERE administrateur_id = ?
     ORDER BY id DESC"
);
$stmt->execute([$_SESSION["admin_id"]]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Gestion des modules | Gestion QCM</title>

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

.sidebar {
    position: fixed;
    width: 255px;
    height: 100vh;
    background: #142b52;
    padding: 28px 18px;
    color: white;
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

.main {
    margin-left: 255px;
    padding: 30px 38px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 24px;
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

.breadcrumb {
    color: #8491a5;
    font-size: 13px;
    margin-bottom: 25px;
}

.breadcrumb span {
    color: #2563eb;
}

.intro {
    margin-bottom: 25px;
}

.intro h2 {
    color: #142b52;
    font-size: 21px;
    margin-bottom: 8px;
}

.intro p {
    color: #8491a5;
    font-size: 13px;
}

.content-grid {
    display: grid;
    grid-template-columns: 340px 1fr;
    gap: 22px;
    align-items: start;
}

.panel {
    background: white;
    border-radius: 15px;
    padding: 25px;
    border: 1px solid #edf0f5;
    box-shadow: 0 4px 15px rgba(0,0,0,.035);
}

.panel h3 {
    color: #142b52;
    font-size: 17px;
    margin-bottom: 8px;
}

.panel-description {
    font-size: 12px;
    color: #8491a5;
    margin-bottom: 25px;
    line-height: 1.6;
}

.champ {
    margin-bottom: 20px;
}

.champ label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 9px;
    color: #34445e;
}

.champ input,
.champ textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce3ed;
    border-radius: 8px;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    resize: vertical;
}

.champ input:focus,
.champ textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,.09);
}

.btn-ajouter {
    width: 100%;
    padding: 14px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.btn-ajouter:hover {
    background: #1d4ed8;
}

.message {
    padding: 14px 17px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 13px;
}

.success {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    gap: 10px;
}

.compteur {
    background: #dbeafe;
    color: #2563eb;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 480px;
}

th {
    background: #f5f7fb;
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .5px;
    text-align: left;
    padding: 15px 12px;
}

td {
    padding: 16px 12px;
    border-bottom: 1px solid #edf0f5;
    font-size: 12px;
    color: #475569;
}

td strong {
    color: #142b52;
    font-size: 13px;
}

.module-id {
    background: #eff6ff;
    color: #2563eb;
    padding: 6px 10px;
    border-radius: 7px;
    font-weight: 700;
}

.btn-supprimer {
    background: #fee2e2;
    color: #dc2626;
    border: none;
    padding: 9px 12px;
    border-radius: 7px;
    font-weight: 600;
    font-size: 11px;
    cursor: pointer;
}

.btn-supprimer:hover {
    background: #fecaca;
}

.vide {
    text-align: center;
    padding: 40px 15px;
    color: #8491a5;
    font-size: 13px;
}

.footer {
    margin-top: 40px;
    border-top: 1px solid #e5eaf1;
    padding: 20px;
    text-align: center;
    font-size: 12px;
    color: #9aa5b5;
}

@media(max-width: 1100px) {
    .content-grid {
        grid-template-columns: 1fr;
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

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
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

    <a href="accueil.php">
        <span>▦</span> Tableau de bord
    </a>

    <a href="modules.php" class="active">
        <span>📘</span> Gérer les modules
    </a>

    <a href="questions.php">
        <span>✏️</span> Ajouter des questions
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

        <h1>Gestion des modules</h1>

        <div class="admin">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION["admin_nom"], 0, 1)) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($_SESSION["admin_nom"]) ?></strong>
                <p style="font-size:11px;color:#8491a5;margin-top:3px;">
                    Administrateur
                </p>
            </div>
        </div>

    </div>

    <p class="breadcrumb">
        Tableau de bord / <span>Gestion des modules</span>
    </p>

    <section class="intro">
        <h2>Gérez vos modules de formation</h2>
        <p>Ajoutez de nouveaux modules et consultez les modules déjà enregistrés.</p>
    </section>

    <?php if ($message !== ""): ?>
        <div class="message <?= $type_message ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="content-grid">

        <section class="panel">

            <h3>＋ Ajouter un module</h3>

            <p class="panel-description">
                Remplissez les informations ci-dessous pour créer un nouveau module.
            </p>

            <form method="POST">

                <div class="champ">
                    <label>Nom du module</label>
                    <input
                        type="text"
                        name="nom"
                        placeholder="Exemple : PHP"
                        required
                    >
                </div>

                <div class="champ">
                    <label>Description</label>
                    <textarea
                        name="description"
                        rows="5"
                        placeholder="Décrivez le contenu du module..."
                    ></textarea>
                </div>

                <button type="submit" name="ajouter" class="btn-ajouter">
                    Ajouter le module →
                </button>

            </form>

        </section>

        <section class="panel">

            <div class="table-header">
                <div>
                    <h3>Liste des modules</h3>
                    <p class="panel-description" style="margin:7px 0 0;">
                        Retrouvez ici tous vos modules enregistrés.
                    </p>
                </div>

                <span class="compteur">
                    <?= count($modules) ?> module(s)
                </span>
            </div>

            <?php if (count($modules) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($modules as $module): ?>

                                <tr>

                                    <td>
                                        <span class="module-id">
                                            #<?= (int) $module["id"] ?>
                                        </span>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars($module["nom"]) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($module["description"] ?? "") ?>
                                    </td>

                                    <td>
                                        <form method="POST"
                                              onsubmit="return confirm('Voulez-vous vraiment supprimer ce module ?');">

                                            <button
                                                class="btn-supprimer"
                                                type="submit"
                                                name="supprimer"
                                                value="<?= (int) $module["id"] ?>"
                                            >
                                                Supprimer
                                            </button>

                                        </form>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="vide">
                    <div style="font-size:35px;margin-bottom:12px;">📚</div>
                    <strong>Aucun module disponible</strong>
                    <p style="margin-top:8px;">
                        Ajoutez votre premier module avec le formulaire.
                    </p>
                </div>

            <?php endif; ?>

        </section>

    </div>

    <footer class="footer">
        © 2026 Gestion QCM — Plateforme de gestion des évaluations
    </footer>

</main>

</body>
</html>
