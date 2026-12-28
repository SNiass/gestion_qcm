
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: connexion.php");
    exit;
}

$message = "";
$type_message = "";

// Récupérer les modules de l'administrateur
$stmt = $pdo->prepare(
    "SELECT * FROM modules WHERE administrateur_id = ? ORDER BY nom"
);
$stmt->execute([$_SESSION["admin_id"]]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ajouter une question
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter"])) {

    $module_id = (int) ($_POST["module_id"] ?? 0);
    $contenu = trim($_POST["contenu"] ?? "");
    $propositions = $_POST["propositions"] ?? [];
    $bonne_reponse = isset($_POST["bonne_reponse"])
        ? (int) $_POST["bonne_reponse"]
        : -1;

    $verif = $pdo->prepare(
        "SELECT id FROM modules
         WHERE id = ? AND administrateur_id = ?"
    );
    $verif->execute([$module_id, $_SESSION["admin_id"]]);

    if (!$verif->fetch()) {
        $message = "Module invalide.";
        $type_message = "erreur";

    } elseif ($contenu === "") {
        $message = "Veuillez saisir la question.";
        $type_message = "erreur";

    } elseif (
        !is_array($propositions) ||
        count($propositions) !== 4 ||
        count(array_filter($propositions, function ($p) {
            return is_string($p) && trim($p) !== "";
        })) !== 4
    ) {
        $message = "Vous devez saisir exactement 4 propositions.";
        $type_message = "erreur";

    } elseif ($bonne_reponse < 0 || $bonne_reponse > 3) {
        $message = "Veuillez choisir la bonne réponse.";
        $type_message = "erreur";

    } else {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM questions WHERE module_id = ?"
        );
        $stmt->execute([$module_id]);
        $nombre = (int) $stmt->fetchColumn();

        if ($nombre >= 10) {
            $message = "Ce module possède déjà 10 questions.";
            $type_message = "erreur";

        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO questions (module_id, contenu)
                     VALUES (?, ?)"
                );
                $stmt->execute([$module_id, $contenu]);

                $question_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    "INSERT INTO propositions
                     (question_id, contenu, est_correcte)
                     VALUES (?, ?, ?)"
                );

                foreach ($propositions as $index => $proposition) {
                    $stmt->execute([
                        $question_id,
                        trim($proposition),
                        ($index === $bonne_reponse) ? 1 : 0
                    ]);
                }

                $pdo->commit();

                $message = "Question et propositions ajoutées avec succès !";
                $type_message = "succes";

            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $message = "Une erreur est survenue lors de l'ajout.";
                $type_message = "erreur";
            }
        }
    }

    // Actualiser les modules après traitement
    $stmt = $pdo->prepare(
        "SELECT * FROM modules WHERE administrateur_id = ? ORDER BY nom"
    );
    $stmt->execute([$_SESSION["admin_id"]]);
    $modules = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Compter les questions par module
