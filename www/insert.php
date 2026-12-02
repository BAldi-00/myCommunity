<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include "items.php";
include "House.php";

$pdo = new PDO(
    "mysql:host=db;dbname=community",
    getenv("DB_USER"),
    getenv("DB_PASSWORD")
);

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$hQuery = $pdo->query(
    "SELECT houses.*, neighborhoods.name AS neighborhood_name
     FROM houses
     INNER JOIN neighborhoods ON houses.neighborhood_id = neighborhoods.id
     ORDER BY neighborhoods.name ASC, houses.name ASC"
);


$houses = array_map(fn($r) => House::houseFromRow($r), $hQuery->fetchAll(PDO::FETCH_OBJ));

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $item = new Item();
    $item->name = trim($_POST["name"] ?? "");
    $item->category = trim($_POST["category"] ?? "");
    $value = filter_var($_POST["value"] ?? false, FILTER_VALIDATE_FLOAT);
    $weight = filter_var($_POST["weight"] ?? false, FILTER_VALIDATE_FLOAT);
    $item->is_on_blackbuy = isset($_POST["is_on_blackbuy"]);
    $item->user_id = $_SESSION["user_id"];
    $houseId = filter_var($_POST["house_id"] ?? "", FILTER_VALIDATE_INT);
    $item->house_id = $houseId ?: null;

    if ($item->name !== "" && $item->category !== "" && $value !== false && $weight !== false) {
        $item->value = $value;
        $item->weight = $weight;

        $sql = "INSERT INTO items (name, category, value, weight, is_on_blackbuy, user_id, house_id)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $query = $pdo->prepare($sql);
        $query->execute([
            $item->name,
            $item->category,
            $item->value,
            $item->weight,
            $item->is_on_blackbuy ? 1 : 0,
            $item->user_id,
            $item->house_id
        ]);
    }
}
?>


<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Thief Simulator - Inserisci Oggetto</title>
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
    <?php if (isset($_SESSION["user_id"])): ?>
        | <a href="logout.php">Logout (<?= htmlspecialchars($_SESSION["username"] ?? "") ?>)</a>
    <?php endif; ?>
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
            <option value="">None</option>
            <?php foreach ($houses as $house): ?>
                <option value="<?= $house->id ?>">
                    <?= htmlspecialchars($house->name) ?> ( <?=htmlspecialchars($house->neighborhood_name ?? "")?> ) //112 (nome quartiere)
                </option>
            <?php endforeach; ?>
        </select><br><br>

        <label>
            <input type="checkbox" name="is_on_blackbuy" value="1"> Presente su BlackBuy
        </label>
        
        <br><br>

        <input type="submit" value="Salva Oggetto">
    </form>

</body>
</html>