
<?php
session_start();

if (!isset($_SESSION["participant_id"])) {
    header("Location: ../connexion.php");
    exit;
}

require_once "../config/database.php";

$participant_id = (int) $_SESSION["participant_id"];
$nom = $_SESSION["participant_nom"];

// Récupérer les modules et le nombre de questions
$stmt = $pdo->query("
    SELECT m.*,
           (SELECT COUNT(*)
            FROM questions q
            WHERE q.module_id = m.id) AS nombre_questions
    FROM modules m
    ORDER BY m.id DESC
");

$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les modules déjà passés
$stmt = $pdo->prepare("
    SELECT module_id
    FROM tentatives
    WHERE participant_id = ?
");
$stmt->execute([$participant_id]);

$modules_passes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculer les statistiques
$total_modules = count($modules);
$modules_disponibles = 0;
$modules_termines = count($modules_passes);

foreach ($modules as $module) {
    if (
        (int) $module["nombre_questions"] === 10 &&
        !in_array($module["id"], $modules_passes)
    ) {
        $modules_disponibles++;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Espace participant | Gestion QCM</title>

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
            transition: .2s;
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
            font-size: 17px;
        }

        .participant-info small {
            color: #7b8ba4;
        }

        .breadcrumb {
            color: #8391a8;
            font-size: 13px;
            margin-bottom: 12px;
        }

        .welcome {
            background: linear-gradient(120deg, #173b70, #2563eb);
            color: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 28px;
            position: relative;
            overflow: hidden;
        }

        .welcome h1 {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #dce8ff;
            font-size: 14px;
            line-height: 1.6;
        }

        .welcome .welcome-icon {
            position: absolute;
            right: 35px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 75px;
            opacity: .2;
        }

        .heading {
            margin-bottom: 22px;
        }

        .heading h2 {
            color: #172e53;
            font-size: 21px;
            margin-bottom: 7px;
        }

        .heading p {
            color: #7c8ba3;
            font-size: 14px;
        }

        .statistiques {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 21px;
            border-radius: 13px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .05);
            border: 1px solid #edf1f7;
        }

        .stat-card .stat-label {
            font-size: 13px;
            color: #77869d;
            margin-bottom: 12px;
        }

        .stat-card .stat-value {
            font-size: 27px;
            font-weight: 700;
            color: #172e53;
        }

        .stat-card .stat-icon {
            float: right;
            font-size: 23px;
            color: #2563eb;
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .module {
            background: white;
            padding: 23px;
            border-radius: 14px;
            border: 1px solid #e9eef6;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .04);
            transition: .2s;
        }

        .module:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 25px rgba(28, 54, 92, .09);
        }

        .module-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 17px;
        }

        .module-icon {
            width: 45px;
            height: 45px;
            background: #eaf1ff;
            color: #2563eb;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .module h3 {
            color: #1b3154;
            font-size: 18px;
            text-transform: capitalize;
            margin-bottom: 9px;
        }

        .module-description {
            color: #8391a8;
            font-size: 13px;
            line-height: 1.6;
            min-height: 40px;
            margin-bottom: 17px;
        }

        .question-info {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #78879d;
            margin-bottom: 9px;
        }

        .progress-bar {
            height: 7px;
            background: #edf1f7;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 18px;
        }

        .progress-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 20px;
        }

        .commencer {
            display: inline-block;
            background: #2563eb;
            color: white;
            padding: 11px 17px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .commencer:hover {
            background: #174fc4;
        }

        .termine {
            display: inline-block;
            background: #e7f8ef;
            color: #16834a;
            padding: 10px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
        }

        .attente {
            display: inline-block;
            background: #fff5df;
            color: #a36b12;
            padding: 10px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 600;
        }

        .vide {
            background: white;
            border-radius: 14px;
            padding: 50px 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .04);
        }

        .vide .icone {
            font-size: 40px;
            margin-bottom: 15px;
        }

        .vide h3 {
            color: #243b60;
            margin-bottom: 9px;
        }

        .vide p {
            color: #8391a8;
            font-size: 14px;
        }

        .footer {
            text-align: center;
            color: #9aa7b9;
            font-size: 12px;
            margin-top: 35px;
        }

        @media (max-width: 1000px) {
            .modules-grid {
                grid-template-columns: 1fr;
            }

            .statistiques {
                grid-template-columns: repeat(2, 1fr);
            }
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
            .statistiques {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 24px 20px;
            }

            .welcome h1 {
                font-size: 22px;
            }

            .welcome .welcome-icon {
                display: none;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="logo">Gestion <span>QCM</span></div>

    <div class="menu-title">Espace participant</div>

    <a href="accueil.php" class="active">▦ &nbsp; Tableau de bord</a>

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
        Espace participant / Tableau de bord
    </div>

    <!-- BIENVENUE -->

    <section class="welcome">

        <h1>Bienvenue <?= htmlspecialchars($nom) ?> !</h1>

        <p>
            Retrouvez vos modules de formation et passez vos évaluations
            directement depuis votre espace participant.
        </p>

        <div class="welcome-icon">🎓</div>

    </section>

    <!-- STATISTIQUES -->

    <div class="statistiques">

        <div class="stat-card">
            <div class="stat-icon">▤</div>
            <div class="stat-label">Modules disponibles</div>
            <div class="stat-value"><?= $total_modules ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">✓</div>
            <div class="stat-label">QCM accessibles</div>
            <div class="stat-value"><?= $modules_disponibles ?></div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">★</div>
            <div class="stat-label">QCM déjà passés</div>
            <div class="stat-value"><?= $modules_termines ?></div>
        </div>

    </div>

    <!-- MODULES -->

    <div class="heading">

        <h2>Mes modules</h2>

        <p>
            Sélectionnez un module pour commencer votre évaluation.
        </p>

    </div>

    <?php if (count($modules) > 0): ?>

        <div class="modules-grid">

            <?php foreach ($modules as $module): ?>

                <div class="module">

                    <div class="module-top">
                        <div class="module-icon">📘</div>
                    </div>

                    <h3>
                        <?= htmlspecialchars($module["nom"]) ?>
                    </h3>

                    <p class="module-description">
                        <?= htmlspecialchars($module["description"] ?? "") ?>
                    </p>

                    <div class="question-info">
                        <span>Progression du QCM</span>

                        <strong>
                            <?= (int) $module["nombre_questions"] ?>/10
                        </strong>
                    </div>

                    <div class="progress-bar">
                        <div
                            class="progress-fill"
                            style="width: <?= min(100, (int) $module["nombre_questions"] * 10) ?>%;"
                        ></div>
                    </div>

                    <?php if (in_array($module["id"], $modules_passes)): ?>

                        <span class="termine">
                            ✓ QCM déjà passé
                        </span>

                    <?php elseif ((int) $module["nombre_questions"] === 10): ?>

                        <a
                            class="commencer"
                            href="passer.php?module_id=<?= (int) $module["id"] ?>"
                        >
                            Commencer le QCM →
                        </a>

                    <?php else: ?>

                        <span class="attente">
                            En attente de 10 questions
                        </span>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="vide">

            <div class="icone">📚</div>

            <h3>Aucun module disponible</h3>

            <p>
                Aucun module n'a encore été ajouté.
                Revenez plus tard pour consulter les nouveaux QCM.
            </p>

        </div>

    <?php endif; ?>

    <div class="footer">
        Gestion QCM - Espace participant
    </div>

</main>

</body>
</html>
