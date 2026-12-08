<?php
session_start();

include "classes/Neighborhood.php";
include "classes/House.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// utente corrente --> recupera l'id dalla sessione se loggato
$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

// inserimento casa --> salva una nuova casa se arriva una post
if ($_SERVER["REQUEST_METHOD"] === "POST" && $currentUserId !== null) {
    $name = trim($_POST["name"] ?? "");
    $neighborhoodId = filter_var($_POST["neighborhood_id"] ?? false, FILTER_VALIDATE_INT);
    $difficulty = trim($_POST["difficulty"] ?? "Normale");
    $notes = trim($_POST["notes"] ?? "");

    if ($name !== "" && $neighborhoodId) {
        $pdo->prepare("INSERT INTO houses (neighborhood_id, user_id, name, difficulty, notes) VALUES (?, ?, ?, ?, ?)")
            ->execute([$neighborhoodId, $currentUserId, $name, $difficulty, $notes !== "" ? $notes : null]);
        header("Location: houses.php");
        exit;
    }
}

// eliminazione casa --> carica l'oggetto casa e chiama delete()
if (isset($_GET["delete"]) && $currentUserId !== null) {
    $deleteId = filter_var($_GET["delete"], FILTER_VALIDATE_INT);
    if ($deleteId) {
        $stmt = $pdo->prepare("SELECT * FROM houses WHERE id = ? AND user_id = ?");
        $stmt->execute([$deleteId, $currentUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            (new House($row))->delete($pdo);
        }
        header("Location: houses.php");
        exit;
    }
}

// lettura quartieri --> trasforma ogni riga in oggetto neighborhood
$neighborhoods = array_map(
    fn($r) => new Neighborhood($r),
    $pdo->query("SELECT * FROM neighborhoods ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC)
);

// lettura case --> trasforma ogni riga con join in oggetto house
$houses = array_map(
    fn($r) => new House($r),
    $pdo->query("SELECT houses.*, neighborhoods.name AS neighborhood_name, users.username AS author_name
                 FROM houses
                 INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
                 INNER JOIN users ON houses.user_id = users.id
                 ORDER BY neighborhoods.name ASC, houses.name ASC")->fetchAll(PDO::FETCH_ASSOC)
);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Case</title>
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

    <h1>Case</h1>

    <?php if ($currentUserId !== null): ?>
        <h2>Aggiungi Casa</h2>
        <form action="houses.php" method="POST">
            <label for="name">Nome / Indirizzo Casa:</label><br>
            <input type="text" id="name" name="name" required><br><br>

            <label for="neighborhood_id">Quartiere:</label><br>
            <select id="neighborhood_id" name="neighborhood_id" required>
                <option value=""> Quartiere </option>
                <?php foreach ($neighborhoods as $n): ?>
                    <option value="<?= $n->id ?>"><?= htmlspecialchars((string)$n) ?> (<?= htmlspecialchars($n->security_level) ?>)</option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="difficulty">Difficoltà:</label><br>
            <input type="text" id="difficulty" name="difficulty" value="Normale" required><br><br>

            <label for="notes">Note:</label><br>
            <input type="text" id="notes" name="notes"><br><br>

            <input type="submit" value="Salva Casa">
        </form>
        <hr>
    <?php endif; ?>

    <h2>Elenco Case</h2>
    <table border="1" cellpadding="5" cellspacing="0">
        <thead>
            <tr>
                <th>Casa</th>
                <th>Quartiere</th>
                <th>Difficoltà</th>
                <th>Note</th>
                <th>Autore</th>
                <th>Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($houses) > 0): ?>
                <?php foreach ($houses as $house): ?>
                    <tr>
                        <td><?= htmlspecialchars((string)$house) ?></td>
                        <td><?= htmlspecialchars($house->neighborhood_name ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->difficulty) ?></td>
                        <td><?= htmlspecialchars($house->notes ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->author_name ?? "-") ?></td>
                        <td>
                            <?php if ($currentUserId !== null && $house->user_id === $currentUserId): ?>
                                <a href="houses.php?delete=<?= $house->id ?>">Elimina</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6">Nessuna casa nel database</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>