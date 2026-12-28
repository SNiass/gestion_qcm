
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: connexion.php");
    exit;
}

// Récupérer tous les résultats de l'administrateur
$sql = "
    SELECT
        t.id,
        p.nom,
        p.prenom,
        p.email,
        m.nom AS module,
        t.note,
        t.date_passation
    FROM tentatives t
    INNER JOIN participants p ON t.participant_id = p.id
    INNER JOIN modules m ON t.module_id = m.id
    INNER JOIN administrateurs a ON m.administrateur_id = a.id
    WHERE a.id = ?
    ORDER BY t.date_passation DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$_SESSION["admin_id"]]);
$resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul des statistiques
$nombre_resultats = count($resultats);
$nombre_reussites = 0;
$nombre_echecs = 0;
$total_notes = 0;

foreach ($resultats as $resultat) {
    $note = (float) $resultat["note"];

    $total_notes += $note;

    if ($note >= 10) {
        $nombre_reussites++;
    } else {
        $nombre_echecs++;
    }
}

$moyenne = $nombre_resultats > 0
    ? $total_notes / $nombre_resultats
    : 0;

$pourcentage_reussite = $nombre_resultats > 0
    ? ($nombre_reussites / $nombre_resultats) * 100
    : 0;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Résultats | Gestion QCM</title>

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

        /* MENU LATERAL */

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

        /* CONTENU PRINCIPAL */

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
            margin-bottom: 28px;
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

        /* STATISTIQUES */

        .statistiques {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 28px;
        }

        .carte {
            background: white;
            padding: 23px;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .05);
            border: 1px solid #edf1f7;
        }

        .carte-haut {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .icone {
            width: 43px;
            height: 43px;
            display: flex;
            justify-content: center;
            align-items: center;
            border-radius: 11px;
            font-size: 21px;
        }

        .icone.bleu {
            background: #eaf1ff;
            color: #2563eb;
        }

        .icone.vert {
            background: #e7f8ef;
            color: #16a05d;
        }

        .icone.violet {
            background: #f1eaff;
            color: #8052d6;
        }

        .carte h3 {
            font-size: 13px;
            color: #77869d;
            font-weight: 500;
        }

        .carte .valeur {
            font-size: 28px;
            font-weight: 700;
            color: #172e53;
        }

        .carte .detail {
            font-size: 12px;
            color: #8a98ad;
            margin-top: 7px;
        }

        /* TABLEAU */

        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .05);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 15px;
        }

        .table-header h2 {
            font-size: 19px;
            color: #1b3154;
        }

        .nombre-badge {
            background: #eaf1ff;
            color: #2563eb;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
        }

        th {
            background: #f5f8fd;
            color: #61738e;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 16px 13px;
            text-align: left;
            border-bottom: 1px solid #e8edf5;
        }

        td {
            padding: 17px 13px;
            border-bottom: 1px solid #edf1f6;
            font-size: 13px;
            color: #52637d;
        }

        tbody tr:hover {
            background: #f9fbff;
        }

        .numero {
            color: #8a98ad;
            font-weight: 600;
        }

        .participant {
            color: #243b60;
            font-weight: 600;
        }

        .email {
            color: #7b8ba4;
        }

        .module {
            background: #f0f5ff;
            color: #2563eb;
            padding: 6px 10px;
            border-radius: 6px;
            font-weight: 600;
            display: inline-block;
        }

        .note {
            font-weight: 700;
            color: #172e53;
        }

        .reussi {
            background: #e7f8ef;
            color: #16834a;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .echoue {
            background: #fff0f0;
            color: #cf3d3d;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }

        .date {
            color: #78879d;
            white-space: nowrap;
        }

        /* AUCUN RESULTAT */

        .vide {
            text-align: center;
            padding: 55px 20px;
            background: #f8faff;
            border-radius: 10px;
        }

        .vide .vide-icone {
            font-size: 38px;
            margin-bottom: 15px;
        }

        .vide h3 {
            color: #243b60;
            margin-bottom: 8px;
        }

        .vide p {
            color: #8391a8;
            font-size: 14px;
            line-height: 1.6;
        }

        /* TAUX DE REUSSITE */

        .progression {
            margin-top: 25px;
            background: white;
            border-radius: 14px;
            padding: 22px 25px;
            box-shadow: 0 5px 20px rgba(28, 54, 92, .05);
        }

        .progression-haut {
            display: flex;
            justify-content: space-between;
            margin-bottom: 13px;
            font-size: 14px;
        }

        .progression-haut strong {
            color: #1b3154;
        }

        .progression-haut span {
            color: #16a05d;
            font-weight: 700;
        }

        .barre {
            height: 9px;
            background: #edf1f7;
            border-radius: 20px;
            overflow: hidden;
        }

        .barre-remplie {
            height: 100%;
            background: #16a05d;
            border-radius: 20px;
        }

        .footer-link {
            display: inline-block;
            margin-top: 25px;
            color: #2563eb;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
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
        }

        @media (max-width: 550px) {
            .statistiques {
                grid-template-columns: 1fr;
            }

            .table-card {
                padding: 18px 12px;
            }

            .heading h1 {
                font-size: 23px;
            }

            .table-header {
                align-items: flex-start;
                flex-direction: column;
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
    <a href="questions.php">☷ &nbsp; Gestion des questions</a>
    <a href="resultats.php" class="active">▥ &nbsp; Résultats</a>

    <a href="deconnexion.php" class="deconnexion">↪ &nbsp; Déconnexion</a>

</aside>

<main class="main">

    <div class="topbar">
        <div class="admin-info">

            <div class="avatar">
                <?= strtoupper(substr($_SESSION["admin_nom"] ?? "A", 0, 1)) ?>
            </div>

            <div>
                <strong><?= htmlspecialchars($_SESSION["admin_nom"] ?? "Administrateur") ?></strong>
                <br>
                <small>Administrateur</small>
            </div>

        </div>
    </div>

    <div class="breadcrumb">
        Tableau de bord / Résultats
    </div>

    <div class="heading">
        <h1>Résultats des QCM</h1>
        <p>Consultez les performances et les notes obtenues par les participants.</p>
    </div>

    <!-- STATISTIQUES -->

    <div class="statistiques">

        <div class="carte">
            <div class="carte-haut">
                <h3>Nombre de tentatives</h3>
                <div class="icone bleu">▤</div>
            </div>

            <div class="valeur"><?= $nombre_resultats ?></div>
            <div class="detail">Total des QCM passés</div>
        </div>

        <div class="carte">
            <div class="carte-haut">
                <h3>Réussites</h3>
                <div class="icone vert">✓</div>
            </div>

            <div class="valeur"><?= $nombre_reussites ?></div>
            <div class="detail">
                <?= $nombre_echecs ?> échec(s) enregistré(s)
            </div>
        </div>

        <div class="carte">
            <div class="carte-haut">
                <h3>Moyenne générale</h3>
                <div class="icone violet">◷</div>
            </div>

            <div class="valeur">
                <?= number_format($moyenne, 2, ',', ' ') ?><span style="font-size:15px;">/20</span>
            </div>

            <div class="detail">Moyenne de toutes les notes</div>
        </div>

    </div>

    <!-- TAUX DE REUSSITE -->

    <div class="progression">

        <div class="progression-haut">
            <strong>Taux de réussite</strong>

            <span>
                <?= number_format($pourcentage_reussite, 1, ',', ' ') ?> %
            </span>
        </div>

        <div class="barre">
            <div
                class="barre-remplie"
                style="width: <?= $pourcentage_reussite ?>%;"
            ></div>
        </div>

    </div>

    <!-- LISTE DES RESULTATS -->

    <div class="table-card" style="margin-top: 28px;">

        <div class="table-header">
            <h2>Liste des résultats des participants</h2>

            <span class="nombre-badge">
                <?= $nombre_resultats ?> résultat(s)
            </span>
        </div>

        <?php if ($nombre_resultats > 0): ?>

            <div class="table-responsive">

                <table>

                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Participant</th>
                            <th>Email</th>
                            <th>Module</th>
                            <th>Note</th>
                            <th>Résultat</th>
                            <th>Date de passage</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($resultats as $index => $resultat): ?>

                            <tr>

                                <td class="numero">
                                    <?= $index + 1 ?>
                                </td>

                                <td class="participant">
                                    <?= htmlspecialchars(
                                        $resultat["prenom"] . " " . $resultat["nom"]
                                    ) ?>
                                </td>

                                <td class="email">
                                    <?= htmlspecialchars($resultat["email"]) ?>
                                </td>

                                <td>
                                    <span class="module">
                                        <?= htmlspecialchars($resultat["module"]) ?>
                                    </span>
                                </td>

                                <td class="note">
                                    <?= number_format(
                                        (float) $resultat["note"],
                                        2,
                                        ',',
                                        ' '
                                    ) ?>/20
                                </td>

                                <td>
                                    <?php if ((float) $resultat["note"] >= 10): ?>

                                        <span class="reussi">Admis</span>

                                    <?php else: ?>

                                        <span class="echoue">Échoué</span>

                                    <?php endif; ?>
                                </td>

                                <td class="date">
                                    <?= htmlspecialchars($resultat["date_passation"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="vide">

                <div class="vide-icone">📊</div>

                <h3>Aucun résultat disponible</h3>

                <p>
                    Les résultats apparaîtront ici après le passage
                    des QCM par les participants.
                </p>

            </div>

        <?php endif; ?>

    </div>

    <a href="accueil.php" class="footer-link">
        ← Retour au tableau de bord
    </a>

</main>

</body>
</html>
