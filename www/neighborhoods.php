<?php
session_start();

include "classes/Neighborhood.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// utente corrente --> recupera l'id dalla sessione se loggato
$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

// inserimento quartiere --> salva un nuovo quartiere se arriva una post
if ($_SERVER["REQUEST_METHOD"] === "POST" && $currentUserId !== null) {
    $name = trim($_POST["name"] ?? "");
    $securityLevel = trim($_POST["security_level"] ?? "Media");
    $description = trim($_POST["description"] ?? "");

    if ($name !== "") {
        $pdo->prepare("INSERT INTO neighborhoods (name, security_level, description) VALUES (?, ?, ?)")
            ->execute([$name, $securityLevel, $description !== "" ? $description : null]);
        header("Location: neighborhoods.php");
        exit;
    }
}

// lettura quartieri --> trasforma ogni riga in oggetto neighborhood
$neighborhoods = array_map(
    fn($r) => new Neighborhood($r),
    $pdo->query("SELECT * FROM neighborhoods ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC)
);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Quartieri</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>
    <nav>
        <a href="index.php">Home</a> |
        <a href="neighborhoods.php">Quartieri</a> |
        <a href="houses.php">Case</a> |
        <a href="login.php">Login</a> |
        <a href="register.php">Registrazione</a> |
        <a href="insert.php">Inserisci</a> |
        <a href="edit.php">Modifica / Elimina</a>
        <?php if ($currentUserId !== null): ?>
            | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
        <?php endif; ?>
    </nav>
    <hr>

    <h1>Quartieri</h1>

    <?php if ($currentUserId !== null): ?>
        <h2>Aggiungi Quartiere</h2>
        <form action="neighborhoods.php" method="POST">
            <label for="name">Nome Quartiere:</label><br>
            <input type="text" id="name" name="name" required><br><br>

            <label for="security_level">Livello Sicurezza:</label><br>
            <input type="text" id="security_level" name="security_level" value="Media" required><br><br>

            <label for="description">Descrizione:</label><br>
            <input type="text" id="description" name="description"><br><br>

            <input type="submit" value="Salva Quartiere">
        </form>
        <hr>
    <?php endif; ?>

    <h2>Elenco Quartieri</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Nome</th>
                <th>Sicurezza</th>
                <th>Descrizione</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($neighborhoods) > 0): ?>
                <?php foreach ($neighborhoods as $n): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$n) ?></td>
                        <td><?= htmlspecialchars($n->security_level) ?></td>
                        <td><?= htmlspecialchars($n->description ?? "-") ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="3">Nessun quartiere nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>