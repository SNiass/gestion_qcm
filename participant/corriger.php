```php
<?php
session_start();
require_once "../config/database.php";

// Vérifier la connexion du participant
if (!isset($_SESSION["participant_id"])) {
    header("Location: ../connexion.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: accueil.php");
    exit;
}

$participant_id = (int) $_SESSION["participant_id"];
$module_id = (int) ($_POST["module_id"] ?? 0);
$reponses = $_POST["reponses"] ?? [];

if ($module_id <= 0 || !is_array($reponses) || count($reponses) !== 10) {
    die("Réponses invalides. Vous devez répondre aux 10 questions.");
}

try {
    // Vérifier que le module existe
    $stmt = $pdo->prepare(
        "SELECT id, nom FROM modules WHERE id = ?"
    );
    $stmt->execute([$module_id]);
    $module = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$module) {
        die("Module introuvable.");
    }

    // Vérifier que le participant n'a pas déjà passé ce QCM
    $stmt = $pdo->prepare(
        "SELECT id FROM tentatives
         WHERE participant_id = ? AND module_id = ?"
    );
    $stmt->execute([$participant_id, $module_id]);

    if ($stmt->fetch()) {
        die("Vous avez déjà passé le QCM de ce module.");
    }

    // Récupérer les 10 questions et leurs bonnes réponses
    $stmt = $pdo->prepare(
        "SELECT q.id AS question_id,
                p.id AS proposition_id
         FROM questions q
         INNER JOIN propositions p ON p.question_id = q.id
         WHERE q.module_id = ?
         AND p.est_correcte = 1"
    );
    $stmt->execute([$module_id]);
    $bonnes_reponses = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    if (count($bonnes_reponses) !== 10) {
        die("Ce QCM doit contenir exactement 10 questions avec une bonne réponse chacune.");
    }

    // Vérifier que toutes les réponses correspondent aux questions
    $note = 0;

    foreach ($bonnes_reponses as $question_id => $bonne_proposition) {
        if (!isset($reponses[$question_id])) {
            die("Une réponse est manquante.");
        }

        $proposition_choisie = (int) $reponses[$question_id];

        $verif = $pdo->prepare(
            "SELECT id FROM propositions
             WHERE id = ? AND question_id = ?"
        );
        $verif->execute([$proposition_choisie, $question_id]);

        if (!$verif->fetch()) {
            die("Une proposition sélectionnée est invalide.");
        }

        if ($proposition_choisie === (int) $bonne_proposition) {
            $note += 2;
        }
    }

    // Enregistrer la tentative et les réponses
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO tentatives
         (participant_id, module_id, note, date_passation)
         VALUES (?, ?, ?, NOW())"
    );
    $stmt->execute([$participant_id, $module_id, $note]);

    $tentative_id = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        "INSERT INTO reponses
         (tentative_id, question_id, proposition_id)
         VALUES (?, ?, ?)"
    );

    foreach ($reponses as $question_id => $proposition_id) {
        $stmt->execute([
            $tentative_id,
            (int) $question_id,
            (int) $proposition_id
        ]);
    }

    $pdo->commit();

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    die("Impossible d'enregistrer le résultat. Vous avez peut-être déjà passé ce QCM.");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Résultat du QCM</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f4f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }

        .resultat {
            background: white;
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 3px 12px #ddd;
        }

        h2 {
            color: #173b70;
        }

        .note {
            font-size: 55px;
            font-weight: bold;
            color: #173b70;
            margin: 25px 0;
        }

        .message {
            font-size: 18px;
        }

        a {
            display: inline-block;
            background: #173b70;
            color: white;
            padding: 13px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<div class="resultat">

    <h2>QCM terminé !</h2>

    <p>
        Module : <?= htmlspecialchars($module["nom"]) ?>
    </p>

    <div class="note">
        <?= $note ?>/20
    </div>

    <p class="message">
        <?php if ($note >= 10): ?>
            Félicitations ! Vous avez réussi le QCM.
        <?php else: ?>
            Vous n'avez pas obtenu la moyenne. Bon courage !
        <?php endif; ?>
    </p>

    <a href="accueil.php">Retour à l'accueil</a>

</div>

</body>
</html>
```