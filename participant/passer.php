
<?php
session_start();

if (!isset($_SESSION["participant_id"])) {
    header("Location: ../connexion.php");
    exit;
}

require_once "../config/database.php";

$id_recu = $_GET["module_id"] ?? $_GET["id"] ?? null;

if ($id_recu === null || !ctype_digit((string)$id_recu)) {
    die("Module invalide.");
}

$module_id = (int) $id_recu;
$participant_id = (int) $_SESSION["participant_id"];
$nom = $_SESSION["participant_nom"] ?? "Participant";

// Vérifier si le participant a déjà passé ce module
$stmt = $pdo->prepare("
    SELECT id FROM tentatives
    WHERE participant_id = ? AND module_id = ?
");
$stmt->execute([$participant_id, $module_id]);

if ($stmt->fetch()) {
    die("Vous avez déjà passé ce QCM.");
}

// Récupérer le module
$stmt = $pdo->prepare("SELECT * FROM modules WHERE id = ?");
$stmt->execute([$module_id]);
$module = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$module) {
    die("Module introuvable.");
}

// Récupérer les questions
$stmt = $pdo->prepare("
    SELECT * FROM questions
    WHERE module_id = ?
    ORDER BY id ASC
");
$stmt->execute([$module_id]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($questions) !== 10) {
    die("Ce module doit contenir exactement 10 questions avant de commencer le QCM.");
}

// Récupérer les propositions
$propositions = [];

$stmtProp = $pdo->prepare("
    SELECT id, contenu
    FROM propositions
    WHERE question_id = ?
    ORDER BY id ASC
");

foreach ($questions as $question) {
    $stmtProp->execute([$question["id"]]);

    $propositions[$question["id"]] =
        $stmtProp->fetchAll(PDO::FETCH_ASSOC);

    if (count($propositions[$question["id"]]) !== 4) {
        die("Chaque question doit contenir exactement 4 propositions.");
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Passer le QCM | Gestion QCM</title>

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
            top: 0;
            left: 0;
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
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2563eb;
            color: white;
        }

        .sidebar .logout-link {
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

        .participant-info {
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

        .participant-info small {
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
            text-transform: capitalize;
        }

        .heading p {
            color: #7c8ba3;
            font-size: 14px;
        }

        .info-card {
            background: linear-gradient(120deg, #173b70, #2563eb);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .info-card h2 {
            font-size: 20px;
            margin-bottom: 12px;
        }

        .info-details {
            display: flex;
            flex-wrap: wrap;
            gap: 25px;
            color: #e0eaff;
            font-size: 13px;
        }

        .progress-card {
            background: white;
            padding: 20px 23px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .04);
        }

        .progress-top {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 13px;
        }

        .progress-top strong {
            color: #1b3154;
        }

        .progress-top span {
            color: #2563eb;
            font-weight: 700;
        }

        .progress-bar {
            height: 8px;
            background: #edf1f7;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            width: 100%;
            background: #2563eb;
            border-radius: 20px;
        }

        .question {
            background: white;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 13px;
            border: 1px solid #e9eef6;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .04);
        }

        .question-header {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 18px;
        }

        .question-number {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            background: #eaf1ff;
            color: #2563eb;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 10px;
            font-weight: 700;
        }

        .question-header h3 {
            font-size: 16px;
            color: #1b3154;
            line-height: 1.5;
        }

        .reponses {
            display: grid;
            gap: 11px;
        }

        .reponse {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 15px;
            border: 1px solid #e5eaf2;
            border-radius: 9px;
            cursor: pointer;
            transition: .2s;
            font-size: 14px;
            color: #52637d;
        }

        .reponse:hover {
            background: #f4f7ff;
            border-color: #9bbaff;
        }

        .reponse:has(input:checked) {
            background: #edf4ff;
            border-color: #2563eb;
            color: #174fc4;
        }

        .reponse input {
            accent-color: #2563eb;
            width: 17px;
            height: 17px;
            flex-shrink: 0;
        }

        .submit-zone {
            background: white;
            padding: 23px;
            border-radius: 13px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .04);
            margin-top: 25px;
            text-align: center;
        }

        .submit-zone p {
            color: #7c8ba3;
            font-size: 13px;
            margin-bottom: 18px;
            line-height: 1.6;
        }

        .btn-submit {
            background: #2563eb;
            color: white;
            border: none;
            padding: 14px 25px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .btn-submit:hover {
            background: #174fc4;
            transform: translateY(-2px);
        }

        .footer {
            text-align: center;
            color: #9aa7b9;
            font-size: 12px;
            margin-top: 30px;
        }

        @media (max-width: 800px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .sidebar a {
                display: inline-block;
                margin: 3px;
            }

            .sidebar .logout-link {
                margin-top: 5px;
            }

            .main {
                margin-left: 0;
                padding: 22px 15px;
            }
        }

        @media (max-width: 550px) {
            .heading h1 {
                font-size: 23px;
            }

            .question {
                padding: 18px 14px;
            }

            .info-details {
                gap: 12px;
                flex-direction: column;
            }

            .question-header h3 {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">Gestion <span>QCM</span></div>

    <div class="menu-title">Espace participant</div>

    <a href="accueil.php">▦ &nbsp; Tableau de bord</a>

    <a href="passer.php?module_id=<?= $module_id ?>" class="active">
        ☷ &nbsp; Passer le QCM
    </a>

    <a href="deconnexion.php" class="logout-link">
        ↪ &nbsp; Déconnexion
    </a>

</aside>

<main class="main">

    <div class="topbar">

        <div class="participant-info">

            <div class="avatar">
                <?= strtoupper(substr($nom, 0, 1)) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($nom) ?></strong>
                <br>
                <small>Participant</small>
            </div>

        </div>

    </div>

    <div class="breadcrumb">
        Espace participant / Mes modules / Passage du QCM
    </div>

    <div class="heading">

        <h1><?= htmlspecialchars($module["nom"]) ?></h1>

        <p>Répondez attentivement aux dix questions de cette évaluation.</p>

    </div>

    <section class="info-card">

        <h2>Informations sur le QCM</h2>

        <div class="info-details">
            <span>☷ &nbsp; 10 questions</span>
            <span>★ &nbsp; 2 points par bonne réponse</span>
            <span>✓ &nbsp; Note sur 20</span>
        </div>

    </section>

    <div class="progress-card">

        <div class="progress-top">
            <strong>Votre évaluation</strong>
            <span>10 questions sur 10</span>
        </div>

        <div class="progress-bar">
            <div class="progress-fill"></div>
        </div>

    </div>

    <form method="POST" action="corriger.php">

        <input
            type="hidden"
            name="module_id"
            value="<?= $module_id ?>"
        >

        <?php foreach ($questions as $index => $question): ?>

            <div class="question">

                <div class="question-header">

                    <div class="question-number">
                        <?= $index + 1 ?>
                    </div>

                    <h3>
                        <?= htmlspecialchars($question["contenu"]) ?>
                    </h3>

                </div>

                <div class="reponses">

                    <?php foreach ($propositions[$question["id"]] as $proposition): ?>

                        <label class="reponse">

                            <input
                                type="radio"
                                name="reponses[<?= (int) $question["id"] ?>]"
                                value="<?= (int) $proposition["id"] ?>"
                                required
                            >

                            <?= htmlspecialchars($proposition["contenu"]) ?>

                        </label>

                    <?php endforeach; ?>

                </div>

            </div>

        <?php endforeach; ?>

        <div class="submit-zone">

            <p>
                Vérifiez vos réponses avant de soumettre votre évaluation.
                Attention : vous ne pourrez pas repasser ce QCM après validation.
            </p>

            <button type="submit" class="btn-submit">
                Soumettre mes réponses →
            </button>

        </div>

    </form>

    <div class="footer">
        Gestion QCM - Espace participant
    </div>

</main>

</body>
</html>
