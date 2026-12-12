<?php
session_start();

// controllo login --> rimanda al login se l'utente non e' autenticato
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include "classes/Item.php";
include "classes/House.php";

// connessione al db --> apre la connessione pdo
$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$currentUserId = (int)$_SESSION["user_id"];

// elenco case --> legge le case e le trasforma in oggetti house
$houses = array_map(
    fn($r) => new House($r),
    $pdo->query("SELECT houses.*, neighborhoods.name AS neighborhood_name
                 FROM houses
                 INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
                 ORDER BY neighborhoods.name ASC, houses.name ASC")->fetchAll(PDO::FETCH_ASSOC)
);

// inserimento oggetto --> salva il nuovo oggetto sul db
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["name"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $value = filter_var($_POST["value"] ?? false, FILTER_VALIDATE_FLOAT);
    $weight = filter_var($_POST["weight"] ?? false, FILTER_VALIDATE_FLOAT);
    $isOnBlackbuy = isset($_POST["is_on_blackbuy"]) ? 1 : 0;
    $houseId = filter_var($_POST["house_id"] ?? "", FILTER_VALIDATE_INT) ?: null;

    if ($name !== "" && $category !== "" && $value !== false && $weight !== false) {
        $pdo->prepare("INSERT INTO items (name, category, value, weight, is_on_blackbuy, user_id, house_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$name, $category, $value, $weight, $isOnBlackbuy, $currentUserId, $houseId]);
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Inserisci Oggetto</title>
    <link rel="stylesheet" href="style/style.css?v=2">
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
        | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
    </nav>
    <hr>

    <h1>Inserisci un nuovo oggetto</h1>
    <form action="insert.php" method="POST">
        <label for="name">Nome:</label><br>
        <input type="text" id="name" name="name" required><br><br>

        <label for="category">Categoria:</label><br>
        <input type="text" id="category" name="category" required><br><br>

        <label for="value">Valore ($):</label><br>
        <input type="number" step="0.01" id="value" name="value" required><br><br>

        <label for="weight">Peso (Kg):</label><br>
        <input type="number" step="0.1" id="weight" name="weight" required><br><br>

        <label for="house_id">Casa (opzionale):</label><br>
        <select id="house_id" name="house_id">
            <option value="">Nessuna</option>
            <?php foreach ($houses as $house): ?>
                <option value="<?= $house->id ?>">
                    <?= htmlspecialchars((string)$house) ?> (<?= htmlspecialchars($house->neighborhood_name ?? "") ?>)
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>
            <input type="checkbox" name="is_on_blackbuy" value="1"> Presente su BlackBuy
        </label><br><br>

        <input type="submit" value="Salva Oggetto">
    </form>
</body>
</html>