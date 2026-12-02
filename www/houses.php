<?php
session_start();

include "Neighborhood.php";
include "House.php";

$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$currentUserId = isset($_SESSION["user_id"]) ? (int)$_SESSION["user_id"] : null;

// Inserimento Quartiere (solo utenti autenticati)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_neighborhood"])) {
    if ($currentUserId === null) {
        header("Location: login.php");
        exit;
    }

    $nName = trim($_POST["n_name"] ?? "");
    $securityLevel = trim($_POST["security_level"] ?? "Media");
    $description = trim($_POST["description"] ?? "");

    if ($nName !== "") {
        $stmt = $pdo->prepare(
            "INSERT INTO neighborhoods (name, security_level, description) VALUES (?, ?, ?)"
        );
        $stmt->execute([$nName, $securityLevel, $description !== "" ? $description : null]);
        header("Location: houses.php");
        exit;
    }
}

// Inserimento Casa (solo utenti autenticati)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_house"])) {
    if ($currentUserId === null) {
        header("Location: login.php");
        exit;
    }

    $hName = trim($_POST["h_name"] ?? "");
    $neighborhoodId = filter_var($_POST["neighborhood_id"] ?? false, FILTER_VALIDATE_INT);
    $difficulty = trim($_POST["difficulty"] ?? "Normale");
    $notes = trim($_POST["notes"] ?? "");

    if ($hName !== "" && $neighborhoodId) {
        $stmt = $pdo->prepare(
            "INSERT INTO houses (neighborhood_id, user_id, name, difficulty, notes)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $neighborhoodId,
            $currentUserId,
            $hName,
            $difficulty,
            $notes !== "" ? $notes : null
        ]);
        header("Location: houses.php");
        exit;
    }
}

// Eliminazione Casa (verifica autenticazione e proprietà sul record)
if (isset($_GET["delete_house"])) {
    if ($currentUserId === null) {
        header("Location: login.php");
        exit;
    }

    $deleteId = filter_var($_GET["delete_house"], FILTER_VALIDATE_INT);
    if ($deleteId) {
        $check = $pdo->prepare("SELECT * FROM houses WHERE id = ?");
        $check->execute([$deleteId]);
        $row = $check->fetch(PDO::FETCH_OBJ);

        if ($row) {
            $targetHouse = House::houseFromRow($row);
            if ($targetHouse->user_id === $currentUserId) {
                $del = $pdo->prepare("DELETE FROM houses WHERE id = ? AND user_id = ?");
                $del->execute([$deleteId, $currentUserId]);
                header("Location: houses.php");
                exit;
            }
        }
    }
}

$nQuery = $pdo->query("SELECT * FROM neighborhoods ORDER BY name ASC");
$neighborhoods = array_map(fn($r) => Neighborhood::neighborhoodFromRow($r), $nQuery->fetchAll(PDO::FETCH_OBJ));

$hSql = "SELECT houses.*, neighborhoods.name AS neighborhood_name, users.username AS author_name
         FROM houses
         INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
         INNER JOIN users ON houses.user_id = users.id
         ORDER BY neighborhoods.name ASC, houses.name ASC";
$hQuery = $pdo->query($hSql);
$houses = array_map(fn($r) => House::houseFromRow($r), $hQuery->fetchAll(PDO::FETCH_OBJ));
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Case e Quartieri</title>
    <link rel="stylesheet" href="style/style.css">
</head>
<body>

    <nav>
    <a href="index.php">Home</a> |
    <a href="houses.php">Case e Quartieri</a> |
    <a href="login.php">Login</a> |
    <a href="register.php">Registrazione</a> |
    <a href="insert.php">Inserisci</a> |
    <a href="edit.php">Modifica / Elimina</a>
    <?php if ($currentUserId !== null): ?>
        | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
    <?php endif; ?>
</nav>
<hr>

    <h1>Case e Quartieri</h1>

    <?php if ($currentUserId !== null): ?>
        <h2>Aggiungi Quartiere</h2>
        <form action="houses.php" method="POST">
            <label for="n_name">Nome Quartiere:</label><br>
            <input type="text" id="n_name" name="n_name" required><br><br>

            <label for="security_level">Livello Sicurezza:</label><br>
            <input type="text" id="security_level" name="security_level" value="Media" required><br><br>

            <label for="description">Descrizione:</label><br>
            <input type="text" id="description" name="description"><br><br>

            <input type="submit" name="add_neighborhood" value="Salva Quartiere">
        </form>

        <hr>

        <h2>Aggiungi Casa</h2>
        <form action="houses.php" method="POST">
            <label for="h_name">Nome / Indirizzo Casa:</label><br>
            <input type="text" id="h_name" name="h_name" required><br><br>

            <label for="neighborhood_id">Quartiere:</label><br>
            <select id="neighborhood_id" name="neighborhood_id" required>
                <option value="">-- Seleziona un quartiere --</option>
                <?php foreach ($neighborhoods as $n): ?>
                    <option value="<?= $n->id ?>"><?= htmlspecialchars($n->name) ?> (<?= htmlspecialchars($n->security_level) ?>)</option>
                <?php endforeach; ?>
            </select><br><br>

            <label for="difficulty">Difficoltà:</label><br>
            <input type="text" id="difficulty" name="difficulty" value="Normale" required><br><br>

            <label for="notes">Note (allarmi, orari, bottino):</label><br>
            <input type="text" id="notes" name="notes"><br><br>

            <input type="submit" name="add_house" value="Salva Casa">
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
                        <td><?= htmlspecialchars($n->name) ?></td>
                        <td><?= htmlspecialchars($n->security_level) ?></td>
                        <td><?= htmlspecialchars($n->description ?? "-") ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3">Nessun quartiere nel database</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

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
                        <td><?= htmlspecialchars($house->name) ?></td>
                        <td><?= htmlspecialchars($house->neighborhood_name ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->difficulty) ?></td>
                        <td><?= htmlspecialchars($house->notes ?? "-") ?></td>
                        <td><?= htmlspecialchars($house->author_name ?? "Anonimo") ?></td>
                        <td>
                            <?php if ($currentUserId !== null && $house->user_id === $currentUserId): ?>
                                <a href="houses.php?delete_house=<?= $house->id ?>">Elimina</a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6">Nessuna casa nel database</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>