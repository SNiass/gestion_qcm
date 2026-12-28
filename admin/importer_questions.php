```php
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: connexion.php");
    exit;
}

$admin_id = (int) $_SESSION["admin_id"];
$message = "";
$type_message = "";

$questions = [];
$bonnes_reponses = [];

for ($i = 0; $i < 10; $i++) {
    $questions[$i] = [
        "question" => "",
        "choix" => ["", "", "", ""]
    ];
    $bonnes_reponses[$i] = "";
}

// Récupérer les modules de l'administrateur
$stmt = $pdo->prepare(
    "SELECT id, nom FROM modules
     WHERE administrateur_id = ?
     ORDER BY nom ASC"
);
$stmt->execute([$admin_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $module_id = filter_input(INPUT_POST, "module_id", FILTER_VALIDATE_INT);

    if (isset($_POST["questions"]) && is_array($_POST["questions"])) {
        foreach ($_POST["questions"] as $i => $q) {
            if ($i >= 0 && $i < 10 && is_array($q)) {
                $questions[$i]["question"] = trim($q["question"] ?? "");

                for ($j = 0; $j < 4; $j++) {
                    $questions[$i]["choix"][$j] =
                        trim($q["choix"][$j] ?? "");
                }
            }
        }
    }

    if (isset($_POST["correcte"]) && is_array($_POST["correcte"])) {
        foreach ($_POST["correcte"] as $i => $rep) {
            if ($i >= 0 && $i < 10) {
                $bonnes_reponses[$i] = $rep;
            }
        }
    }

    // Vérifier le module
    $stmt = $pdo->prepare(
        "SELECT id, nom FROM modules
         WHERE id = ? AND administrateur_id = ?"
    );
    $stmt->execute([$module_id, $admin_id]);
    $module = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$module) {
        $message = "Veuillez sélectionner un module valide.";
        $type_message = "erreur";

    } else {

        // Vérifier que le module ne contient pas déjà des questions
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM questions WHERE module_id = ?"
        );
        $stmt->execute([$module_id]);
        $existantes = (int) $stmt->fetchColumn();

        if ($existantes > 0) {
            $message = "Ce module contient déjà des questions. L'ajout est refusé pour éviter les doublons.";
            $type_message = "erreur";

        } else {

            // Vérifier les 10 questions et les propositions
            $erreur = "";

            for ($i = 0; $i < 10; $i++) {

                if ($questions[$i]["question"] === "") {
                    $erreur = "Veuillez remplir la question " . ($i + 1) . ".";
                    break;
                }

                foreach ($questions[$i]["choix"] as $choix) {
                    if ($choix === "") {
                        $erreur = "Veuillez remplir les 4 propositions de la question " . ($i + 1) . ".";
                        break 2;
                    }
                }

                if (!in_array((string)$bonnes_reponses[$i], ["1", "2", "3", "4"], true)) {
                    $erreur = "Veuillez choisir la bonne réponse de la question " . ($i + 1) . ".";
                    break;
                }
            }

            if ($erreur !== "") {
                $message = $erreur;
                $type_message = "erreur";

            } else {

                try {
                    $pdo->beginTransaction();

                    $stmt_question = $pdo->prepare(
                        "INSERT INTO questions (module_id, contenu)
                         VALUES (?, ?)"
                    );

                    $stmt_proposition = $pdo->prepare(
                        "INSERT INTO propositions
                         (question_id, contenu, est_correcte)
                         VALUES (?, ?, ?)"
                    );

                    for ($i = 0; $i < 10; $i++) {

                        $stmt_question->execute([
                            $module_id,
                            $questions[$i]["question"]
                        ]);

                        $question_id = $pdo->lastInsertId();

                        for ($j = 0; $j < 4; $j++) {

                            $est_correcte =
                                ((string)($j + 1) === (string)$bonnes_reponses[$i])
                                ? 1 : 0;

                            $stmt_proposition->execute([
                                $question_id,
                                $questions[$i]["choix"][$j],
                                $est_correcte
                            ]);
                        }
                    }

                    $pdo->commit();

                    $message = "Les 10 questions et leurs 40 propositions ont été enregistrées avec succès dans le module " . $module["nom"] . " !";
                    $type_message = "succes";

                    // Vider le formulaire après réussite
                    for ($i = 0; $i < 10; $i++) {
                        $questions[$i] = [
                            "question" => "",
                            "choix" => ["", "", "", ""]
                        ];
                        $bonnes_reponses[$i] = "";
                    }

                } catch (PDOException $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $message = "Une erreur est survenue pendant l'enregistrement.";
                    $type_message = "erreur";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Ajouter 10 questions | Gestion QCM</title>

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
    padding: 35px 40px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    color: #142b52;
    font-size: 24px;
}

.admin {
    background: white;
    padding: 12px 18px;
    border-radius: 12px;
    font-size: 14px;
}

.container {
    max-width: 950px;
    background: white;
    padding: 30px;
    border-radius: 17px;
    box-shadow: 0 4px 20px rgba(0,0,0,.04);
}

.container h2 {
    color: #142b52;
    margin-bottom: 12px;
    font-size: 21px;
}

.description {
    color: #718096;
    font-size: 14px;
    line-height: 1.7;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 25px;
}

label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
}

select,
input[type="text"] {
    width: 100%;
    padding: 13px;
    border: 1px solid #dce3ed;
    border-radius: 9px;
    background: white;
    font-size: 14px;
}

select:focus,
input:focus {
    outline: none;
    border-color: #2563eb;
}

.info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    padding: 17px;
    border-radius: 10px;
    margin-bottom: 25px;
    font-size: 13px;
    line-height: 1.8;
}

.message {
    padding: 15px;
    border-radius: 9px;
    margin-bottom: 22px;
    font-size: 14px;
    line-height: 1.6;
}

.succes {
    background: #dcfce7;
    color: #166534;
}

.erreur {
    background: #fee2e2;
    color: #991b1b;
}

.question-card {
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    padding: 23px;
    margin-bottom: 22px;
    background: #fff;
}

.question-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.question-header h3 {
    color: #142b52;
    font-size: 16px;
}

.numero {
    background: #dbeafe;
    color: #2563eb;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.propositions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-top: 17px;
}

.proposition {
    background: #f8fafc;
    padding: 13px;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
}

.proposition label {
    color: #475569;
    font-size: 12px;
}

.bonne-reponse {
    margin-top: 20px;
    padding: 15px;
    background: #f0fdf4;
    border-radius: 9px;
    border: 1px solid #bbf7d0;
}

.bonne-reponse label {
    color: #166534;
}

.bonne-reponse select {
    border-color: #bbf7d0;
}

button {
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 9px;
    padding: 15px 24px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

button:hover {
    background: #1d4ed8;
}

.retour {
    display: inline-block;
    margin-top: 22px;
    color: #2563eb;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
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

    .container {
        padding: 20px;
    }

    .topbar {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .propositions {
        grid-template-columns: 1fr;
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

    <a href="modules.php">
        <span>📘</span> Gérer les modules
    </a>

    <a href="questions.php">
        <span>✏️</span> Ajouter des questions
    </a>

    <a href="importer_questions.php" class="active">
        <span>📝</span> Ajouter 10 questions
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
        <h1>Ajouter 10 questions</h1>

        <div class="admin">
            👤 <?= htmlspecialchars($_SESSION["admin_nom"] ?? "Administrateur") ?>
        </div>
    </div>

    <div class="container">

        <h2>Création d'un QCM complet</h2>

        <p class="description">
            Sélectionnez un module, saisissez vos 10 questions,
            leurs quatre propositions et indiquez la bonne réponse.
        </p>

        <?php if ($message !== ""): ?>
            <div class="message <?= htmlspecialchars($type_message) ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="info">
            <strong>Consignes :</strong><br>
            • 10 questions exactement par module.<br>
            • 4 propositions obligatoires pour chaque question.<br>
            • Une seule bonne réponse à sélectionner par question.<br>
            • Chaque bonne réponse rapporte 2 points.<br>
            • Un module contenant déjà des questions ne peut pas être réimporté.
        </div>

        <?php if (count($modules) > 0): ?>

        <form method="POST">

            <div class="form-group">
                <label for="module_id">Choisir le module</label>

                <select name="module_id" id="module_id" required>
                    <option value="">-- Sélectionner un module --</option>

                    <?php foreach ($modules as $m): ?>
                        <option value="<?= (int)$m["id"] ?>"
                            <?= (isset($_POST["module_id"]) && (int)$_POST["module_id"] === (int)$m["id"]) ? "selected" : "" ?>>
                            <?= htmlspecialchars($m["nom"]) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <?php for ($i = 0; $i < 10; $i++): ?>

                <div class="question-card">

                    <div class="question-header">
                        <h3>Question <?= $i + 1 ?></h3>
                        <span class="numero">2 points</span>
                    </div>

                    <div class="form-group">
                        <label for="question_<?= $i ?>">
                            Énoncé de la question
                        </label>

                        <input
                            type="text"
                            id="question_<?= $i ?>"
                            name="questions[<?= $i ?>][question]"
                            placeholder="Saisissez votre question..."
                            value="<?= htmlspecialchars($questions[$i]["question"]) ?>"
                            required
                        >
                    </div>

                    <label>Les quatre propositions</label>

                    <div class="propositions">

                        <?php for ($j = 0; $j < 4; $j++): ?>

                            <div class="proposition">
                                <label for="choix_<?= $i ?>_<?= $j ?>">
                                    Proposition <?= $j + 1 ?>
                                </label>

                                <input
                                    type="text"
                                    id="choix_<?= $i ?>_<?= $j ?>"
                                    name="questions[<?= $i ?>][choix][<?= $j ?>]"
                                    placeholder="Réponse <?= $j + 1 ?>"
                                    value="<?= htmlspecialchars($questions[$i]["choix"][$j]) ?>"
                                    required
                                >
                            </div>

                        <?php endfor; ?>

                    </div>

                    <div class="bonne-reponse">
                        <label for="correcte_<?= $i ?>">
                            ✓ Choisir la bonne réponse
                        </label>

                        <select
                            name="correcte[<?= $i ?>]"
                            id="correcte_<?= $i ?>"
                            required
                        >
                            <option value="">-- Bonne réponse --</option>

                            <?php for ($j = 1; $j <= 4; $j++): ?>
                                <option
                                    value="<?= $j ?>"
                                    <?= ((string)$bonnes_reponses[$i] === (string)$j) ? "selected" : "" ?>
                                >
                                    Proposition <?= $j ?>
                                </option>
                            <?php endfor; ?>

                        </select>
                    </div>

                </div>

            <?php endfor; ?>

            <button type="submit"
                onclick="return confirm('Confirmer l’enregistrement des 10 questions dans ce module ?')">
                ✓ Enregistrer les 10 questions
            </button>

        </form>

        <?php else: ?>

            <div class="message erreur">
                Aucun module trouvé. Crée d'abord un module dans
                « Gérer les modules ».
            </div>

        <?php endif; ?>

        <a href="accueil.php" class="retour">
            ← Retour au tableau de bord
        </a>

    </div>

</main>

</body>
</html>
```