$compteur = [];
$stmt = $pdo->prepare(
    "SELECT module_id, COUNT(*) AS total
     FROM questions
     GROUP BY module_id"
);
$stmt->execute();

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
    $compteur[$ligne["module_id"]] = (int) $ligne["total"];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des questions | Gestion QCM</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f4f7fc;
            color: #24344d;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #142b52;
            padding: 28px 18px;
            color: white;
        }

        .logo {
            font-size: 21px;
            font-weight: 700;
            padding: 0 12px 35px;
        }

        .logo span {
            color: #65a4ff;
        }

        .menu-title {
            color: #91a5c5;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.3px;
            padding: 10px 13px;
        }

        .sidebar a {
            display: block;
            color: #d5dfef;
            text-decoration: none;
            padding: 13px 14px;
            border-radius: 9px;
            margin-bottom: 7px;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar .deconnexion {
            margin-top: 35px;
            color: #ffb8b8;
        }

        .main {
            margin-left: 250px;
            padding: 30px 38px;
        }

        .topbar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            margin-bottom: 30px;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .avatar {
            width: 43px;
            height: 43px;
            border-radius: 50%;
            background: #dce8ff;
            color: #1d4ed8;
            display: flex;
            justify-content: center;
            align-items: center;
            font-weight: bold;
        }

        .admin-info small {
            color: #7b8ba4;
        }

        .breadcrumb {
            color: #8391a8;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            font-size: 27px;
            color: #172e53;
            margin-bottom: 8px;
        }

        .heading p {
            color: #7c8ba3;
            font-size: 14px;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            padding: 28px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .05);
            max-width: 950px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .card-header h2 {
            font-size: 19px;
            color: #1b3154;
        }

        .badge {
            background: #eaf1ff;
            color: #2563eb;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .message {
            padding: 14px 17px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .message.succes {
            background: #e8f8ef;
            color: #16834a;
            border: 1px solid #bcebd0;
        }

        .message.erreur {
            background: #fff0f0;
            color: #c03939;
            border: 1px solid #ffd0d0;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #344663;
            margin-bottom: 9px;
        }

        input[type="text"],
        select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dce3ee;
            border-radius: 9px;
            outline: none;
            font-size: 14px;
            background: #fff;
            color: #293b56;
            transition: .2s;
        }

        input[type="text"]:focus,
        select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .10);
        }

        .section-title {
            color: #1d355b;
            font-size: 16px;
            margin: 28px 0 16px;
        }

        .proposition {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            gap: 18px;
            background: #f8faff;
            border: 1px solid #e7edf6;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 12px;
        }

        .proposition label {
            margin-bottom: 8px;
        }

        .proposition input[type="radio"] {
            accent-color: #2563eb;
            margin-right: 6px;
        }

        .bonne-reponse {
            font-size: 12px;
            color: #526782;
            white-space: nowrap;
            font-weight: 500;
        }

        .btn {
            display: inline-block;
            border: none;
            background: #2563eb;
            color: white;
            padding: 13px 22px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .btn:hover {
            background: #174fc4;
            transform: translateY(-1px);
        }

        .info {
            background: #f0f5ff;
            border-left: 4px solid #3b82f6;
            padding: 14px 17px;
            border-radius: 7px;
            color: #506582;
            font-size: 13px;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #77869d;
        }

        .empty a {
            display: inline-block;
            margin-top: 15px;
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
        }

        .footer-link {
            display: inline-block;
            margin-top: 25px;
            color: #2563eb;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        @media (max-width: 800px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
                padding: 22px 15px;
            }

            .sidebar a {
                display: inline-block;
                margin: 3px;
            }

            .sidebar .deconnexion {
                margin-top: 5px;
            }

            .content-card {
                padding: 20px 15px;
            }
        }

        @media (max-width: 550px) {
            .proposition {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .bonne-reponse {
                white-space: normal;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="logo">Gestion <span>QCM</span></div>

    <div class="menu-title">Menu principal</div>

    <a href="accueil.php">▦ &nbsp; Tableau de bord</a>
    <a href="modules.php">▤ &nbsp; Gestion des modules</a>
    <a href="questions.php" class="active">☷ &nbsp; Gestion des questions</a>
    <a href="resultats.php">▥ &nbsp; Résultats</a>

    <a href="deconnexion.php" class="deconnexion">↪ &nbsp; Déconnexion</a>
</aside>

<main class="main">

    <div class="topbar">
        <div class="admin-info">
            <div class="avatar">
                <?= strtoupper(substr($_SESSION["admin_nom"] ?? "A", 0, 1)) ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($_SESSION["admin_nom"] ?? "Administrateur") ?></strong><br>
                <small>Administrateur</small>
            </div>
        </div>
    </div>

    <div class="breadcrumb">
        Tableau de bord / Gestion des questions
    </div>

    <div class="heading">
        <h1>Gestion des questions</h1>
        <p>Ajoutez les questions et leurs propositions aux différents modules.</p>
    </div>

    <div class="content-card">

        <div class="card-header">
            <h2>Ajouter une nouvelle question</h2>
            <span class="badge">4 propositions par question</span>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (count($modules) > 0): ?>

            <div class="info">
                <strong>Consigne :</strong>
                Chaque question doit comporter exactement quatre propositions.
                Sélectionnez une seule bonne réponse.
                Chaque module peut contenir au maximum 10 questions.
            </div>

            <form method="POST">

                <div class="form-group">
                    <label for="module_id">Choisir un module</label>

                    <select name="module_id" id="module_id" required>
                        <option value="">-- Sélectionner un module --</option>

                        <?php foreach ($modules as $module): ?>
                            <option
                                value="<?= (int) $module["id"] ?>"
                                <?= (isset($module_id) && $module_id == $module["id"]) ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($module["nom"]) ?>
                                (<?= $compteur[$module["id"]] ?? 0 ?>/10 questions)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="contenu">Énoncé de la question</label>

                    <input
                        type="text"
                        id="contenu"
                        name="contenu"
                        placeholder="Saisir la question..."
                        value="<?= htmlspecialchars($contenu ?? "") ?>"
                        required
                    >
                </div>

                <h3 class="section-title">Les quatre propositions</h3>

                <?php
                $lettres = ["A", "B", "C", "D"];
                for ($i = 0; $i < 4; $i++):
                ?>

                    <div class="proposition">

                        <div>
                            <label for="prop<?= $i ?>">
                                Proposition <?= $lettres[$i] ?>
                            </label>

                            <input
                                type="text"
                                id="prop<?= $i ?>"
                                name="propositions[]"
                                placeholder="Saisir la proposition <?= $lettres[$i] ?>..."
                                value="<?= htmlspecialchars($propositions[$i] ?? "") ?>"
                                required
                            >
                        </div>

                        <label class="bonne-reponse">
                            <input
                                type="radio"
                                name="bonne_reponse"
                                value="<?= $i ?>"
                                <?= (isset($bonne_reponse) && $bonne_reponse === $i) ? "checked" : "" ?>
                                required
                            >
                            Bonne réponse
                        </label>

                    </div>

                <?php endfor; ?>

                <button type="submit" name="ajouter" class="btn">
                    + Ajouter la question
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                <h3>Aucun module disponible</h3>
                <p>Vous devez d'abord créer un module avant d'ajouter des questions.</p>
                <a href="modules.php">Créer un module →</a>
            </div>

        <?php endif; ?>

    </div>

    <a href="accueil.php" class="footer-link">
        ← Retour au tableau de bord
    </a>

</main>

</body>
</html>
